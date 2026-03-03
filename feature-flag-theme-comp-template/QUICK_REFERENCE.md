# Three-Version Toggle System - Quick Reference

## Directory Structure

```
feature-flag-template/
├── src/versions/
│   ├── v1/          → Original version
│   ├── v2/          → Beta/experimental version
│   ├── v3/          → Latest/refined version
│   └── shared/      → Common code for all versions
├── dist/            → Compiled output
├── README.md        → Full documentation
├── QUICKSTART.md    → Developer guide
├── MIGRATION_SUMMARY.md → Migration guide
└── IMPLEMENTATION_CHECKLIST.md → Implementation steps
```

## Version Definitions

| Version | Name | Purpose | Files |
|---------|------|---------|-------|
| V1 | Original | Stable baseline | `v1/v1.js`, `v1/v1.css` |
| V2 | Beta | Experimental features | `v2/v2.js`, `v2/v2.css` |
| V3 | Latest | Refined version | `v3/v3.js`, `v3/v3.css` |
| Shared | - | Common utilities | `shared/common.js`, `shared/common.css` |

## Feature Toggles

```
feature_flag_template_v1    # Enable/disable V1
feature_flag_template_v2    # Enable/disable V2
feature_flag_template_v3    # Enable/disable V3
```

**Note**: Multiple toggles can be enabled simultaneously.

## Build Commands

```bash
npm run dev          # Development mode with HMR
npm run build        # Build all versions
npm run build:v1     # Build V1 only
npm run build:v2     # Build V2 only
npm run build:v3     # Build V3 only
npm run preview      # Preview built assets
```

## Drupal Commands

```bash
# Enable version(s)
ddev drush hefmart-flag:enable feature_flag_template_v1
ddev drush hefmart-flag:enable feature_flag_template_v2
ddev drush hefmart-flag:enable feature_flag_template_v3

# Disable version(s)
ddev drush hefmart-flag:disable feature_flag_template_v1

# Check status
ddev drush hefmart-flag:status

# Clear cache
ddev drush cr
```

## Common Tasks

### Test V1 Only
```bash
ddev drush hefmart-flag:enable feature_flag_template_v1
ddev drush hefmart-flag:disable feature_flag_template_v2
ddev drush hefmart-flag:disable feature_flag_template_v3
ddev drush cr
# Refresh browser
```

### Test V1 vs V2 (A/B Testing)
```bash
ddev drush hefmart-flag:enable feature_flag_template_v1
ddev drush hefmart-flag:enable feature_flag_template_v2
ddev drush hefmart-flag:disable feature_flag_template_v3
ddev drush cr
# Refresh browser
```

### Test V3 Only
```bash
ddev drush hefmart-flag:disable feature_flag_template_v1
ddev drush hefmart-flag:disable feature_flag_template_v2
ddev drush hefmart-flag:enable feature_flag_template_v3
ddev drush cr
# Refresh browser
```

### Safe Migration V1 → V3
```bash
ddev drush hefmart-flag:enable feature_flag_template_v1
ddev drush hefmart-flag:disable feature_flag_template_v2
ddev drush hefmart-flag:enable feature_flag_template_v3
ddev drush cr
# Gradually reduce V1 traffic
# Gradually increase V3 traffic
```

### Rollback to V1
```bash
ddev drush hefmart-flag:enable feature_flag_template_v1
ddev drush hefmart-flag:disable feature_flag_template_v2
ddev drush hefmart-flag:disable feature_flag_template_v3
ddev drush cr
# Refresh browser
```

## File Locations

### Styles
- V1: `src/versions/v1/v1.css`
- V2: `src/versions/v2/v2.css`
- V3: `src/versions/v3/v3.css`
- Shared: `src/versions/shared/common.css`

### JavaScript
- V1: `src/versions/v1/v1.js`
- V2: `src/versions/v2/v2.js`
- V3: `src/versions/v3/v3.js`
- Shared: `src/versions/shared/common.js`

