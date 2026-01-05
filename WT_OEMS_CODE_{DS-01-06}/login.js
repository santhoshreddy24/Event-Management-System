// Populate phone code dropdowns
function populatePhoneCodes() {
    const phoneCodes = [
        { code: '+91', country: 'India' },
        { code: '+1', country: 'USA' },
        { code: '+44', country: 'UK' },
        // Add more country codes as needed
    ];
    const selects = ['user-reg-phone-code', 'partner-reg-phone-code'];
    selects.forEach(selectId => {
        const select = document.getElementById(selectId);
        if (select) {
            phoneCodes.forEach(({ code, country }) => {
                const option = document.createElement('option');
                option.value = code;
                option.textContent = `${code} (${country})`;
                select.appendChild(option);
            });
            select.value = '+91'; // Default to India
        }
    });
}

// Switch between forms (login, register, forgot password)
function switchForm(type, form) {
    const forms = [
        `${type}-login-form`,
        `${type}-register-form`,
        `${type}-forgot-password-form`
    ];
    forms.forEach(formId => {
        const element = document.getElementById(formId);
        if (element) {
            element.classList.add('hidden');
            if (formId === `${type}-${form}-form`) {
                element.classList.remove('hidden');
            }
        }
    });
    const tabs = ['user', 'partner'];
    tabs.forEach(tab => {
        const tabElement = document.getElementById(`tab-${tab}`);
        if (tabElement) {
            tabElement.classList.remove('active');
            if (tab === type) {
                tabElement.classList.add('active');
            }
        }
    });
    clearErrors(type);
}

// Show forgot password form
function showForgotPasswordForm(type) {
    switchForm(type, 'forgot-password');
}

// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = input.nextElementSibling;
    if (input.type === 'password') {
        input.type = 'text';
        icon.innerHTML = '<path d="M12 7c2.76 0 5 2.24 5 5s-2.24 5-5 5-5-2.24-5-5 2.24-5 5-5zm0-2.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zm0 12.5c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5z"/>';
    } else {
        input.type = 'password';
        icon.innerHTML = '<path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>';
    }
}

// Show password instructions
function showPasswordInstructions(inputId) {
    const instructions = document.getElementById(`${inputId}-instructions`);
    if (instructions) {
        instructions.style.display = 'block';
        instructions.innerHTML = `
            <ul>
                <li id="${inputId}-length">At least 8 characters</li>
                <li id="${inputId}-uppercase">At least one uppercase letter</li>
                <li id="${inputId}-number">At least one number</li>
                <li id="${inputId}-special">At least one special character</li>
            </ul>
        `;
    }
}

// Hide password instructions
function hidePasswordInstructions(inputId) {
    const instructions = document.getElementById(`${inputId}-instructions`);
    if (instructions) {
        instructions.style.display = 'none';
    }
}

