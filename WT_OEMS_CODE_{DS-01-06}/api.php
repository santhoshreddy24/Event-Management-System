<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// Centralized database connection
require_once __DIR__ . '/db_connect.php';
if (!$conn || $conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Connection failed.']);
    exit();
}

// Get the raw POST data
$input_data = file_get_contents("php://input");
$data = json_decode($input_data, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input.']);
    exit();
}

$action = $data['action'] ?? '';
$user_type = $data['type'] ?? '';

// Check if user_type is valid to prevent injection in table name
if (!in_array($user_type, ['user', 'partner'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid user type.']);
    exit();
}

$table = $user_type === 'user' ? 'users' : 'partners';

// Helper: check if a column exists in a table
function column_exists($conn, $table, $column) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    if (!$stmt) return false;
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    return (int)$count > 0;
}

switch ($action) {
    case 'register':
        $name = isset($data['name']) ? trim($data['name']) : null;
        $username = isset($data['username']) ? trim($data['username']) : null;
        $email = isset($data['email']) ? strtolower(trim($data['email'])) : null;
        $phone_code = isset($data['phone_code']) ? trim($data['phone_code']) : null;
        $phone_number = isset($data['phone_number']) ? trim($data['phone_number']) : null;
        $password = isset($data['password']) ? $data['password'] : null;

        // Determine schema before validating required fields
        $hasUsernameCol = column_exists($conn, $table, 'username');
        error_log("register debug: table={$table} hasUsernameCol=" . ($hasUsernameCol ? '1' : '0') . ", raw_username=" . var_export($username, true));

        if ($hasUsernameCol && (!$username || $username === '')) {
            // Auto-generate a username from email/local-part or name
            $base = '';
            if (!empty($email) && strpos($email, '@') !== false) {
                $base = preg_replace('/[^a-z0-9_]/i', '', explode('@', $email)[0]);
            }
            if (empty($base) && !empty($name)) {
                $base = preg_replace('/[^a-z0-9_]/i', '', str_replace(' ', '_', strtolower($name)));
            }
            if (empty($base)) { $base = 'user'; }
            $candidate = $base;
            // Set default username to candidate up-front (fallback if uniqueness check fails)
            $username = $candidate;
            $suffix = 0;
            // Ensure uniqueness in target table if username column exists
            while (true) {
                $check = $conn->prepare("SELECT 1 FROM $table WHERE username = ? LIMIT 1");
                if (!$check) { break; }
                $check->bind_param("s", $candidate);
                $check->execute();
                $res = $check->get_result();
                if ($res && $res->num_rows === 0) {
                    $username = $candidate;
                    $check->close();
                    break;
                }
                $check->close();
                $suffix++;
                $candidate = $base . $suffix;
                if ($suffix > 1000) { break; }
            }
        }

        // Final fallback: if username column exists but username still empty, generate a unique one
        if ($hasUsernameCol && (empty($username))) {
            $username = 'user' . substr(md5(uniqid('', true)), 0, 8);
        }

        if (!$name || !$email || !$phone_number || !$password || ($hasUsernameCol && !$username)) {
            $missing = [];
            if (!$name) $missing[] = 'name';
            if ($hasUsernameCol && !$username) $missing[] = 'username';
            if (!$email) $missing[] = 'email';
            if (!$phone_number) $missing[] = 'phone_number';
            if (!$password) $missing[] = 'password';
            $msg = 'All fields are required.' . (count($missing) ? ' Missing: ' . implode(', ', $missing) : '');
            error_log("register validation failed: missing=" . implode(',', $missing));
            echo json_encode(['success' => false, 'message' => $msg]);
            exit();
        }

        // Combine phone code and number (normalize by removing spaces)
        $full_phone = preg_replace('/\s+/', '', ($phone_code ?? '') . ($phone_number ?? ''));

        // $hasUsernameCol already computed above

        // 1) Check duplicates explicitly for clearer errors in the target table
        if ($hasUsernameCol) {
            $dupStmt = $conn->prepare("SELECT email, phone, username FROM $table WHERE email = ? OR phone = ? OR username = ? LIMIT 1");
        } else {
            $dupStmt = $conn->prepare("SELECT email, phone FROM $table WHERE email = ? OR phone = ? LIMIT 1");
        }
        if ($dupStmt) {
            if ($hasUsernameCol) {
                $dupStmt->bind_param("sss", $email, $full_phone, $username);
            } else {
                $dupStmt->bind_param("ss", $email, $full_phone);
            }
            $dupStmt->execute();
            $dupRes = $dupStmt->get_result();
            if ($dupRes && $dupRes->num_rows > 0) {
                $dup = $dupRes->fetch_assoc();
                if (strcasecmp($dup['email'] ?? '', $email) === 0) {
                    echo json_encode(['success' => false, 'message' => 'Email address is already registered.']);
                } elseif ($hasUsernameCol && strcasecmp($dup['username'] ?? '', $username) === 0) {
                    echo json_encode(['success' => false, 'message' => 'Username is already taken.']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Phone number is already registered.']);
                }
                $dupStmt->close();
                exit();
            }
            $dupStmt->close();
        }

        // 2) Cross-table duplicate check (enforce global unique email across users and partners)
        $otherTable = $table === 'users' ? 'partners' : 'users';
        $crossStmt = $conn->prepare("SELECT email FROM $otherTable WHERE email = ? LIMIT 1");
        if ($crossStmt) {
            $crossStmt->bind_param("s", $email);
            $crossStmt->execute();
            $crossRes = $crossStmt->get_result();
            if ($crossRes && $crossRes->num_rows > 0) {
                echo json_encode(['success' => false, 'message' => 'Email address is already registered on another account type. Please log in.']);
                $crossStmt->close();
                exit();
            }
            $crossStmt->close();
        }

        // Hash the password for security
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Prepare SQL statement adapting to schema
        if ($hasUsernameCol) {
            $stmt = $conn->prepare("INSERT INTO $table (name, username, email, phone, password) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt) {
                error_log('Prepare failed (with username): ' . $conn->error);
                echo json_encode(['success' => false, 'message' => 'Registration failed.']);
                exit();
            }
            $stmt->bind_param("sssss", $name, $username, $email, $full_phone, $hashed_password);
        } else {
            $stmt = $conn->prepare("INSERT INTO $table (name, email, phone, password) VALUES (?, ?, ?, ?)");
            if (!$stmt) {
                error_log('Prepare failed (no username): ' . $conn->error);
                echo json_encode(['success' => false, 'message' => 'Registration failed.']);
                exit();
            }
            $stmt->bind_param("ssss", $name, $email, $full_phone, $hashed_password);
        }

        try {
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Registration successful!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Registration failed.']);
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Registration execute error: ' . $e->getMessage());
            // Fallback in case of unexpected unique constraints
            $msg = stripos($e->getMessage(), 'email') !== false ? 'Email address is already registered.' : (stripos($e->getMessage(), 'phone') !== false ? 'Phone number is already registered.' : 'Registration failed.');
            echo json_encode(['success' => false, 'message' => $msg]);
        }
        $stmt->close();
        break;

    case 'login':
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        $remember_me = $data['remember_me'] ?? false;

        if (!$email || !$password) {
            echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
            exit();
        }

        // Prepare and execute statement
        $stmt = $conn->prepare("SELECT id, name, password FROM $table WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            // Verify the hashed password
            if (password_verify($password, $row['password'])) {
                // Start session and store user data
                session_start();
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_type'] = $user_type;
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['user_email'] = $email;

                // If "Remember me" is checked, set a cookie
                if ($remember_me) {
                    setcookie('remember_me_token', bin2hex(random_bytes(32)), time() + (86400 * 30), "/"); // Expires in 30 days
                }

                echo json_encode([
                    'success' => true, 
                    'message' => 'Login successful!', 
                    'user' => [
                        'id' => $row['id'], 
                        'name' => $row['name'], 
                        'email' => $email,
                        'type' => $user_type
                    ],
                    'redirect' => $user_type === 'user' ? 'rough.html' : 'partner_dashboard.html'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        }
        $stmt->close();
        break;

    case 'reset_password':
        $email = $data['email'] ?? null;
        $new_password = $data['password'] ?? null;

        if (!$email || !$new_password) {
            echo json_encode(['success' => false, 'message' => 'Email and new password are required.']);
            exit();
        }

        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE $table SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashed_password, $email);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Password reset successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Email not found or no changes made.']);
        }
        $stmt->close();
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        break;
}

$conn->close();
?>