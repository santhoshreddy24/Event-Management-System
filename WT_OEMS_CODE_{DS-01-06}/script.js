const allCountries = [
    { name: "Afghanistan", dialCode: "+93" },
    { name: "USA", dialCode: "+1" },
    { name: "Vietnam", dialCode: "+84" },
    { name: "India", dialCode: "+91" }
];

function populateCountryCodes() {
    const userDropdown = document.getElementById('user-reg-phone-code');
    const partnerDropdown = document.getElementById('partner-reg-phone-code');
    
    allCountries.forEach(country => {
        const option = document.createElement('option');
        option.value = country.dialCode;
        option.textContent = `${country.name} (${country.dialCode})`;
        if (country.dialCode === '+91') {
            option.selected = true;
        }
        userDropdown.appendChild(option.cloneNode(true));
        partnerDropdown.appendChild(option);
    });
}

window.onload = populateCountryCodes;

function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    input.type = input.type === 'password' ? 'text' : 'password';
}

function switchForm(userType, formType) {
    const forms = [
        document.getElementById('user-login-form'),
        document.getElementById('user-register-form'),
        document.getElementById('user-forgot-password-form'),
        document.getElementById('partner-login-form'),
        document.getElementById('partner-register-form'),
        document.getElementById('partner-forgot-password-form')
    ];
    const tabs = document.querySelector('.tabs');
    
    forms.forEach(form => {
        form.classList.add('hidden');
        form.setAttribute('hidden', '');
    });

    document.querySelectorAll('.password-instructions').forEach(inst => {
        inst.classList.remove('visible');
    });

    if (formType === 'forgot') {
        tabs.classList.add('hidden');
        const forgotForm = document.getElementById(`${userType}-forgot-password-form`);
        forgotForm.classList.remove('hidden');
        forgotForm.removeAttribute('hidden');
    } else {
        tabs.classList.remove('hidden');
        const targetForm = document.getElementById(`${userType}-${formType}-form`);
        targetForm.classList.remove('hidden');
        targetForm.removeAttribute('hidden');
    }
    
    document.getElementById('tab-user').classList.remove('active');
    document.getElementById('tab-partner').classList.remove('active');
    if (userType === 'user' && formType !== 'forgot') {
        document.getElementById('tab-user').classList.add('active');
    } else if (userType === 'partner' && formType !== 'forgot') {
        document.getElementById('tab-partner').classList.add('active');
    }
}

function showForgotPasswordForm(userType) {
    switchForm(userType, 'forgot');
}

async function handleFormSubmit(event, userType, formType) {
    event.preventDefault();
    
    let url = 'api.php';
    let formData = {};
    const form = event.target;
    const formElements = Array.from(form.elements);
    
    if (formType === 'login') {
        const email = document.getElementById(`${userType}-email`).value;
        const password = document.getElementById(`${userType}-password`).value;
        const rememberMe = document.getElementById(`${userType}-remember-me`).checked;

        if (!validateEmail(`${userType}-email`) || !password) {
            alert("Please enter a valid email and password.");
            return;
        }
        formData = { action: 'login', type: userType, email: email, password: password, remember_me: rememberMe };
    } else if (formType === 'register') {
        const name = document.getElementById(`${userType}-reg-name`).value;
        const username = document.getElementById(`${userType}-reg-username`).value;
        const email = document.getElementById(`${userType}-reg-email`).value;
        const phone_code = document.getElementById(`${userType}-reg-phone-code`).value;
        const phone_number = document.getElementById(`${userType}-reg-phone-number`).value;
        const password = document.getElementById(`${userType}-reg-password`).value;
        const confirmPassword = document.getElementById(`${userType}-reg-confirm-password`).value;

        if (!validateEmail(`${userType}-reg-email`)) {
            alert("Please enter a valid email address.");
            return;
        }
        if (!validatePassword(`${userType}-reg-password`, `${userType}-reg-confirm-password`)) {
            return;
        }
        if (!name || !username || !phone_number) {
            alert("Please fill in all required fields.");
            return;
        }
        formData = { action: 'register', type: userType, name: name, username: username, email: email, phone_code: phone_code, phone_number: phone_number, password: password };
    }

    formElements.forEach(element => element.disabled = true);
    
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formData),
        });
        const result = await response.json();

        alert(result.message);
        if (result.success) {
            if (formType === 'login') {
                // Get redirect parameter from URL
                const urlParams = new URLSearchParams(window.location.search);
                const redirect = urlParams.get('redirect');
                const redirectUrl = redirect === 'dashboard' ? 'dashboard11.php' : (userType === 'user' ? 'rough.html' : 'partner_dash.php');
                window.location.href = result.redirect || redirectUrl;
            } else {
                switchForm(userType, 'login');
            }
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    } finally {
        formElements.forEach(element => element.disabled = false);
    }
}

