# Feature Flag Template Component - Quick Start Guide

A Drupal component that uses the hefmart_flag module to conditionally load three different versions (released, beta, or previous) based on version toggle states.

## 🚀 Quick Setup (5 Minutes)

### 1. Install Dependencies
```bash
cd web/themes/custom/hefmart/templates/components/feature-flag-template
npm install
```

### 2. Build All Versions
```bash
npm run build:all
```

This creates three version bundles:
- `dist/released.js` & `dist/released.css` - Released/production version
- `dist/beta.js` & `dist/beta.css` - Beta/experimental version
- `dist/previous.js` & `dist/previous.css` - Previous stable version

### 3. Register Libraries in Drupal

Libraries are already defined in `hefmart.libraries.yml`:

```yaml
feature-flag-template_released:
  js:
    templates/components/feature-flag-template/dist/released.js: {}
  css:
    theme:
      templates/components/feature-flag-template/dist/released.css: {}

feature-flag-template_beta:
  js:
    templates/components/feature-flag-template/dist/beta.js: {}
  css:
    theme:
      templates/components/feature-flag-template/dist/beta.css: {}

feature-flag-template_previous:
  js:
    templates/components/feature-flag-template/dist/previous.js: {}
  css:
    theme:
      templates/components/feature-flag-template/dist/previous.css: {}
```

### 4. Component Template

The `paragraph--feature-flag-template.html.twig` uses boolean toggles to switch versions:

```twig
{# Switch based on which version toggle is active #}
{% if beta_toggle %}
  {{ include('themes/custom/hefmart/templates/components/feature-flag-template/src/beta/beta.html.twig') }}
{% elseif previous_version_toggle %}
  {{ include('themes/custom/hefmart/templates/components/feature-flag-template/src/previous/previous.html.twig') }}
{% else %}
  {# Default to release version #}
  {{ include('themes/custom/hefmart/templates/components/feature-flag-template/src/release/release.html.twig') }}
{% endif %}
```

### 5. Clear Drupal Cache

```bash
ddev drush cr
```

## 🎛️ How to Control Versions

### Via Admin UI
1. Navigate to `/admin/hefmart_flag/toggles`
2. Create a feature toggle for your component (e.g., "Feature Flag Template Beta")
3. Enable/disable the feature in the toggle admin
4. Associate with paragraph types as needed

### Via Drush
```bash
# List all toggles
ddev drush hefmart_flag:toggle-list

# Create a new toggle
ddev drush hefmart_flag:toggle-create "feature_flag_template_beta" "Feature Flag Template Beta" --state=0

# Enable the toggle
ddev drush hefmart_flag:toggle-enable 1
```

### In Code
```php
$service = \Drupal::service('hefmart_flag.feature_toggle_service');

if ($service->isEnabled('feature_flag_template_beta')) {
  // Load beta version
} else {
  // Load released version
}
```

## 📁 File Organization

```
feature-flag-template/
├── src/
│   ├── versions/
│   │   ├── v1/                 ← Original version
│   │   │   ├── v1.html.twig
│   │   │   ├── v1.js
│   │   │   └── v1.css
│   │   ├── v2/                 ← Second version (beta/experimental)
│   │   │   ├── v2.html.twig
│   │   │   ├── v2.js
│   │   │   └── v2.css
│   │   ├── v3/                 ← Third version (latest/refined)
│   │   │   ├── v3.html.twig
│   │   │   ├── v3.js
│   │   │   └── v3.css
│   │   └── shared/
│   │       ├── common.js       ← Shared code (available to all versions)
│   │       └── common.css      ← Common styles
│   ├── vite.config.js
│   ├── package.json
│   └── toggles.json            ← Feature toggle configuration
├── dist/                       # Compiled output (auto-generated)
│   ├── v1.*
│   ├── v2.*
│   ├── v3.*
│   └── common.*
├── paragraph--feature-flag-template.html.twig
└── README.md
```

### Version Roles

- **V1 (Original)**: First production version, stable but may show older design/features
- **V2 (Beta)**: Experimental version with new features, testing ground for improvements
- **V3 (Latest)**: Refined version, incorporates learnings from V1 and V2
- **Shared**: Common code/styles used by all versions

