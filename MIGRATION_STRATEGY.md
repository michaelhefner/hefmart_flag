# Database Migration Strategy for hefmart_flag Module

## Overview

This document outlines the safe and recommended practices for making database schema changes to the `hefmart_flag` module without losing data or risking production deployments.

## Why Not Uninstall/Reinstall?

The old approach of uninstalling and reinstalling the module (`ddev drush pm:uninstall hefmart_flag -y && ddev drush pm:install hefmart_flag -y`) is **NOT recommended** because:

1. **Data Loss**: All feature toggles and paragraph type associations are deleted
2. **No Version Control**: You can't track what changed and when
3. **No Rollback**: If something fails, you have no way to recover
4. **Production Risk**: Cannot be safely deployed to live sites
5. **Non-Standard**: Goes against Drupal's best practices

## The Right Way: Update Hooks

Drupal provides **update hooks** (also called migrations) that are the standard way to modify database schemas safely.

### How Update Hooks Work

1. **Versioning**: Each update gets a unique number (e.g., `hefmart_flag_update_10001`)
2. **Tracking**: Drupal tracks which updates have been applied
3. **Idempotent**: Safe to run multiple times (won't error if table already exists)
4. **Reversible**: Can be rolled back if needed
5. **Logged**: All changes are logged and can be reviewed

### Update Hook Naming Convention

```
hefmart_flag_update_10001()   // Module name + _update_ + version number
```

- Start with module's Drupal version (10 for Drupal 10)
- Increment the last digits: 10001, 10002, 10003, etc.
- Each hook handles one logical change

## Current Migrations

### Update 10001 - Add Feature Toggle Paragraph Types Junction Table

**File**: `hefmart_flag.install`

**What it does**:
- Creates `hefmart_feature_toggle_paragraph_types` table (if it doesn't exist)
- Enables one-to-many relationships between toggles and paragraph types
- Safe to run multiple times (checks if table exists first)

**How to apply**:
```bash
ddev drush updb
```

This will:
1. Check the database for pending updates
2. Show you which updates need to run
3. Ask for confirmation
4. Apply the migrations safely
5. Preserve all existing data

## Adding New Migrations

When you need to make schema changes in the future:

### Step 1: Create the Update Hook

Add to `hefmart_flag.install`:

```php
/**
 * Add [description of change].
 */
function hefmart_flag_update_10002() {
  $schema = Database::getConnection()->schema();
  
  // Check if field/table already exists (safety check)
  if (!$schema->fieldExists('hefmart_feature_toggles', 'new_field')) {
    // Add the field
    $spec = [
      'type' => 'varchar',
      'length' => 255,
      'not null' => FALSE,
      'description' => 'Description of new field',
    ];
    
    $schema->addField('hefmart_feature_toggles', 'new_field', $spec);
    
    return 'Added new_field to hefmart_feature_toggles table.';
  }
  
  return 'Field already exists. No changes made.';
}
```

### Step 2: Test Locally

```bash
ddev drush updb
```

Choose to apply the update and verify it works.

### Step 3: Increment the Number

Make sure each update has a unique number:
- 10001 (already used)
- 10002 (your next update)
- 10003 (next one after that)
- etc.

### Step 4: Deploy

```bash
# On production or staging:
ddev drush updb  # Apply pending updates
ddev drush cr    # Clear cache
```

## Common Migration Tasks

### Add a Field to Existing Table

```php
function hefmart_flag_update_10002() {
  $schema = Database::getConnection()->schema();
  
  if (!$schema->fieldExists('hefmart_feature_toggles', 'new_column')) {
    $spec = [
      'type' => 'varchar',
      'length' => 255,
      'not null' => FALSE,
      'default' => '',
    ];
    $schema->addField('hefmart_feature_toggles', 'new_column', $spec);
    return 'Added new_column field.';
  }
  return 'Field already exists.';
}
```

### Drop a Field

```php
function hefmart_flag_update_10002() {
  $schema = Database::getConnection()->schema();
  
  if ($schema->fieldExists('hefmart_feature_toggles', 'old_column')) {
    $schema->dropField('hefmart_feature_toggles', 'old_column');
    return 'Dropped old_column field.';
  }
  return 'Field does not exist.';
}
```

### Create an Index

```php
function hefmart_flag_update_10002() {
  $schema = Database::getConnection()->schema();
  
  if (!$schema->indexExists('hefmart_feature_toggles', 'idx_state')) {
    $schema->addIndex('hefmart_feature_toggles', 'idx_state', ['state']);
    return 'Added state index.';
  }
  return 'Index already exists.';
}
```

### Modify Data

```php
function hefmart_flag_update_10002() {
  $connection = Database::getConnection();
  
  // Update all toggles where state is NULL to 0
  $connection->update('hefmart_feature_toggles')
    ->fields(['state' => 0])
    ->isNull('state')
    ->execute();
    
  return 'Set all NULL states to 0.';
}
```

## Best Practices

1. **Always Check First**: Use `$schema->tableExists()`, `$schema->fieldExists()`, etc.
2. **Idempotent**: Make updates safe to run multiple times
3. **Meaningful Messages**: Return clear messages about what was changed
4. **Error Handling**: Use try-catch for complex operations
5. **Small Changes**: One update = one logical change
6. **Database Backups**: Always backup before running updates on production
7. **Test First**: Test on local/staging before production

## Checking Migration Status

```bash
# See which updates are pending
ddev drush updb --pending

# Simulate running updates (dry run)
ddev drush updb --simulate
```

## If You Make a Mistake

Drupal stores update history in the `key_value` table. To reset and re-run updates:

```bash
# CAUTION: Only do this on development!
# Clear all executed updates for this module
ddev drush php:eval "
\Drupal::keyValue('system.schema')->delete('hefmart_flag');
"

# Then run updb again
ddev drush updb
```

## Current Schema Version

The module tracks its schema version through update hooks. After applying `hefmart_flag_update_10001()`, the module's schema version becomes 10001.

To check current state:
```bash
ddev drush php:eval "
echo \Drupal::keyValue('system.schema')->get('hefmart_flag');
"
```

## Related Commands

```bash
# View all modules and their versions
ddev drush pm:list

# Get more details about pending updates
ddev drush updb --detail

# Rollback a specific update (advanced)
ddev drush php:eval "
\Drupal::keyValue('system.schema')->set('hefmart_flag', 10000);
"
```

## References

- [Drupal Update API](https://www.drupal.org/docs/drupal-apis/update-api)
- [Database Schema API](https://www.drupal.org/docs/drupal-apis/database-api/schema-api)
- [Best Practices for Module Updates](https://www.drupal.org/docs/drupal-apis/update-api/best-practices-for-creating-an-update-hook)