// Update password instructions based on input
function updatePasswordInstructions(inputId) {
    const input = document.getElementById(inputId);
    const lengthCheck = document.getElementById(`${inputId}-length`);
    const uppercaseCheck = document.getElementById(`${inputId}-uppercase`);
    const numberCheck = document.getElementById(`${inputId}-number`);
    const specialCheck = document.getElementById(`${inputId}-special`);
    if (!input || !lengthCheck || !uppercaseCheck || !numberCheck || !specialCheck) return;

    const value = input.value;
    lengthCheck.style.color = value.length >= 8 ? 'green' : 'red';
    uppercaseCheck.style.color = /[A-Z]/.test(value) ? 'green' : 'red';
    numberCheck.style.color = /\d/.test(value) ? 'green' : 'red';
    specialCheck.style.color = /[!@#$%^&*]/.test(value) ? 'green' : 'red';
}

// Clear form errors
function clearErrors(type) {
    const fields = {
        'user': {
            'login': ['email', 'password'],
            'register': ['name', 'username', 'email', 'phone', 'password', 'confirm-password'],
            'forgot-password': ['email', 'password', 'confirm-password']
        },
        'partner': {
            'login': ['email', 'password'],
            'register': ['name', 'username', 'email', 'phone', 'password', 'confirm-password'],
            'forgot-password': ['email', 'password', 'confirm-password']
        }
    };
    const formTypes = Object.keys(fields[type]);
    formTypes.forEach(formType => {
        fields[type][formType].forEach(field => {
            const input = document.getElementById(`${type}-${formType === 'login' ? '' : formType + '-'}${field}`);
            const error = document.getElementById(`${type}-${formType === 'login' ? '' : formType + '-'}${field}-error`);
            if (input && error) {
                input.classList.remove('is-invalid');
                error.textContent = '';
            }
        });
    });
}

// Handle form submission
async function handleFormSubmit(event, type, action) {
    event.preventDefault();
    clearErrors(type);
    const form = document.getElementById(`${type}-${action}-form`);
    const formData = new FormData(form);
    formData.append('action', action);
    formData.append('type', type);

    // Client-side validation
    if (action === 'register') {
        const password = formData.get(`${type}-reg-password`);
        const confirmPassword = formData.get(`${type}-reg-confirm-password`);
        if (password !== confirmPassword) {
            const errorElement = document.getElementById(`${type}-reg-confirm-password-error`);
            errorElement.textContent = 'Passwords do not match';
            document.getElementById(`${type}-reg-confirm-password`).classList.add('is-invalid');
            return;
        }
        if (!/^(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*])[A-Za-z\d!@#$%^&*]{8,}$/.test(password)) {
            const errorElement = document.getElementById(`${type}-reg-password-error`);
            errorElement.textContent = 'Password must be at least 8 characters, with one uppercase, one number, and one special character';
            document.getElementById(`${type}-reg-password`).classList.add('is-invalid');
            return;
        }
    } else if (action === 'forgot-password') {
        const password = formData.get(`${type}-reset-password`);
        const confirmPassword = formData.get(`${type}-reset-confirm-password`);
        if (password !== confirmPassword) {
            const errorElement = document.getElementById(`${type}-reset-confirm-password-error`);
            errorElement.textContent = 'Passwords do not match';
            document.getElementById(`${type}-reset-confirm-password`).classList.add('is-invalid');
            return;
        }
        if (!/^(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*])[A-Za-z\d!@#$%^&*]{8,}$/.test(password)) {
            const errorElement = document.getElementById(`${type}-reset-password-error`);
            errorElement.textContent = 'Password must be at least 8 characters, with one uppercase, one number, and one special character';
            document.getElementById(`${type}-reset-password`).classList.add('is-invalid');
            return;
        }
    }

    try {
        const response = await fetch('user_api.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            window.location.href = type === 'user' ? 'rough.html' : 'partner_dashboard.html';
        } else {
            if (result.errors) {
                Object.keys(result.errors).forEach(field => {
                    const errorElement = document.getElementById(`${type}-${action}-${field}-error`);
                    const inputElement = document.getElementById(`${type}-${action === 'login' ? '' : action + '-'}${field}`);
                    if (errorElement && inputElement) {
                        errorElement.textContent = result.errors[field];
                        inputElement.classList.add('is-invalid');
                    }
                });
            } else {
                alert(result.message || 'An error occurred');
            }
        }
    } catch (error) {
        console.error('Form submission error:', error);
        alert('An error occurred while processing your request.');
    }
}

// Handle password reset submission
async function handleResetSubmit(event, type) {
    event.preventDefault();
    clearErrors(type);
    const form = document.getElementById(`${type}-forgot-password-form`);
    const formData = new FormData(form);
    formData.append('action', 'reset_password');
    formData.append('type', type);

    // Client-side validation
    const password = formData.get(`${type}-reset-password`);
    const confirmPassword = formData.get(`${type}-reset-confirm-password`);
    if (password !== confirmPassword) {
        const errorElement = document.getElementById(`${type}-reset-confirm-password-error`);
        errorElement.textContent = 'Passwords do not match';
        document.getElementById(`${type}-reset-confirm-password`).classList.add('is-invalid');
        return;
    }
    if (!/^(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*])[A-Za-z\d!@#$%^&*]{8,}$/.test(password)) {
        const errorElement = document.getElementById(`${type}-reset-password-error`);
        errorElement.textContent = 'Password must be at least 8 characters, with one uppercase, one number, and one special character';
        document.getElementById(`${type}-reset-password`).classList.add('is-invalid');
        return;
    }

    try {
        const response = await fetch('user_api.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.success) {
            alert('Password reset successfully. Please log in.');
            switchForm(type, 'login');
        } else {
            if (result.errors) {
                Object.keys(result.errors).forEach(field => {
                    const errorElement = document.getElementById(`${type}-forgot-password-${field}-error`);
                    const inputElement = document.getElementById(`${type}-reset-${field}`);
                    if (errorElement && inputElement) {
                        errorElement.textContent = result.errors[field];
                        inputElement.classList.add('is-invalid');
                    }
                });
            } else {
                alert(result.message || 'An error occurred');
            }
        }
    } catch (error) {
        console.error('Password reset error:', error);
        alert('An error occurred while resetting your password.');
    }
}

// Stub social login functions (to be implemented)
function checkLoginState(type) {
    alert(`Facebook login for ${type} is not implemented yet.`);
    // Implement Facebook SDK: https://developers.facebook.com/docs/facebook-login/web
}

function loginWithTwitter(type) {
    alert(`Twitter/X login for ${type} is not implemented yet.`);
    // Implement Twitter/X OAuth: https://developer.twitter.com/en/docs/authentication/oauth-1-0a
}

function handleCredentialResponse(type) {
    alert(`Google login for ${type} is not implemented yet.`);
    // Implement Google Sign-In: https://developers.google.com/identity/sign-in/web
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    populatePhoneCodes();
    switchForm('user', 'login'); // Default to user login form
});