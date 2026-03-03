# Hefmart Feature Flagging Module

A comprehensive Drupal module that provides feature flagging and version control for paragraph types. Manage feature toggles and paragraph version flags through an intuitive admin interface, Drush commands, or programmatic APIs.

## Overview

The Hefmart Feature Flagging module provides two core capabilities:

1. **Feature Toggles** - Enable/disable features without code changes via simple boolean flags
2. **Paragraph Version Management** - Track and manage versions for each paragraph type independently

Both features work together in the `hefmart_flag_preprocess_paragraph` hook to make feature availability information available to templates.

## Features

- ✅ **Feature Toggles** - Easy boolean feature flags with admin UI
- ✅ **Paragraph Type Association** - Link toggles to specific paragraph types (one-to-many)
- ✅ **Version Management** - Global version control for paragraph types
- ✅ **Admin Interfaces** - User-friendly UIs at `/admin/hefmart_flag`
- ✅ **Drush CLI** - Automate toggle creation and management
- ✅ **Service APIs** - Simple methods for code integration
- ✅ **Template Integration** - Feature data available in paragraph templates
- ✅ **Database Backed** - Persistent storage with auto-tracking
- ✅ **Safe Migrations** - Drupal update hooks for schema changes
- ✅ **Generated IDs** - Auto-generated 12-digit alphanumeric toggle keys

## Installation

1. Enable the module: `drush en hefmart_flag`
2. The database tables will be automatically created on module installation
3. Run database updates (if needed): `drush updb`
4. Clear cache: `drush cache:rebuild`

## Quick Start

### For Admins - Create Your First Feature Toggle

1. Navigate to `/admin/hefmart_flag/toggles`
2. Click "+ Create New Feature Toggle"
3. Enter:
   - **Title**: "Hero Animation"
   - **Description**: "Enables animated hero section on homepage"
   - **State**: Check to enable, uncheck to disable
   - **Paragraph Types**: Select specific types or leave empty for global
4. Click "Create Feature Toggle"

The toggle key is auto-generated and cannot be changed.

### For Developers - Check if Feature is Enabled

```php
<?php
$service = \Drupal::service('hefmart_flag.feature_toggle_service');

if ($service->isEnabled('hero_animation')) {
  // Show animated hero
} else {
  // Show static hero
}

// Check for specific paragraph type
if ($service->isEnabledForParagraphType('hero_animation', 'hero')) {
  // Feature is enabled for this paragraph type
}
```

### In Twig Templates

```twig
{# Check if feature is available for this paragraph #}
{% if has_feature_toggle('hero_animation') %}
  <div class="hero--animated">
    {# Animated content #}
  </div>
{% else %}
  <div class="hero--static">
    {# Static content #}
  </div>
{% endif %}

{# Loop through all enabled toggles #}
{% if feature_toggles %}
  {% for toggle_key, toggle in feature_toggles %}
    <div class="feature-{{ toggle_key }}">
      {{ toggle.title }}
    </div>
  {% endfor %}
{% endif %}
```

### Via Drush CLI

```bash
# Create toggles
ddev drush hefmart_flag:toggle-create "hero_animation" "Hero Animation" --state=1

# List all toggles
ddev drush hefmart_flag:toggle-list

# Enable/disable via Drush
ddev drush hefmart_flag:toggle-enable 1  # Enable toggle ID 1
ddev drush hefmart_flag:toggle-disable 1 # Disable toggle ID 1

# Toggle state
ddev drush hefmart_flag:toggle-state 1

# Delete a toggle
ddev drush hefmart_flag:toggle-delete 1
```

## Architecture

### Database Schema

#### `hefmart_feature_toggles` Table
- `id` (int, auto-increment) - Primary key
- `toggle_key` (varchar, 255, unique) - Auto-generated 12-digit alphanumeric ID
- `title` (varchar, 255) - Human-readable name
- `description` (text) - Feature description
- `state` (tinyint) - 1 for on, 0 for off
- `created` (int) - Timestamp created
- `updated` (int) - Timestamp updated

#### `hefmart_feature_toggle_paragraph_types` Table (Junction)
- `id` (int, auto-increment) - Primary key
- `toggle_id` (int) - Foreign key to hefmart_feature_toggles
- `paragraph_type` (varchar, 255) - Paragraph type machine name
- `created` (int) - Timestamp created
- **Unique constraint**: toggle_id + paragraph_type (prevents duplicates)

#### `hefmart_paragraph_version_flags` Table
- `id` (int, auto-increment) - Primary key
- `paragraph_type` (varchar, 255, unique) - Paragraph type machine name
- `version` (int) - Version number (default: 1)
- `created` (int) - Timestamp created
- `updated` (int) - Timestamp updated

### Core Services

#### FeatureToggleService (`src/Service/FeatureToggleService.php`)

