# IHP Project Validation

## Overview

This Drupal 9 custom module provides comprehensive validation rules for Project content types, including intelligent date field management based on project status. It automatically hides the End date field when a project status is set to "Ongoing" and enforces date validation rules according to the project status.

## Features

### 1. Dynamic Field Hiding
- **Ongoing Status**: Automatically hides the End date field and prevents future start dates
- **Completed Status**: Shows both Start and End date fields with validation
- **Other Statuses**: Shows both fields without special restrictions

### 2. Smart Date Validation
- **Ongoing Projects**: 
  - Start date cannot be in the future (must be today or earlier)
  - End date is automatically hidden and cleared
- **Completed Projects**:
  - Both Start and End dates are required
  - End date cannot be before Start date
  - End date cannot be in the future

### 3. User Experience Enhancements
- Real-time field visibility changes
- Clear error messages with helpful guidance
- Visual indicators for validation states
- Responsive design for mobile devices

## Requirements

- Drupal 9.x
- Project content type with:
  - `field_status` (taxonomy term reference)
  - `field_date_range` (datetime range field)
- Status taxonomy vocabulary with terms:
  - "Ongoing" (machine name: `ongoing`)
  - "Completed" (machine name: `completed`)

## Installation

1. Copy the module to `modules/custom/ihp_project_validation/`
2. Enable the module via Drush or Admin UI:
   ```bash
   drush en ihp_project_validation
   ```
3. Clear Drupal cache:
   ```bash
   drush cr
   ```

## Configuration

No additional configuration is required. The module automatically:

- Attaches JavaScript and CSS to Project node forms
- Adds validation handlers to Project forms
- Integrates with existing form submission processes

## Usage

### For Content Editors

1. **Creating/Editing a Project**:
   - Select the project status from the dropdown
   - If "Ongoing" is selected:
     - End date field will automatically hide
     - Start date cannot be set to a future date
   - If "Completed" is selected:
     - Both Start and End dates are required
     - End date must be on or after Start date

2. **Validation Messages**:
   - Clear error messages guide users to correct issues
   - Help text provides context for each status type
   - Visual indicators show field states

### For Developers

The module provides several hooks and services:

#### Form Alteration
```php
// Add validation to any form
$form['#validate'][] = 'ihp_project_validation_validate_project_form';

// Add submit handler for cleanup
$form['actions']['submit']['#submit'][] = 'ihp_project_validation_submit_project_form';
```

#### Validation Service
```php
use Drupal\ihp_project_validation\Form\ProjectDateValidationForm;

// Validate date fields
ProjectDateValidationForm::validateDateFields($form, $form_state);

// Clean up end date values
ProjectDateValidationForm::cleanupEndDateForOngoing($form, $form_state);
```

## Technical Implementation

### Architecture

- **JavaScript**: Handles client-side field hiding and real-time validation
- **PHP Service**: Provides server-side validation and data cleanup
- **CSS**: Styling for validation states and responsive design
- **Module Hooks**: Integrates with Drupal form system

### Key Components

1. **`ProjectDateValidationForm`**: PHP service class for validation logic
2. **`hide_end_date.js`**: JavaScript for dynamic field management
3. **`conditional-date-range.css`**: Styling for validation states
4. **Module hooks**: Form alteration and validation integration

### Validation Rules

| Status | Start Date | End Date | Rules |
|--------|------------|----------|-------|
| Ongoing | Required | Hidden | Start ≤ Today |
| Completed | Required | Required | Start ≤ End ≤ Today |
| Other | Required | Optional | Start ≤ Today, Start ≤ End |

## Troubleshooting

### Common Issues

1. **Fields Not Hiding**:
   - Check if JavaScript is enabled
   - Verify module is enabled and cache is cleared
   - Check browser console for JavaScript errors

2. **Validation Not Working**:
   - Ensure status field has correct taxonomy terms
   - Check if form validation hooks are properly attached
   - Verify field names match configuration

3. **CSS Not Loading**:
   - Clear Drupal cache
   - Check if library is properly attached to forms
   - Verify CSS file permissions

### Debug Mode

Enable Drupal's debug mode to see detailed error messages:
```php
// In settings.php
$config['system.logging']['error_level'] = 'verbose';
```

## Customization

### Adding New Status Types

To add new status types with custom validation:

1. Extend the `ProjectDateValidationForm` class
2. Add new validation methods
3. Update the `validateDateFields` method
4. Add corresponding JavaScript logic

### Styling Customization

Override CSS classes in your theme:
```css
/* Custom error styling */
.field--name-field-date-range .error input {
  border-color: #your-color;
}

/* Custom help text styling */
.field--name-field-date-range .status-help-text {
  background-color: #your-background;
}
```



## Performance Considerations

- JavaScript is loaded only on Project forms
- CSS is optimized for minimal impact
- Server-side validation is lightweight
- No database queries during normal operation

## Security

- All validation occurs server-side
- Client-side validation is for UX only
- Input sanitization follows Drupal standards
- No SQL injection vulnerabilities

## Contributing

1. Follow Drupal coding standards
2. Include proper documentation
3. Update this README for changes

## Support

For issues or questions:
- Check the troubleshooting section above
- Review Drupal logs for errors
- Contact the development team

## Changelog

### Version 1.0.0
- Initial release as IHP Project Validation module
- Comprehensive field validation functionality
- Server-side validation with client-side enhancements
- Responsive design support
- Status-based date field management

## License

This module is part of the IHP project and follows the same licensing terms. The IHP Project Validation module is designed to provide robust validation rules for Project content types while maintaining Drupal coding standards and best practices.