### HTML/Twig
- Template: `paragraph--feature-flag-template.html.twig`
- Libraries: `hefmart.libraries.yml`

## Testing Scenarios

### Scenario 1: Baseline
```
✓ V1 | ✗ V2 | ✗ V3
```
Use as control group for comparisons.

### Scenario 2: A/B Testing
```
✓ V1 | ✓ V2 | ✗ V3
```
Split traffic between V1 (current) and V2 (test).

### Scenario 3: Progressive Rollout
```
✓ V1 | ✗ V2 | ✓ V3
```
Migrate from V1 to V3, skip experimental V2.

### Scenario 4: Full Migration
```
✗ V1 | ✗ V2 | ✓ V3
```
Complete migration to new version.

### Scenario 5: Multi-Version Test
```
✓ V1 | ✓ V2 | ✓ V3
```
Test all three versions simultaneously (A/B/C testing).

## Browser DevTools Verification

### Check Which Versions Loaded
```javascript
// In browser console
document.querySelectorAll('[class*="feature-flag-template--v"]')
```

### Check CSS Applied
```javascript
// In browser console
const element = document.querySelector('.feature-flag-template');
getComputedStyle(element);
```

### Check JavaScript Loaded
```javascript
// In browser console
console.log(window.featureFlagTemplate)  // Check for version markers
```

## Performance Tips

1. **Only enable needed versions**: Disable unused versions
2. **Test after build**: Always run `npm run build:all`
3. **Clear cache**: Always run `ddev drush cr`
4. **Hard refresh browser**: `Ctrl+Shift+Del`
5. **Check console**: Look for JS errors in DevTools

## Troubleshooting

| Problem | Solution |
|---------|----------|
| Styles not updating | `npm run build:all` → `ddev drush cr` → `Ctrl+Shift+Del` |
| JS not executing | Check toggle enabled in admin UI, verify library attached |
| Build fails | `rm -rf node_modules` → `npm install` → `npm run build:all` |
| Wrong version showing | Disable unused toggles, clear cache |
| Multiple versions appearing | Normal if multiple toggles enabled, use CSS to hide unwanted ones |

## Quick Links

- **Full Documentation**: [README.md](./README.md)
- **Developer Guide**: [QUICKSTART.md](./QUICKSTART.md)
- **Migration Guide**: [MIGRATION_SUMMARY.md](./MIGRATION_SUMMARY.md)
- **Implementation Steps**: [IMPLEMENTATION_CHECKLIST.md](./IMPLEMENTATION_CHECKLIST.md)
- **Feature Flag Module**: `/modules/custom/hefmart_flag/README.md`

## CSS Classes

Each enabled version gets a class:
- V1: `.feature-flag-template--v1`
- V2: `.feature-flag-template--v2`
- V3: `.feature-flag-template--v3`

Use these in CSS to style version-specific content:
```css
.feature-flag-template--v1 { /* V1 styles */ }
.feature-flag-template--v2 { /* V2 styles */ }
.feature-flag-template--v3 { /* V3 styles */ }
```

## Key Differences from Previous System

| Aspect | Old (2 versions) | New (3 versions) |
|--------|------------------|------------------|
| **Versions** | Released, Beta | V1, V2, V3 |
| **Toggle Count** | 1 per component | 3 (one per version) |
| **Exclusivity** | Only one active | Multiple can be active |
| **A/B Testing** | No | Yes (V1 vs V2 vs V3) |
| **Safe Migration** | No | Yes (V1 + V3 path) |
| **Shared Code** | Optional | Built-in |

## Next Steps

1. **Read**: Start with README.md overview
2. **Understand**: Review version roles and use cases
3. **Build**: Run `npm run build:all`
4. **Test**: Test each version individually
5. **Deploy**: Follow MIGRATION_SUMMARY.md deployment steps

---

**Last Updated**: 2024
**Documentation Status**: ✅ Complete
**System Version**: 3-Version Toggle System