**CRUD Operations**
- `createToggle($toggle_key, $title, $description, $state)` - Create new toggle
- `getToggle($id)` - Get toggle by ID
- `getToggleByKey($toggle_key)` - Get toggle by machine key
- `updateToggle($id, $data)` - Update toggle properties
- `deleteToggle($id)` - Delete a toggle

**State Management**
- `isEnabled($toggle_key)` - Check if toggle is enabled
- `enable($id)` - Turn on a toggle
- `disable($id)` - Turn off a toggle
- `toggleState($id)` - Toggle on/off state

**Data Retrieval**
- `getAllToggles()` - Get all toggles with data

**Paragraph Type Association**
- `attachParagraphType($toggle_id, $paragraph_type)` - Add type to toggle
- `detachParagraphType($toggle_id, $paragraph_type)` - Remove type from toggle
- `getParagraphTypes($toggle_id)` - Get all types for a toggle
- `setParagraphTypes($toggle_id, $paragraph_types)` - Replace all type associations
- `getTogglesForParagraphType($paragraph_type)` - Get toggles for a type
- `isEnabledForParagraphType($toggle_key, $paragraph_type)` - Check if enabled for type

#### ParagraphVersionService (`src/Service/ParagraphVersionService.php`)

Manages version toggles for each paragraph type. Supports three mutually exclusive version toggles:
- **Beta Toggle** - For beta/experimental features
- **Release Toggle** - For production/released version (default)
- **Previous Version Toggle** - For fallback to previous stable version

Only one toggle can be active at a time.

**Toggle State Getters**
- `isBetaActive($paragraph_type)` - Check if beta is active
- `isReleaseActive($paragraph_type)` - Check if release is active
- `isPreviousVersionActive($paragraph_type)` - Check if previous version is active

**Toggle Management**
- `setActiveToggle($paragraph_type, $toggle)` - Set which toggle is active ('beta', 'release', or 'previous')
  - Automatically deactivates other toggles
  - Ensures only one is active at a time
- `getAllParagraphVersions()` - Get all types with their active toggle states

**Legacy Methods** (for backwards compatibility)
- `getVersion($paragraph_type)` - Get legacy version number
- `setVersion($paragraph_type, $version)` - Set legacy version number
- `incrementVersion($paragraph_type)` - Increment legacy version number
- `resetAllVersions()` - Reset all legacy versions to 1

**Usage Example:**
```php
<?php
$service = \Drupal::service('hefmart_flag.paragraph_version_service');

// Check which toggle is active
if ($service->isBetaActive('feature_flag_template')) {
  // Show beta version
}

// Set which toggle is active (only one at a time)
$service->setActiveToggle('feature_flag_template', 'beta');    // Activates beta, deactivates others
$service->setActiveToggle('feature_flag_template', 'release');  // Activates release, deactivates others
$service->setActiveToggle('feature_flag_template', 'previous'); // Activates previous, deactivates others
```

### Controllers

#### HefmartFlagController (`src/Controller/HefmartFlagController.php`)

- `main()` - Overview/intro page at `/admin/hefmart_flag`
- `index()` - List paragraph versions with management links
- `featureToggles()` - List all feature toggles with status
- `toggleFeatureState()` - Quick toggle enable/disable action

### Forms

#### FeatureToggleForm (`src/Form/FeatureToggleForm.php`)
- Create and edit feature toggles
- Auto-generates 12-digit toggle keys
- Select associated paragraph types
- Full validation

#### FeatureToggleDeleteForm (`src/Form/FeatureToggleDeleteForm.php`)
- Safe deletion confirmation
- Cascading delete of paragraph type associations

#### ParagraphVersionForm (`src/Form/ParagraphVersionForm.php`)
- Manage paragraph type version numbers
- Bulk update capability
- Reset all functionality

### Routes

Feature toggle routes (6 total):
- `hefmart_flag.feature_toggles` - `/admin/hefmart_flag/toggles`
- `hefmart_flag.feature_toggles.create` - `/admin/hefmart_flag/toggles/create`
- `hefmart_flag.feature_toggles.edit` - `/admin/hefmart_flag/toggles/{toggle_id}/edit`
- `hefmart_flag.feature_toggles.delete` - `/admin/hefmart_flag/toggles/{toggle_id}/delete`
- `hefmart_flag.feature_toggles.toggle_state` - `/admin/hefmart_flag/toggles/{toggle_id}/toggle`

Paragraph version routes (3 total):
- `hefmart_flag.paragraph_versions` - `/admin/hefmart_flag/paragraph-versions`

### Preprocess Hook

#### hefmart_flag_preprocess_paragraph
Makes version toggles and feature toggle data available to all paragraph templates:

**Version Toggle Variables** (mutually exclusive)
- `beta_toggle` - Boolean: TRUE if beta version is active
- `release_toggle` - Boolean: TRUE if release version is active (default)
- `previous_version_toggle` - Boolean: TRUE if previous version is active

**Feature Toggle Variables**
- `feature_toggles` - Array of enabled toggles for this paragraph type
- `has_feature_toggle()` - Helper function to check if a specific toggle is enabled

