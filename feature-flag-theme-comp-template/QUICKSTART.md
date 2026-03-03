# Feature Flag Template Component - Quick Start Guide

A Drupal component that uses the hefmart_flag module to conditionally load different versions (released vs beta) based on feature toggle states.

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

This creates:
- `dist/release.js` - Released version bundle
- `dist/release.css` - Released version styles
- `dist/beta.js` - Beta version bundle
- `dist/beta.css` - Beta version styles

### 3. Register Libraries in Drupal

Edit `hefmart.libraries.yml` in the theme:

```yaml
feature-flag-template_released:
  js:
    '../../templates/components/feature-flag-template/dist/release.js': {}
  css:
    theme:
      '../../templates/components/feature-flag-template/dist/release.css': {}

feature-flag-template_beta:
  js:
    '../../templates/components/feature-flag-template/dist/beta.js': {}
  css:
    theme:
      '../../templates/components/feature-flag-template/dist/beta.css': {}
```

### 4. Component Template

The `paragraph--feature-flag-template.html.twig` includes:

```twig
{% if global_version_number >= 2 %}
  {{ attach_library('hefmart/feature-flag-template_beta') }}
  {{ include('themes/custom/hefmart/templates/components/feature-flag-template/src/beta/beta.html.twig') }}
{% else %}
  {{ attach_library('hefmart/feature-flag-template_released') }}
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
│   ├── release/
│   │   ├── release.html.twig   ← Stable released version
│   │   ├── release.js
│   │   └── release.css
│   ├── beta/
│   │   ├── beta.html.twig      ← Beta/experimental version
│   │   ├── beta.js
│   │   └── beta.css
│   └── shared/
│       └── common.js           ← Shared code
├── dist/                       # Compiled output (auto-generated)
├── paragraph--feature-flag-template.html.twig
├── vite.config.js
├── package.json
└── README.md
```

## 🛠️ Development Workflow

### Edit Released Version Styles
1. Modify `src/release/release.css`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser

### Edit Beta Version Styles
1. Modify `src/beta/beta.css`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser

### Edit JavaScript
1. Modify `src/release/release.js` or `src/beta/beta.js`
2. Run `npm run build:all`
3. Clear Drupal cache: `ddev drush cr`
4. Refresh browser

### Switch Between Versions in Drupal

1. Go to: **Admin → Hefmart Feature Flags → Toggles**
2. Find your feature toggle (e.g., "Feature Flag Template Beta")
3. Click "Edit" to configure
4. Check/uncheck the "Enable this feature toggle" box
5. Click "Update Feature Toggle"
6. Refresh the page to see the version change

## 📦 NPM Scripts

```bash
npm run dev          # Development mode with hot reload
npm run build        # Build all versions
npm run build:release # Build only released version
npm run build:beta   # Build only beta version
npm run build:all    # Build all versions (same as build)
npm run preview      # Preview built files in browser
```

## 🎨 Customizing Versions

### Add Custom Released Version Logic

In `src/release/release.js`:
```javascript
export default function initReleased(element) {
  console.log('Loaded released version');
  // Add released version specific behavior
}
```

### Add Custom Beta Version Logic

In `src/beta/beta.js`:
```javascript
export default function initBeta(element) {
  console.log('Loaded beta version');
  // Add beta version specific behavior (animations, new features, etc)
}
```

### Add Version-Specific Styles

Released version (`src/release/release.css`):
```css
.feature-flag-template--released {
  /* Stable, minimal styles */
  background: #f5f5f5;
  transition: none;
}
```

Beta version (`src/beta/beta.css`):
```css
.feature-flag-template--beta {
  /* Modern, enhanced styles */
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  transition: all 0.3s ease;
  animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}
```

## 🔍 Testing

### Test Released Version
1. Disable the feature toggle in admin UI
2. Refresh page
3. Should load released version with `release.js` and `release.css`

### Test Beta Version
1. Enable the feature toggle in admin UI
2. Refresh page
3. Should load beta version with `beta.js` and `beta.css`

### Check Browser Console
```javascript
// Debug which version loaded
console.log(document.querySelector('[data-component="feature-flag-template"]'));
```

## 🚀 Using with hafmart_flag Module

This component integrates with the **hefmart_flag** Drupal module for feature management.

### In Twig Templates
```twig
{# Make feature toggle available in template #}
{% if has_feature_toggle('feature_flag_template_beta') %}
  {# Beta features available #}
  <div class="beta-badge">Beta Version</div>
{% endif %}
```

### Advanced: Check Paragraph Type Specific Toggle
```twig
{# In paragraph template #}
{% if global_version_number >= 2 and has_feature_toggle('feature_flag_template_beta') %}
  {{ attach_library('hefmart/feature-flag-template_beta') }}
{% else %}
  {{ attach_library('hefmart/feature-flag-template_released') }}
{% endif %}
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
