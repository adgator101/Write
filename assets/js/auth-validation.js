document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        const inputs = form.querySelectorAll('input');
        
        inputs.forEach(input => {
            // Validate on blur
            input.addEventListener('blur', () => validateInput(input));
            
            // Validate on input if it was already marked invalid (immediate feedback)
            input.addEventListener('input', () => {
                if (input.classList.contains('is-invalid')) {
                    validateInput(input);
                }
                // Special case for matching passwords
                if (input.id === 'password' && document.getElementById('confirm_password')?.value) {
                    validateConfirmPassword();
                }
            });
        });

        form.addEventListener('submit', (e) => {
            let isValid = true;
            inputs.forEach(input => {
                if (!validateInput(input)) {
                    isValid = false;
                }
            });
            
            // Explicit check for confirm password again to be safe
            if (document.getElementById('confirm_password')) {
                if (!validateConfirmPassword()) isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    });

    function validateInput(input) {
        // Skip hidden fields (like csrf)
        if (input.type === 'hidden') return true;

        const name = input.name;
        const value = input.value.trim();
        let isValid = true;
        let message = '';

        // Reset UI
        clearError(input);

        // Required check
        if (input.hasAttribute('required') && !value) {
            isValid = false;
            message = 'This field is required';
        } else if (value) {
            // Specific validations
            switch (name) {
                case 'email':
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(value)) {
                        isValid = false;
                        message = 'Please enter a valid email address';
                    }
                    break;
                
                case 'username':
                    const nameRegex = /^[a-zA-Z\s\-]+$/;
                    if (!nameRegex.test(value)) {
                        isValid = false;
                        message = 'Only letters, spaces, and hyphens allowed';
                    } else if (value.length < 3) {
                        isValid = false;
                        message = 'Username must be at least 3 characters';
                    }
                    break;
                
                case 'password':
                    // Only validate complexity if we are in registration mode (has confirm field)
                    if (document.getElementById('confirm_password')) {
                         const hasLetter = /[a-zA-Z]/.test(value);
                         const hasNumber = /[0-9]/.test(value);
                         if (value.length < 8 || !hasLetter || !hasNumber) {
                             isValid = false;
                             message = 'Must be 8+ chars with 1 letter & 1 number';
                         }
                    }
                    break;
                
                case 'confirm_password':
                    // Handled by validateConfirmPassword, but fallback here
                    return validateConfirmPassword();
                
                case 'captcha_challenge':
                    // Check if numeric
                    if (isNaN(value)) {
                        isValid = false;
                        message = 'Answer must be a number';
                    }
                    break;
            }
        }

        if (!isValid) {
            showError(input, message);
        } else if (value) {
            input.classList.add('is-valid');
        }
        
        return isValid;
    }

    function validateConfirmPassword() {
        const pass = document.getElementById('password');
        const confirm = document.getElementById('confirm_password');
        
        if (!pass || !confirm) return true;
        
        const confirmVal = confirm.value.trim();
        clearError(confirm);

        if (confirmVal && confirmVal !== pass.value.trim()) {
            showError(confirm, 'Passwords do not match');
            return false;
        } else if (confirmVal) {
            confirm.classList.add('is-valid');
        }
        return true;
    }

    function showError(input, message) {
        input.classList.remove('is-valid');
        input.classList.add('is-invalid');
        
        const msgDiv = document.createElement('div');
        msgDiv.className = 'validation-message';
        msgDiv.style.color = 'var(--danger)';
        msgDiv.style.fontSize = '0.85rem';
        msgDiv.style.marginTop = '0.25rem';
        msgDiv.textContent = message;
        
        input.parentNode.appendChild(msgDiv);
    }

    function clearError(input) {
        input.classList.remove('is-invalid', 'is-valid');
        const existingMsg = input.parentNode.querySelector('.validation-message');
        if (existingMsg) existingMsg.remove();
    }
});
