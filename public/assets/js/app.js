// FILE: /public/assets/js/app.js

// Get CSRF token from meta tag
function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

// Mark lesson as complete
function markLessonComplete(lessonId) {
    const csrfToken = getCsrfToken();

    fetch(`/lessons/${lessonId}/complete`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            csrf_token: csrfToken
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update UI
            const checkbox = document.querySelector(`[data-lesson-id="${lessonId}"]`);
            if (checkbox) {
                checkbox.checked = true;
                checkbox.disabled = true;
            }

            // Optionally show success message
            console.log('Lesson marked as complete');
        }
    })
    .catch(error => {
        console.error('Error marking lesson complete:', error);
    });
}

// Process payment
function processPayment(courseId) {
    const csrfToken = getCsrfToken();

    // Show loading state
    const btn = document.querySelector('#payment-btn');
    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Processing...';
    }

    fetch(`/courses/${courseId}/payment`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            csrf_token: csrfToken
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = data.redirect;
        } else {
            alert(data.message || 'Payment failed. Please try again.');
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Complete Payment';
            }
        }
    })
    .catch(error => {
        console.error('Payment error:', error);
        alert('An error occurred. Please try again.');
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Complete Payment';
        }
    });
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');

    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';

            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });
});

// Form validation helper
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;

    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;

    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            field.classList.add('error');
        } else {
            field.classList.remove('error');
        }
    });

    return isValid;
}

// Export functions for global use
window.markLessonComplete = markLessonComplete;
window.processPayment = processPayment;
window.validateForm = validateForm;