**Template Usage Example:**
```twig
{# Switch based on active toggle #}
{% if beta_toggle %}
  {{ attach_library('hefmart/feature_flag_template_beta') }}
{% elseif previous_version_toggle %}
  {{ attach_library('hefmart/feature_flag_template_previous') }}
{% else %}
  {# Release is default #}
  {{ attach_library('hefmart/feature_flag_template_released') }}
{% endif %}

{# Or render different sections based on toggle #}
<section>
  {% if release_toggle %}
    <h2>Current Release</h2>
  {% elseif beta_toggle %}
    <h2>Beta Preview</h2>
  {% elseif previous_version_toggle %}
    <h2>Previous Version</h2>
  {% endif %}
</section>

{# Check feature toggles #}
{% if has_feature_toggle('feature_key') %}
  {# Feature is enabled #}
{% endif %}
```

## Database Migrations

The module uses Drupal's Update Hooks system for safe schema changes:

**Current Update Hooks:**
- `hefmart_flag_update_10001()` - Creates junction table for paragraph type associations
- `hefmart_flag_update_10002()` - Creates main feature_toggles table (fallback creation)
- `hefmart_flag_update_10003()` - Adds beta_version and release_version columns (deprecated)
- `hefmart_flag_update_10004()` - Replaces version columns with toggle columns (beta_toggle, release_toggle, previous_version_toggle)

**To Apply Migrations:**
```bash
ddev drush updb
```

**Migration History:**
- Initially used version numbers (single)
- Evolved to dual version numbers (beta_version, release_version)
- Now uses boolean toggles (only one active at a time)
- Previous columns retained for backwards compatibility

This approach:
- ✅ Preserves all data
- ✅ Tracks changes automatically
- ✅ Safe for production
- ✅ Follows Drupal standards
- ✅ Idempotent (safe to run multiple times)
- ✅ Backwards compatible

See `MIGRATION_STRATEGY.md` for detailed migration information and best practices.

## Permissions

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

For issues, feature requests, or contributions, please contact the module maintainer.

---

## Admin Interfaces

### Feature Toggles Management
- **Location**: `/admin/hefmart_flag/toggles`
- **Features**:
  - List all toggles with status and paragraph associations
  - Create new toggles (auto-generates key)
  - Edit existing toggles
  - Delete toggles
  - Quick enable/disable buttons
  - Search/filter by title or key

### Paragraph Version Management
- **Location**: `/admin/hefmart_flag/paragraph-versions`
- **Features**:
  - View all paragraph types
  - Set version numbers per type
  - Reset all versions to 1
  - View version change history via timestamps

## Common Use Cases

### A/B Testing
```php
if ($service->isEnabled('homepage_variant_b')) {
  // Render variant B
} else {
  // Render variant A
}
```

### Gradual Feature Rollout
1. Create feature toggle (disabled)
2. Select specific paragraph types
3. Deploy code
4. Enable toggle in admin UI
5. Monitor metrics
6. Roll out to all types if successful

### Paragraph Type-Specific Features
```php
if ($service->isEnabledForParagraphType('card_animation', 'card')) {
  // Card animation enabled
}
```

### Template-Level Feature Gating
```twig
{% if has_feature_toggle('advanced_filters') %}
  <div class="advanced-search">
    {# Advanced search UI #}
  </div>
{% endif %}
```

## Troubleshooting

### Installation Issues

**Error: "Table doesn't exist"**
```bash
# Check if update hooks have run
ddev drush updb

# Check module is enabled
ddev drush pm:list | grep hefmart_flag

# Clear cache
ddev drush cr
```

### Drush Commands Not Showing

```bash
# Verify command discovery
ddev drush cache:rebuild

# List available hefmart_flag commands
ddev drush list | grep hefmart_flag
```

### Feature Toggles Not Appearing in Templates

1. Verify the paragraph has associated toggle types
2. Check if toggle is enabled
3. Verify module is enabled and cache cleared

## Documentation

- `MIGRATION_STRATEGY.md` - Detailed guide for safe database migrations
- `MIGRATIONS_QUICK_REFERENCE.md` - Quick reference for update hooks
- `FEATURE_TOGGLES.md` - Feature toggle implementation details
- `QUICK_REFERENCE.md` - API quick reference
- `USAGE_EXAMPLES.md` - Code examples and patterns
- `IMPLEMENTATION_SUMMARY.md` - Implementation overview

## Development

### Running Tests
```bash
# If test structure exists
ddev drush test:run
```

### Clear Cache After Changes
```bash
ddev drush cr
```

### Check for Errors
```bash
# PHP syntax check
ddev php -l src/Service/FeatureToggleService.php

# Drupal validation
ddev drush validate
```

## Support & Maintenance

For issues, feature requests, or contributions, please contact the module maintainer.

---

**Module Version**: 1.0.0  
**Drupal Compatibility**: 10.x, 11.x  
**Last Updated**: February 28, 2026
