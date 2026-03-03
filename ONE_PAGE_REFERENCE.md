# Feature Toggles - One-Page Reference Card

## Quick Summary
Feature toggles allow admins to create boolean on/off switches for features without code changes.

```
Admin Creates Toggle → Toggle Stored in DB → Code Checks isEnabled() → Feature Shows/Hides
```

---

## Service Methods (Use in Code)

```php
// Check if feature is enabled (MOST COMMON)
$service->isEnabled('toggle_key') → boolean

// Get a specific toggle
$service->getToggle(1) → array
$service->getToggleByKey('key') → array

// Get all toggles
$service->getAllToggles() → array

// Create new toggle
$service->createToggle($key, $title, $desc, $state) → id

// Update toggle
$service->updateToggle($id, ['title' => 'New Title']) → bool

// Delete toggle
$service->deleteToggle($id) → bool

// Toggle on/off
$service->toggleState($id) → new_state(0|1)
$service->enable($id) → bool
$service->disable($id) → bool
```

---

## Routes

| Route | Method | Purpose |
|-------|--------|---------|
| `/admin/hefmart_flag/toggles` | GET | List all toggles |
| `/admin/hefmart_flag/toggles/create` | GET/POST | Create form |
| `/admin/hefmart_flag/toggles/{id}/edit` | GET/POST | Edit form |
| `/admin/hefmart_flag/toggles/{id}/delete` | GET/POST | Delete form |
| `/admin/hefmart_flag/toggles/{id}/toggle` | GET/POST | Quick toggle |

---

## Drush Commands

```bash
drush hefmart_flag:toggle-list                                    # List all
drush hefmart_flag:toggle-create key "Title" [--options]         # Create
drush hefmart_flag:toggle-state <id>                             # Toggle
drush hefmart_flag:toggle-enable <id>                            # Enable
drush hefmart_flag:toggle-disable <id>                           # Disable
drush hefmart_flag:toggle-delete <id>                            # Delete
```

---

## Database Schema

```sql
CREATE TABLE `hefmart_feature_toggles` (
  id INT PRIMARY KEY AUTO_INCREMENT,
  toggle_key VARCHAR(255) UNIQUE NOT NULL,    -- Machine name (e.g., my_feature)
  title VARCHAR(255) NOT NULL,                 -- Display name
  description TEXT,                            -- What it does
  state TINYINT(1) DEFAULT 0,                 -- 0=off, 1=on
  created INT NOT NULL,                        -- Unix timestamp
  updated INT NOT NULL                         -- Unix timestamp
)
```

---

## Code Examples

### Basic Feature Check
```php
$service = \Drupal::service('hefmart_flag.feature_toggle_service');

if ($service->isEnabled('new_dashboard')) {
  // Show new dashboard
} else {
  // Show legacy dashboard
}
```

### In Twig Template
```twig
{% if service.isEnabled('show_promo') %}
  <div class="promo">Special Offer!</div>
{% endif %}
```

### Conditional Feature
```php
if ($service->isEnabled('beta_features')) {
  $form['beta_settings'] = [
    '#type' => 'fieldset',
    '#title' => t('Beta Settings'),
  ];
}
```

### Kill Switch Pattern
```php
if (!$service->isEnabled('payments_enabled')) {
  throw new PaymentException('Payments are temporarily disabled.');
}
```

---

## Admin UI Workflow

1. Go to `/admin/hefmart_flag/toggles`
2. Click "+ Create New Feature Toggle"
3. Fill in:
   - **Toggle Key**: `feature_name` (machine name, locked after creation)
   - **Title**: `Feature Name` (human readable)
   - **Description**: `What this feature does`
   - **State**: Checkbox (checked=on, unchecked=off)
4. Click "Create Feature Toggle"
5. Use in code: `if ($service->isEnabled('feature_name')) { ... }`

---

## Files & Locations

### Service
- **File**: `src/Service/FeatureToggleService.php`
- **Service ID**: `hefmart_flag.feature_toggle_service`
- **Dependency**: `@database`