async function handleResetSubmit(event, userType) {
    event.preventDefault();
    const form = event.target;
    const formElements = Array.from(form.elements);
    const emailInputId = `${userType}-reset-email`;
    const newPasswordId = `${userType}-reset-password`;
    const confirmPasswordId = `${userType}-reset-confirm-password`;

    if (!validateEmail(emailInputId)) {
        alert("Please enter a valid email address.");
        return;
    }
    if (!validatePassword(newPasswordId, confirmPasswordId)) {
        return;
    }

    formElements.forEach(element => element.disabled = true);

    const formData = {
        action: 'reset_password',
        type: userType,
        email: document.getElementById(emailInputId).value,
        password: document.getElementById(newPasswordId).value
    };

    try {
        const response = await fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formData),
        });
        const result = await response.json();

        alert(result.message);
        if (result.success) {
            form.reset();
            switchForm(userType, 'login');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    } finally {
        formElements.forEach(element => element.disabled = false);
    }
}

function validatePassword(passwordId, confirmPasswordId) {
    const password = document.getElementById(passwordId).value;
    const confirmPassword = document.getElementById(confirmPasswordId).value;
    
    const hasMinLength = password.length >= 8;
    const hasUpperCase = /[A-Z]/.test(password);
    const hasLowerCase = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecialChar = /[!@#$%^&*(),.?":{}|<>]/.test(password);
    
    let isValid = true;
    if (!hasMinLength || !hasUpperCase || !hasLowerCase || !hasNumber || !hasSpecialChar) {
        alert("Password does not meet the requirements (8+ chars, upper, lower, number, special).");
        isValid = false;
    }
    
    if (password !== confirmPassword) {
        alert("Passwords do not match.");
        isValid = false;
    }

    return isValid;
}

function validateEmail(emailId) {
    const email = document.getElementById(emailId).value;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function handleCredentialResponse(userType) {
    console.log(`Google sign-in would be initiated here for ${userType}.`);
}

function checkLoginState(userType) {
    console.log(`Facebook login would be initiated here for ${userType}.`);
}

function loginWithTwitter(userType) {
    console.log(`Twitter sign-in would be initiated here for ${userType}.`);
}

function showPasswordInstructions(inputId) {
    const instructionsContainer = document.getElementById(inputId).closest('.password-instructions-container');
    if (!instructionsContainer) return;

    let instructions = instructionsContainer.querySelector('.password-instructions');
    
    if (!instructions) {
        instructions = document.createElement('div');
        instructions.className = 'password-instructions';
        instructions.innerHTML = `
            <ul>
                <li id="${inputId}-length">8+ characters</li>
                <li id="${inputId}-upper">One uppercase letter</li>
                <li id="${inputId}-lower">One lowercase letter</li>
                <li id="${inputId}-number">One number</li>
                <li id="${inputId}-special">One special character</li>
            </ul>
        `;
        instructionsContainer.appendChild(instructions);
    }
    
    instructions.classList.add('visible');
    updatePasswordInstructions(inputId);
}

function hidePasswordInstructions(inputId) {
    const instructionsContainer = document.getElementById(inputId).closest('.password-instructions-container');
    if (instructionsContainer) {
        const instructions = instructionsContainer.querySelector('.password-instructions');
        if (instructions) {
            instructions.classList.remove('visible');
        }
    }
}

function updatePasswordInstructions(inputId) {
    const password = document.getElementById(inputId).value;
    const hasMinLength = password.length >= 8;
    const hasUpperCase = /[A-Z]/.test(password);
    const hasLowerCase = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecialChar = /[!@#$%^&*(),.?":{}|<>]/.test(password);
    
    const instructionsContainer = document.getElementById(inputId).closest('.password-instructions-container');
    if (!instructionsContainer) return;

    const instructions = instructionsContainer.querySelector('.password-instructions');
    if (!instructions) return;

    const lengthEl = instructions.querySelector(`#${inputId}-length`);
    const upperEl = instructions.querySelector(`#${inputId}-upper`);
    const lowerEl = instructions.querySelector(`#${inputId}-lower`);
    const numberEl = instructions.querySelector(`#${inputId}-number`);
    const specialEl = instructions.querySelector(`#${inputId}-special`);

    if (lengthEl) lengthEl.className = hasMinLength ? 'valid' : 'invalid';
    if (upperEl) upperEl.className = hasUpperCase ? 'valid' : 'invalid';
    if (lowerEl) lowerEl.className = hasLowerCase ? 'valid' : 'invalid';
    if (numberEl) numberEl.className = hasNumber ? 'valid' : 'invalid';
    if (specialEl) specialEl.className = hasSpecialChar ? 'valid' : 'invalid';
}

document.addEventListener('DOMContentLoaded', () => {
    populateCountryCodes();
});