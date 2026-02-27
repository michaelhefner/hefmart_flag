# Hefmart Feature Flagging Module

A Drupal module that provides feature flagging functionality for paragraph types with global version control.

## Overview

The Hefmart Feature Flagging module allows administrators to manage version numbers for all paragraph types in a Drupal installation. This enables feature flagging based on paragraph type versions, allowing for controlled feature releases and A/B testing.

## Features

- **Global Version Management**: Set and manage version numbers for each paragraph type
- **Admin Interface**: User-friendly admin interface at `/admin/hefmart_flag/paragraph-versions`
- **Database Storage**: Persistent storage of version numbers in the database
- **Service Layer**: Easy-to-use service for programmatic access to version data
- **Permission-based Access**: Fine-grained permissions for managing feature flags

## Installation

1. Enable the module: `drush en hefmart_flag`
2. The database table `hefmart_paragraph_version_flags` will be automatically created on module installation
3. Run database updates (if needed): `drush updb`
4. Clear cache: `drush cache:rebuild`
5. All existing paragraph types will be initialized with version 1 when you first access the admin interface

### Troubleshooting Installation

If you get an error like "Table 'db.hefmart_paragraph_version_flags' doesn't exist":

1. **Verify the module is enabled:**
   ```bash
   drush pm:list | grep hefmart_flag
   ```

2. **Check if the table exists:**
   ```bash
   drush sql:query "SHOW TABLES LIKE 'hefmart_paragraph_version_flags'"
   ```

3. **If the table doesn't exist, create it manually:**
   ```bash
   drush sql:query "CREATE TABLE IF NOT EXISTS hefmart_paragraph_version_flags (
     id INT AUTO_INCREMENT PRIMARY KEY,
     paragraph_type VARCHAR(255) NOT NULL,
     version INT NOT NULL DEFAULT 1,
     created INT NOT NULL,
     updated INT NOT NULL,
     UNIQUE KEY paragraph_type (paragraph_type)
   )"
   ```

4. **Clear the cache:**
   ```bash
   drush cache:rebuild
   ```

## Usage

### Admin Interface

1. Navigate to `/admin/hefmart_flag` to view all paragraph types and their current version numbers
2. Click "Manage Paragraph Version Flags" to access the form
3. Set version numbers for each paragraph type (starting from 1)
4. Click "Save Version Numbers" to persist the changes
5. Use "Reset All to Version 1" to reset all versions to their initial state

### Programmatic Usage

```php
// Get the service
$service = \Drupal::service('hefmart_flag.paragraph_version_service');

// Get a specific paragraph type's version
$version = $service->getVersion('my_paragraph_type');

// Set a version number
$service->setVersion('my_paragraph_type', 5);

// Increment a version
$new_version = $service->incrementVersion('my_paragraph_type');

// Get all paragraph types with their versions
$all_versions = $service->getAllParagraphVersions();

// Reset all versions to 1
$service->resetAllVersions();
```

## Database Schema

The module uses a single table: `hefmart_paragraph_version_flags`

- `id` (serial): Primary key
- `paragraph_type` (varchar, 255): Machine name of the paragraph type (unique)
- `version` (int): Current version number (default: 1)
- `created` (int): Timestamp when the record was created
- `updated` (int): Timestamp when the record was last updated

## Permissions

The module provides two permissions:

- **Administer Hefmart Feature Flags**: Allows users to manage paragraph version flags
- **View Hefmart Feature Flags**: Allows users to view paragraph version flags

## Dependencies

- Drupal 10+
- Paragraphs module

## Service Class

### ParagraphVersionService

Location: `src/Service/ParagraphVersionService.php`

This service provides all functionality for managing paragraph type versions:

- `getAllParagraphVersions()`: Returns all paragraph types with their version numbers
- `getVersion($paragraph_type)`: Get version for a specific paragraph type
- `setVersion($paragraph_type, $version)`: Set version for a paragraph type
- `incrementVersion($paragraph_type)`: Increment version by 1
- `resetAllVersions()`: Reset all versions to 1

## Controller

### HefmartFlagController

Location: `src/Controller/HefmartFlagController.php`

Provides the main admin interface at `/admin/hefmart_flag` with:
- Overview of all paragraph types
- Current version numbers for each type
- Link to the paragraph version management form

## Form

### ParagraphVersionForm

Location: `src/Form/ParagraphVersionForm.php`

An admin form for managing version numbers with:
- Input fields for each paragraph type's version
- Save functionality
- Reset all functionality
- User feedback messages

## Configuration

No configuration files are needed beyond the module's YAML files. Version numbers are stored in the database and can be managed through the admin interface.

## Extending the Module

To use version numbers in your custom code:

```php
// Check if a paragraph type version meets a minimum requirement
$service = \Drupal::service('hefmart_flag.paragraph_version_service');
$version = $service->getVersion('my_type');

if ($version >= 3) {
  // Use new feature
} else {
  // Use old feature
}
```

## Support

For issues or feature requests, please contact the module maintainer.