### Forms
- **Create/Edit**: `src/Form/FeatureToggleForm.php`
- **Delete**: `src/Form/FeatureToggleDeleteForm.php`

### Controller
- **File**: `src/Controller/HefmartFlagController.php`
- **Methods**: `featureToggles()`, `toggleFeatureState()`

### Drush Commands
- **File**: `src/Commands/HefmartFlagCommands.php`
- **6 Commands**: list, create, state, enable, disable, delete

### Database
- **Table**: `hefmart_feature_toggles`
- **Migration**: Run `drush updb`

---

## Key Characteristics

| Property | Value |
|----------|-------|
| **Toggle Key** | Unique, immutable, machine-readable |
| **Title** | Human-readable, updatable |
| **Description** | Optional, documentation field |
| **State** | 0 (off) or 1 (on), easily toggled |
| **Storage** | Database (persistent) |
| **Access** | Admin UI, Drush, Code API |
| **Permissions** | Currently 'access content' (can restrict) |
| **Timestamps** | Auto-managed (created, updated) |

---

## Deployment Checklist

```bash
# 1. Clear caches
drush cache:rebuild

# 2. Run database updates (creates table)
drush updb

# 3. Verify (go to admin UI)
open /admin/hefmart_flag/toggles

# 4. Create a test toggle
drush hefmart_flag:toggle-create test_toggle "Test Toggle" --state=1

# 5. Verify in code
php -r '$s = \Drupal::service("hefmart_flag.feature_toggle_service"); echo $s->isEnabled("test_toggle") ? "ON" : "OFF";'
```

---

## Common Patterns

### Feature Rollout
```php
if ($service->isEnabled('new_feature')) {
  // Gradually enable for all users
}
```

### A/B Testing
```php
if ($service->isEnabled('variation_a')) {
  $render = new VariationA();
} else {
  $render = new VariationB();
}
```

### Environment-Specific
```php
if ($service->isEnabled('debug_mode')) {
  $profiler->start();
}
```

### Rate Limiting
```php
if (!$service->isEnabled('api_rate_limiting')) {
  throw new RateLimitException();
}
```

---

## Documentation Files in Module

1. **DOCUMENTATION_INDEX.md** - Full docs overview
2. **FEATURE_TOGGLES.md** - Complete API reference
3. **QUICK_REFERENCE.md** - This reference card
4. **ARCHITECTURE.md** - System design & diagrams
5. **USAGE_EXAMPLES.md** - 10 real-world examples
6. **IMPLEMENTATION_CHECKLIST.md** - Deployment guide
7. **IMPLEMENTATION_SUMMARY.md** - What was added
8. **IMPLEMENTATION_COMPLETE.md** - Completion summary

---

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Table doesn't exist | Run `drush updb` |
| Service not found | Clear cache: `drush cache:rebuild` |
| Can't change toggle_key | It's immutable - delete and recreate |
| Drush commands not available | Clear cache and rebuild Drush |
| Permission denied | User needs 'access content' permission |
| Wrong state shown | Check if using `isEnabled()` correctly |

---

## Performance Tips

- Cache the result of `getToggleByKey()` if called frequently
- Use `isEnabled()` in conditions (simplest method)
- Consider database indexing for high-volume queries
- Avoid loops with individual toggle queries - use `getAllToggles()`

---

## Security Notes

✅ **SQL Safe** - Uses prepared statements
✅ **CSRF Protected** - Forms include token
✅ **Input Validated** - Form validation included
⚠️ **Access Control** - Currently 'access content' (consider restricting)
⚠️ **No Audit Log** - Consider adding for critical toggles

---

## Related Documentation

- **Drupal Services**: https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection
- **Drupal Forms**: https://www.drupal.org/docs/drupal-apis/form-api
- **Drush**: https://www.drush.org/

---

**Last Updated**: February 2026 | **Status**: ✅ Production Ready
**Module**: hefmart_flag | **Version**: 1.0