## 🛠️ Development Workflow

### Edit Version 1 Styles
1. Modify `src/versions/v1/v1.css`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser

### Edit Version 2 Styles
1. Modify `src/versions/v2/v2.css`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser

### Edit Version 3 Styles
1. Modify `src/versions/v3/v3.css`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser

### Edit Shared Styles
1. Modify `src/versions/shared/common.css`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser (all versions will reflect the change)

### Edit JavaScript

#### Version 1
1. Modify `src/versions/v1/v1.js`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser

#### Version 2
1. Modify `src/versions/v2/v2.js`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser

#### Version 3
1. Modify `src/versions/v3/v3.js`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser

#### Shared
1. Modify `src/versions/shared/common.js`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser (all versions will reflect the change)

### Switch Between Versions in Drupal

To test different versions:

1. Go to: **Admin → Hefmart Feature Flags → Toggles**
2. Find your feature toggle (e.g., "Feature Flag Template")
3. Click "Edit" to configure
4. Select which version(s) to enable:
   - **Version 1**: Enable for control/baseline group
   - **Version 2**: Enable for testing new features
   - **Version 3**: Enable for refined version testing
5. Click "Update Feature Toggle"
6. Refresh the page to see the version change

## 🔢 Managing Multiple Versions

The feature-flag-template component supports **three independent versions** that can each be enabled/disabled independently. This allows A/B testing or progressive rollout.

### Set Active Version (Admin UI)

1. Go to: **Admin → Hefmart Feature Flags → Toggles**
2. Find "Feature Flag Template" in the list
3. Each version can be toggled independently:
   - **Version 1**: Original stable version
   - **Version 2**: Experimental/beta features
   - **Version 3**: Latest refined version
4. Enable/disable any combination
5. Click "Save Configuration"

### Example Toggle Configuration

Multiple versions can be active simultaneously:
```
☑ Version 1  ☐ Version 2  ☐ Version 3  → Only V1 active (baseline)
☑ Version 1  ☑ Version 2  ☐ Version 3  → V1 & V2 active (A/B testing)
☐ Version 1  ☑ Version 2  ☑ Version 3  → V2 & V3 active (phased rollout)
☐ Version 1  ☐ Version 2  ☑ Version 3  → Only V3 active (full migration)
```

### Using Toggles in Templates

In your template, check which version is enabled:

```twig
{# Load appropriate version library #}
{% if is_feature_enabled('feature_flag_template_v1') %}
  {{ attach_library('hefmart/feature_flag_template_v1') }}
{% endif %}

{% if is_feature_enabled('feature_flag_template_v2') %}
  {{ attach_library('hefmart/feature_flag_template_v2') }}
{% endif %}

{% if is_feature_enabled('feature_flag_template_v3') %}
  {{ attach_library('hefmart/feature_flag_template_v3') }}
{% endif %}

{# Render different content based on version #}
<div class="feature-flag-template">
  {% if is_feature_enabled('feature_flag_template_v1') %}
    <section class="component--v1">
      <h2>Version 1 - Original</h2>
      {# V1 content #}
    </section>
  {% endif %}

  {% if is_feature_enabled('feature_flag_template_v2') %}
    <section class="component--v2">
      <h2>Version 2 - Beta</h2>
      {# V2 content with new features #}
    </section>
  {% endif %}

  {% if is_feature_enabled('feature_flag_template_v3') %}
    <section class="component--v3">
      <h2>Version 3 - Latest</h2>
      {# V3 content refined #}
    </section>
  {% endif %}
</div>
```

### Switch Versions (CLI)

Use Drush to manage feature toggles:

```bash
# Enable Version 1
ddev drush hefmart-flag:enable feature_flag_template_v1

# Enable Version 2 (beta)
ddev drush hefmart-flag:enable feature_flag_template_v2

# Enable Version 3 (latest)
ddev drush hefmart-flag:enable feature_flag_template_v3

# Disable a specific version
ddev drush hefmart-flag:disable feature_flag_template_v1

# Check current status
ddev drush hefmart-flag:status feature_flag_template
```

