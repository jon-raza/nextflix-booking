// Main JavaScript for Nextflix Booking System
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

function initializeApp() {
    // Initialize all components
    initModals();
    initNavigation();
    initForms();
    initNotifications();
    initAnimations();
    initSearch();
}

// Modal functionality
function initModals() {
    const modals = document.querySelectorAll('.modal');
    const closeButtons = document.querySelectorAll('.close-modal');
    
    // Close modal buttons
    closeButtons.forEach(button => {
        button.addEventListener('click', function() {
            this.closest('.modal').style.display = 'none';
        });
    });
    
    // Close modal when clicking outside
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });
    });
    
    // Login required functionality
    const loginRequired = document.querySelectorAll('.require-login');
    loginRequired.forEach(element => {
        element.addEventListener('click', function(e) {
            if (!isLoggedIn()) {
                e.preventDefault();
                showLoginModal();
            }
        });
    });
}

// Navigation functionality
function initNavigation() {
    // Navbar scroll effect
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 100) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    }
    
    // Mobile menu toggle (if needed)
    const navToggle = document.querySelector('.nav-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
            this.classList.toggle('active');
        });
    }
    
    // Smooth scrolling for anchor links
    const anchorLinks = document.querySelectorAll('a[href^="#"]');
    anchorLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                const offsetTop = target.offsetTop - 80;
                window.scrollTo({
                    top: offsetTop,
                    behavior: 'smooth'
                });
            }
        });
    });
}

// Form functionality
function initForms() {
    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    });
    
    // Real-time validation
    const inputs = document.querySelectorAll('input[required], textarea[required], select[required]');
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            validateField(this);
        });
        
        input.addEventListener('input', function() {
            clearFieldError(this);
        });
    });
    
    // Password confirmation
    const passwordFields = document.querySelectorAll('input[type="password"]');
    passwordFields.forEach(field => {
        if (field.name.includes('confirm')) {
            const originalPassword = document.querySelector(`input[name="${field.name.replace('confirm_', '').replace('_confirm', '')}"]`);
            if (originalPassword) {
                field.addEventListener('input', function() {
                    validatePasswordMatch(originalPassword, this);
                });
            }
        }
    });
}

// Notification system
function initNotifications() {
    // Auto-hide notifications
    const notifications = document.querySelectorAll('.notification');
    notifications.forEach(notification => {
        setTimeout(() => {
            notification.style.animation = 'slideInRight 0.3s ease reverse forwards';
            setTimeout(() => notification.remove(), 300);
        }, 5000);
    });
}

// Animation system
function initAnimations() {
    // Intersection Observer for scroll animations
    const animatedElements = document.querySelectorAll('.animate-on-scroll');
    
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animated');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        
        animatedElements.forEach(element => {
            observer.observe(element);
        });
    } else {
        // Fallback for older browsers
        animatedElements.forEach(element => {
            element.classList.add('animated');
        });
    }
}

// Search functionality
function initSearch() {
    const searchInputs = document.querySelectorAll('.search-input');
    searchInputs.forEach(input => {
        input.addEventListener('input', debounce(function(e) {
            performSearch(this.value);
        }, 300));
    });
}

// Utility Functions
function isLoggedIn() {
    return document.body.classList.contains('logged-in');
}

function showLoginModal() {
    const loginModal = document.getElementById('loginModal');
    if (loginModal) {
        loginModal.style.display = 'block';
    }
}

function validateForm(form) {
    let isValid = true;
    const requiredFields = form.querySelectorAll('[required]');
    
    requiredFields.forEach(field => {
        if (!validateField(field)) {
            isValid = false;
        }
    });
    
    if (!isValid) {
        showNotification('Please fill in all required fields correctly.', 'error');
    }
    
    return isValid;
}

function validateField(field) {
    const value = field.value.trim();
    let isValid = true;
    
    // Clear previous errors
    clearFieldError(field);
    
    // Required field validation
    if (field.hasAttribute('required') && !value) {
        showFieldError(field, 'This field is required.');
        isValid = false;
    }
    
    // Email validation
    if (field.type === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            showFieldError(field, 'Please enter a valid email address.');
            isValid = false;
        }
    }
    
    // Password validation
    if (field.type === 'password' && value) {
        if (value.length < 6) {
            showFieldError(field, 'Password must be at least 6 characters long.');
            isValid = false;
        }
    }
    
    // Number validation
    if (field.type === 'number' && value) {
        const min = field.getAttribute('min');
        const max = field.getAttribute('max');
        
        if (min && parseInt(value) < parseInt(min)) {
            showFieldError(field, `Value must be at least ${min}.`);
            isValid = false;
        }
        
        if (max && parseInt(value) > parseInt(max)) {
            showFieldError(field, `Value must be at most ${max}.`);
            isValid = false;
        }
    }
    
    return isValid;
}

function validatePasswordMatch(passwordField, confirmField) {
    if (passwordField.value !== confirmField.value) {
        showFieldError(confirmField, 'Passwords do not match.');
        return false;
    } else {
        clearFieldError(confirmField);
        return true;
    }
}

