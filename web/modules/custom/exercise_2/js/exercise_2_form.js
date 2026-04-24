/**
 * @file
 * Exercise 2 Form Enhancement - Custom Validation Implementation
 */

(function (Drupal, once) {
  'use strict';

  /**
   * Validation rules for form fields.
   */
  const validationRules = {
    title: {
      minLength: 5,
      maxLength: 60,
      getMessage: (value) => {
        if (!value || value.length === 0) {
          return 'El título es obligatorio';
        }
        if (value.length < 5) {
          return 'El título debe tener al menos 5 caracteres';
        }
        if (value.length > 60) {
          return 'El título no puede exceder 60 caracteres';
        }
        return null;
      }
    },
    description: {
      minLength: 20,
      maxLength: 500,
      getMessage: (value) => {
        if (!value || value.length === 0) {
          return 'La descripción es obligatoria';
        }
        if (value.length < 20) {
          return 'La descripción debe tener al menos 20 caracteres';
        }
        if (value.length > 500) {
          return 'La descripción no puede exceder 500 caracteres';
        }
        return null;
      }
    },
    email: {
      pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
      getMessage: (value) => {
        if (!value || value.length === 0) {
          return 'El correo electrónico es obligatorio';
        }
        if (!validationRules.email.pattern.test(value)) {
          return 'Por favor, ingresa un correo electrónico válido';
        }
        return null;
      }
    },
    priority: {
      min: 1,
      max: 5,
      getMessage: (value) => {
        if (!value || value === '') {
          return 'La prioridad es obligatoria';
        }
        const numValue = parseInt(value, 10);
        if (isNaN(numValue) || numValue < 1 || numValue > 5) {
          return 'La prioridad debe estar entre 1 y 5';
        }
        return null;
      }
    },
    category: {
      getMessage: (value) => {
        if (!value || value === '') {
          return 'La categoría es obligatoria';
        }
        return null;
      }
    }
  };

  /**
   * Enhances the Exercise 2 form with custom validation.
   *
   * @type {Drupal~behavior}
   */
  Drupal.behaviors.exercise2FormEnhancement = {
    attach: function (context) {
      const formSelector = 'form[data-drupal-selector="exercise-2-form"]';
      const forms = once('exercise2-enhanced', formSelector, context);

      if (forms.length === 0) {
        return;
      }

      forms.forEach((form) => {
        enhanceForm(form);
      });
    }
  };

  /**
   * Applies UX enhancements to the form.
   *
   * @param {HTMLFormElement} form - The form element.
   */
  function enhanceForm(form) {
    const submitButton = form.querySelector('[type="submit"]');
    const emailInput = form.querySelector('#edit-email');
    const mySubmissionsLink = document.getElementById('my-submissions-link');

    if (!submitButton) {
      return;
    }

    // Initialize submission state
    form.dataset.isSubmitting = 'false';

    // Store original button text
    submitButton.dataset.originalText = submitButton.textContent;

    // Disable submit button initially (will be enabled when form is valid)
    submitButton.disabled = true;

    // Get all validated fields
    const fields = {
      title: form.querySelector('#edit-title'),
      description: form.querySelector('#edit-description'),
      email: form.querySelector('#edit-email'),
      priority: form.querySelector('#edit-priority'),
      category: form.querySelector('#edit-category')
    };


    // Create error message containers for each field
    Object.keys(fields).forEach(fieldName => {
      const field = fields[fieldName];
      if (field && !field.nextElementSibling?.classList.contains('error-message')) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.dataset.field = fieldName;
        errorDiv.style.display = 'none';
        errorDiv.style.color = '#d32f2f';
        errorDiv.style.fontSize = '0.875rem';
        errorDiv.style.marginTop = '0.25rem';
        field.parentNode.insertBefore(errorDiv, field.nextSibling);
      }
    });

    /**
     * Checks if a field is valid (pure validation, no visual effects).
     *
     * @param {string} fieldName - The field name.
     * @param {HTMLElement} field - The field element.
     * @returns {boolean} - Whether the field is valid.
     */
    const isFieldValid = (fieldName, field) => {
      if (!field || !validationRules[fieldName]) {
        return true;
      }

      const value = field.value.trim();
      const errorMessage = validationRules[fieldName].getMessage(value);
      return errorMessage === null;
    };

    /**
     * Validates a single field and shows/hides error messages.
     *
     * @param {string} fieldName - The field name.
     * @param {HTMLElement} field - The field element.
     * @returns {boolean} - Whether the field is valid.
     */
    const validateField = (fieldName, field) => {
      if (!field || !validationRules[fieldName]) {
        return true;
      }

      const value = field.value.trim();
      const errorMessage = validationRules[fieldName].getMessage(value);

      if (errorMessage) {
        showError(fieldName, field, errorMessage);
        return false;
      } else {
        clearError(fieldName, field);
        return true;
      }
    };

    /**
     * Shows error message for a field.
     *
     * @param {string} fieldName - The field name.
     * @param {HTMLElement} field - The field element.
     * @param {string} message - The error message.
     */
    const showError = (fieldName, field, message) => {
      field.classList.add('is-invalid');
      const errorDiv = field.parentNode.querySelector(`.error-message[data-field="${fieldName}"]`);
      if (errorDiv) {
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
      }
    };

    /**
     * Clears error message for a field.
     *
     * @param {string} fieldName - The field name.
     * @param {HTMLElement} field - The field element.
     */
    const clearError = (fieldName, field) => {
      field.classList.remove('is-invalid');
      const errorDiv = field.parentNode.querySelector(`.error-message[data-field="${fieldName}"]`);
      if (errorDiv) {
        errorDiv.style.display = 'none';
        errorDiv.textContent = '';
      }
    };

    /**
     * Updates submit button state based on form validity.
     */
    const updateSubmitButton = () => {
      let isFormValid = true;

      // Check validity of all fields (without triggering visual effects)
      Object.keys(fields).forEach(fieldName => {
        const field = fields[fieldName];
        if (field && !isFieldValid(fieldName, field)) {
          isFormValid = false;
        }
      });

      submitButton.disabled = !isFormValid;
    };

    /**
     * Updates "My Submissions" link with email parameter.
     */
    const updateMySubmissionsLink = () => {
      if (!mySubmissionsLink || !emailInput) {
        return;
      }

      const email = emailInput.value.trim();
      const errorMessage = validationRules.email.getMessage(email);

      if (email && !errorMessage) {
        // Enable link with email parameter
        mySubmissionsLink.href = '/exercise-2/my-submissions?email=' + encodeURIComponent(email);
        mySubmissionsLink.style.pointerEvents = 'auto';
        mySubmissionsLink.style.opacity = '1';
      } else {
        // Disable link when email is empty or invalid
        mySubmissionsLink.href = '#';
        mySubmissionsLink.href = '/exercise-2/my-submissions';
      }
    };

    // Initial validation check
    updateSubmitButton();
    updateMySubmissionsLink();

    // Validate on input changes for each field
    Object.keys(fields).forEach(fieldName => {
      const field = fields[fieldName];
      if (field) {
        field.addEventListener('input', () => {
          validateField(fieldName, field);
          updateSubmitButton();
          if (fieldName === 'email') {
            updateMySubmissionsLink();
          }
        });

        field.addEventListener('blur', () => {
          validateField(fieldName, field);
          updateSubmitButton();
        });
      }
    });

    // Handle form submission
    form.addEventListener('submit', (event) => {
      // Prevent double submission
      if (form.dataset.isSubmitting === 'true') {
        event.preventDefault();
        return;
      }

      // Validate all fields one more time
      let isFormValid = true;
      Object.keys(fields).forEach(fieldName => {
        const field = fields[fieldName];
        if (field) {
          const isValid = validateField(fieldName, field);
          if (!isValid) {
            isFormValid = false;
          }
        }
      });

      // If form is invalid, prevent submission
      if (!isFormValid) {
        event.preventDefault();
        return;
      }

      // Mark as submitting
      form.dataset.isSubmitting = 'true';

      // Update button state
      submitButton.disabled = true;
      submitButton.textContent = 'Enviando...';
      submitButton.classList.add('is-submitting');
    });
  }

})(Drupal, once);