## 📦 NPM Scripts

```bash
npm run dev          # Development mode with hot reload
npm run build        # Build all versions and shared code
npm run build:v1    # Build only version 1
npm run build:v2    # Build only version 2
npm run build:v3    # Build only version 3
npm run build:all   # Build all versions (same as build)
npm run preview     # Preview built files in browser
```

## 🎨 Customizing Versions

### Version 1 (Original)

In `src/versions/v1/v1.js`:
```javascript
export default function initV1(element) {
  console.log('Loaded version 1 - Original');
  // Add V1 specific behavior
}
```

In `src/versions/v1/v1.css`:
```css
.feature-flag-template--v1 {
  /* Original stable styles */
  background: #ffffff;
  border: 1px solid #e0e0e0;
}
```

### Version 2 (Beta/Experimental)

In `src/versions/v2/v2.js`:
```javascript
export default function initV2(element) {
  console.log('Loaded version 2 - Beta');
  // Add V2 specific behavior (new features, animations, etc)
}
```

In `src/versions/v2/v2.css`:
```css
.feature-flag-template--v2 {
  /* Modern, enhanced styles */
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  transition: all 0.3s ease;
  animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}
```

### Version 3 (Latest/Refined)

In `src/versions/v3/v3.js`:
```javascript
export default function initV3(element) {
  console.log('Loaded version 3 - Latest');
  // Add V3 specific behavior (refined from V1 & V2)
}
```

In `src/versions/v3/v3.css`:
```css
.feature-flag-template--v3 {
  /* Refined version with best of V1 & V2 */
  background: #f8f9fa;
  border: 2px solid #007bff;
  border-radius: 8px;
  transition: all 0.2s ease;
}

.feature-flag-template--v3:hover {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}
```

### Shared Code (All Versions)

In `src/versions/shared/common.js`:
```javascript
// Functions used by ALL versions
export function initCommon(element) {
  console.log('Common code loaded for all versions');
}

export function calculateSize(base) {
  return base * 1.5;
}
```

In `src/versions/shared/common.css`:
```css
/* Common styles for all versions */
.feature-flag-template {
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto;
  padding: 20px;
  margin: 10px 0;
}

.feature-flag-template h2 {
  margin-top: 0;
  color: #333;
}
```

## 🔍 Testing

### Test Version 1
1. Enable only V1 toggle in admin UI
2. Disable V2 and V3 toggles
3. Refresh page
4. Should load version 1 with `v1.js` and `v1.css`

### Test Version 2
1. Enable only V2 toggle in admin UI
2. Disable V1 and V3 toggles
3. Refresh page
4. Should load version 2 with `v2.js` and `v2.css`

### Test Version 3
1. Enable only V3 toggle in admin UI
2. Disable V1 and V2 toggles
3. Refresh page
4. Should load version 3 with `v3.js` and `v3.css`

### A/B Testing Multiple Versions
1. Enable multiple versions (e.g., V1 and V2)
2. Refresh page
3. Both versions should load their CSS/JS
4. Check which elements have class markers:
   - `.feature-flag-template--v1` for V1
   - `.feature-flag-template--v2` for V2
   - `.feature-flag-template--v3` for V3

### Check Browser Console
```javascript
// Debug which versions loaded
console.log(document.querySelectorAll('[class*="feature-flag-template--v"]'));

// Check if specific version styles applied
console.log(getComputedStyle(document.querySelector('.feature-flag-template')));
```

### Common Issues

**Styles not updating?**
- Clear Drupal cache: `ddev drush cr`
- Clear browser cache: `Ctrl+Shift+Del`
- Run build: `npm run build:all`

**JavaScript not running?**
- Check browser console for errors
- Verify library was attached in template
- Ensure correct toggle is enabled in admin UI

**Multiple versions showing?**
- This is normal if multiple toggles are enabled
- Use CSS to hide unwanted versions, or disable unused toggles

## 🚀 Using with hefmart_flag Module

This component integrates with the **hefmart_flag** Drupal module for feature management.