function showFieldError(field, message) {
    clearFieldError(field);
    
    field.classList.add('error');
    
    const errorElement = document.createElement('div');
    errorElement.className = 'field-error';
    errorElement.textContent = message;
    errorElement.style.cssText = `
        color: #e74c3c;
        font-size: 0.8rem;
        margin-top: 0.25rem;
    `;
    
    field.parentNode.appendChild(errorElement);
}

function clearFieldError(field) {
    field.classList.remove('error');
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
}

function showNotification(message, type = 'success') {
    // Remove existing notifications
    const existingNotifications = document.querySelectorAll('.notification');
    existingNotifications.forEach(notification => notification.remove());
    
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <i class="fas fa-${getNotificationIcon(type)}"></i>
        <span>${message}</span>
    `;
    
    // Add styles if not already in CSS
    notification.style.cssText = `
        position: fixed;
        top: 100px;
        right: 20px;
        padding: 1rem 1.5rem;
        border-radius: 6px;
        color: white;
        z-index: 10000;
        animation: slideInRight 0.3s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        max-width: 400px;
        ${type === 'success' ? 'background: #27ae60;' : ''}
        ${type === 'error' ? 'background: #e74c3c;' : ''}
        ${type === 'warning' ? 'background: #f39c12;' : ''}
        ${type === 'info' ? 'background: #3498db;' : ''}
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        notification.style.animation = 'slideInRight 0.3s ease reverse forwards';
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}

function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-triangle',
        warning: 'exclamation-circle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function performSearch(query) {
    // Implement search functionality based on context
    console.log('Searching for:', query);
    // This would typically make an AJAX request to search endpoint
}

// AJAX helper functions
function makeRequest(url, options = {}) {
    const defaultOptions = {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    const config = { ...defaultOptions, ...options };
    
    return fetch(url, config)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .catch(error => {
            console.error('Request failed:', error);
            showNotification('Network error. Please try again.', 'error');
            throw error;
        });
}

function loadContent(url, container, options = {}) {
    const { method = 'GET', data = null, onSuccess = null, onError = null } = options;
    
    makeRequest(url, { method, body: data ? JSON.stringify(data) : null })
        .then(response => {
            if (container) {
                container.innerHTML = response.html || response;
            }
            if (onSuccess) onSuccess(response);
        })
        .catch(error => {
            if (onError) onError(error);
        });
}

// Seat selection helper (for booking page)
function initializeSeatSelection(container, options = {}) {
    const { rows = 8, cols = 12, bookedSeats = [], onSelectionChange = null } = options;
    
    let selectedSeats = [];
    
    function createSeatMap() {
        container.innerHTML = '';
        
        for (let row = 0; row < rows; row++) {
            const rowElement = document.createElement('div');
            rowElement.className = 'seat-row';
            
            const rowLabel = document.createElement('div');
            rowLabel.className = 'row-label';
            rowLabel.textContent = String.fromCharCode(65 + row);
            rowElement.appendChild(rowLabel);
            
            for (let col = 1; col <= cols; col++) {
                const seatNumber = String.fromCharCode(65 + row) + col;
                const isBooked = bookedSeats.includes(seatNumber);
                
                const seat = document.createElement('div');
                seat.className = `seat ${isBooked ? 'booked' : 'available'}`;
                seat.textContent = col;
                seat.dataset.seat = seatNumber;
                
                if (!isBooked) {
                    seat.addEventListener('click', () => toggleSeat(seat));
                }
                
                rowElement.appendChild(seat);
            }
            
            container.appendChild(rowElement);
        }
    }
    
    function toggleSeat(seat) {
        if (seat.classList.contains('selected')) {
            seat.classList.remove('selected');
            seat.classList.add('available');
            selectedSeats = selectedSeats.filter(s => s !== seat.dataset.seat);
        } else {
            // Check selection limit
            if (selectedSeats.length >= 6) {
                showNotification('Maximum 6 seats can be selected per booking.', 'warning');
                return;
            }
            
            seat.classList.remove('available');
            seat.classList.add('selected');
            selectedSeats.push(seat.dataset.seat);
        }
        
        if (onSelectionChange) {
            onSelectionChange(selectedSeats);
        }
    }
    
    function getSelectedSeats() {
        return [...selectedSeats];
    }
    
    function clearSelection() {
        selectedSeats = [];
        container.querySelectorAll('.seat.selected').forEach(seat => {
            seat.classList.remove('selected');
            seat.classList.add('available');
        });
        
        if (onSelectionChange) {
            onSelectionChange(selectedSeats);
        }
    }
    
    // Initialize
    createSeatMap();
    
    return {
        getSelectedSeats,
        clearSelection
    };
}

// Export functions for global use
window.Nextflix = {
    showNotification,
    makeRequest,
    loadContent,
    initializeSeatSelection,
    validateForm
};

// Global error handler
window.addEventListener('error', function(e) {
    console.error('Global error:', e.error);
    showNotification('An unexpected error occurred.', 'error');
});

// Online/offline detection
window.addEventListener('online', function() {
    showNotification('Connection restored.', 'success');
});

window.addEventListener('offline', function() {
    showNotification('You are currently offline.', 'warning');
});