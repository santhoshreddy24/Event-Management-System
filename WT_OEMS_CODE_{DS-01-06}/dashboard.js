// Password visibility toggle
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    input.type = input.type === 'password' ? 'text' : 'password';
}

// Password instructions
function showPasswordInstructions(inputId) {
    const container = document.getElementById(inputId).closest('.password-instructions-container');
    if (container) {
        container.classList.add('instructions-visible');
    }
}

function hidePasswordInstructions(inputId) {
    const container = document.getElementById(inputId).closest('.password-instructions-container');
    if (container) {
        container.classList.remove('instructions-visible');
    }
}

function updatePasswordInstructions(inputId) {
    // Placeholder for password strength logic
    const input = document.getElementById(inputId);
    const container = input.closest('.password-instructions-container');
    if (container) {
        let message = 'Password must be at least 8 characters long.';
        if (input.value.length >= 8) message += ' Good length!';
        // Add more conditions as needed (e.g., special characters, numbers)
        container.querySelector('.password-instructions')?.textContent = message;
    }
}

// Form switching
function switchForm(type, form) {
    const forms = ['login-form', 'register-form', 'forgot-password-form'].map(f => `${type}-${f}`);
    forms.forEach(f => {
        const element = document.getElementById(`${type}-${f.replace('-form', '')}-form`);
        element.classList.toggle('hidden', f !== `${type}-${form}-form`);
        element.hidden = f !== `${type}-${form}-form`;
    });
    document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
    document.getElementById(`tab-${type}`).classList.add('active');
    document.querySelectorAll('.tab').forEach(tab => tab.setAttribute('aria-selected', tab.classList.contains('active')));
}

function showForgotPasswordForm(type) {
    switchForm(type, 'forgot-password');
}

// Form submission handlers (placeholder)
function handleFormSubmit(event, type, action) {
    event.preventDefault();
    const email = document.getElementById(`${type}-email`)?.value || document.getElementById(`${type}-reg-email`)?.value;
    const password = document.getElementById(`${type}-password`)?.value || document.getElementById(`${type}-reg-password`)?.value;

    // Simulate login success
    console.log(`Submitting ${action} for ${type}:`, { email, password });
    if (action === 'login' && email && password) {
        alert('Login successful!');
        redirectAfterLogin();
    } else if (action === 'register' && email && password) {
        alert('Registration successful! Please log in.');
        switchForm(type, 'login');
    }
}

function handleResetSubmit(event, type) {
    event.preventDefault();
    const email = document.getElementById(`${type}-reset-email`).value;
    const password = document.getElementById(`${type}-reset-password`).value;
    const confirmPassword = document.getElementById(`${type}-reset-confirm-password`).value;

    // Simulate password reset success
    if (email && password && password === confirmPassword) {
        alert('Password reset successful! Please log in.');
        switchForm(type, 'login');
    } else {
        alert('Password reset failed. Ensure passwords match.');
    }
}

// Social login placeholders (implement with actual APIs)
function checkLoginState(type) {
    console.log(`Facebook login for ${type}`);
    // Implement Facebook login
    redirectAfterLogin();
}

function loginWithTwitter(type) {
    console.log(`Twitter login for ${type}`);
    // Implement Twitter login
    redirectAfterLogin();
}

function handleCredentialResponse(type) {
    console.log(`Google login for ${type}`);
    // Implement Google login with gsi/client
    redirectAfterLogin();
}

// Redirect after login
function redirectAfterLogin() {
    const redirectUrl = sessionStorage.getItem('redirectUrl') || 'index.html'; // Default to dashboard
    sessionStorage.removeItem('redirectUrl'); // Clear after use
    window.location.href = redirectUrl;
}

// Initialize phone codes (placeholder)
document.querySelectorAll('[id$="-phone-code"]').forEach(select => {
    // Simulate country codes (replace with actual data)
    ['+91', '+1', '+44'].forEach(code => {
        const option = document.createElement('option');
        option.value = code;
        option.textContent = code;
        select.appendChild(option);
    });
});