### In Twig Templates
```twig
{# Check if specific version is enabled #}
{% if is_feature_enabled('feature_flag_template_v1') %}
  <div class="feature-flag-template--v1">
    <!-- Version 1 content -->
  </div>
{% endif %}

{% if is_feature_enabled('feature_flag_template_v2') %}
  <div class="feature-flag-template--v2">
    <!-- Version 2 content -->
  </div>
{% endif %}

{% if is_feature_enabled('feature_flag_template_v3') %}
  <div class="feature-flag-template--v3">
    <!-- Version 3 content -->
  </div>
{% endif %}
```

### Advanced: Conditional Version Loading
```twig
{# Load appropriate library based on enabled versions #}
{% if is_feature_enabled('feature_flag_template_v1') %}
  {{ attach_library('hefmart/feature-flag-template_v1') }}
{% endif %}

{% if is_feature_enabled('feature_flag_template_v2') %}
  {{ attach_library('hefmart/feature-flag-template_v2') }}
{% endif %}

{% if is_feature_enabled('feature_flag_template_v3') %}
  {{ attach_library('hefmart/feature-flag-template_v3') }}
{% endif %}

{# Always load shared code #}
{{ attach_library('hefmart/feature-flag-template_shared') }}
```

### Check Enabled Versions in PHP
```php
// In custom modules or theme hooks
function my_module_preprocess_paragraph__feature_flag_template(&$variables) {
  $variables['v1_enabled'] = \Drupal::service('hefmart_flag.manager')
    ->isFeatureEnabled('feature_flag_template_v1');
  
  $variables['v2_enabled'] = \Drupal::service('hefmart_flag.manager')
    ->isFeatureEnabled('feature_flag_template_v2');
    
  $variables['v3_enabled'] = \Drupal::service('hefmart_flag.manager')
    ->isFeatureEnabled('feature_flag_template_v3');
}
```

## 🆘 Troubleshooting

**Q: Build fails with "glob is not defined"**
A: Run `npm install` to install all dependencies

**Q: Styles not applying**
A: 
1. Run `npm run build:all`
2. Clear Drupal cache: `ddev drush cr`
3. Hard refresh browser (Ctrl+Shift+R)
4. Check DevTools to verify CSS file is loaded

**Q: JavaScript not executing**
A: 
1. Check browser console for errors
2. Verify `dist/release.js` and `dist/beta.js` exist
3. Ensure libraries are registered in `hefmart.libraries.yml`
4. Check that Drupal cache is cleared

**Q: How do I roll back to released version?**
A: Simply disable the feature toggle in the admin UI (`/admin/hefmart_flag/toggles`). The released version will load automatically.

**Q: Can I use feature toggles to control other aspects?**
A: Yes! Check the hefmart_flag module documentation for advanced features like paragraph type associations.

## 📚 Related Documentation

- **[README.md](README.md)** - Detailed component documentation
- **[../../hefmart_flag/README.md](../../../../../../web/modules/custom/hefmart_flag/README.md)** - hefmart_flag module documentation
- **[../../hefmart_flag/QUICK_REFERENCE.md](../../../../../../web/modules/custom/hefmart_flag/QUICK_REFERENCE.md)** - API quick reference

## 🎯 Next Steps

1. **Install dependencies**: `npm install`
2. **Build component**: `npm run build:all`
3. **Create feature toggle** in Drupal admin at `/admin/hefmart_flag/toggles`
4. **Clear cache**: `ddev drush cr`
5. **Test toggling**: Enable/disable the feature to see version switch
6. **Customize**: Edit files in `src/` to match your needs
7. **Deploy**: Use safe Drush migrations: `ddev drush updb`

## 📞 Support

For issues with:
- **Component building**: Check Vite configuration in `vite.config.js`
- **Drupal integration**: See hefmart_flag module documentation
- **Feature toggles**: Visit `/admin/hefmart_flag` in your Drupal instance

---

**Last Updated**: March 3, 2026  
**Compatible With**: hefmart_flag module 1.0.0+  
**Drupal Version**: 10.x, 11.x
