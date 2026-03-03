# Database Migration Best Practices - Quick Reference

## The Problem with Uninstall/Reinstall

```bash
# ❌ NOT RECOMMENDED - LOSES ALL DATA
ddev drush pm:uninstall hefmart_flag -y
ddev drush pm:install hefmart_flag -y
```

**Issues**:
- ❌ All feature toggles deleted
- ❌ All paragraph associations deleted
- ❌ Can't track changes
- ❌ Not safe for production
- ❌ Goes against Drupal standards

## The Solution: Update Hooks

```bash
# ✅ RECOMMENDED - PRESERVES ALL DATA
ddev drush updb
```

**Benefits**:
- ✅ Data preserved
- ✅ Changes tracked
- ✅ Safe to run multiple times
- ✅ Production-safe
- ✅ Follows Drupal standards

## How It Works

1. **Create update hook** in `hefmart_flag.install`:
   ```php
   function hefmart_flag_update_10001() {
     // Your schema changes here
   }
   ```

2. **Run updates**:
   ```bash
   ddev drush updb
   ```

3. **Drupal tracks** which updates have been applied

## Current Status

The `hefmart_flag_update_10001()` hook has been created to handle the feature toggle to paragraph types junction table. It's safe to run and won't error if the table already exists.

## Future Schema Changes

For any future changes, follow this pattern:

1. Create a new update hook (10002, 10003, etc.)
2. Add safety checks (table/field exists?)
3. Use Drupal's Schema API
4. Test with `ddev drush updb`
5. Deploy using `ddev drush updb` on production

See `MIGRATION_STRATEGY.md` for detailed examples and best practices.

## Drush Commands

```bash
# Check what updates need to run
ddev drush updb

# Simulate updates (dry run)
ddev drush updb --simulate

# View update details
ddev drush updb --detail

# Check module schema version
ddev drush php:eval "echo \Drupal::keyValue('system.schema')->get('hefmart_flag');"
```

## Key Takeaway

**Never use uninstall/reinstall for schema changes.** Always use update hooks via `ddev drush updb`.
