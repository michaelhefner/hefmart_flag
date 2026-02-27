# Hefmart Flag Tests

This directory contains tests for the Hefmart Flag module.

## Running Tests

### Run all tests
```bash
cd /home/anton/code/drupal/ddev
ddev php ./vendor/bin/phpunit --configuration web/modules/custom/hefmart_flag/phpunit.xml.dist
```

### Run specific test class
```bash
cd /home/anton/code/drupal/ddev
ddev php ./vendor/bin/phpunit web/modules/custom/hefmart_flag/tests/src/Unit/Service/ParagraphVersionServiceTest.php
```

### Run tests with coverage report
```bash
cd /home/anton/code/drupal/ddev
ddev php ./vendor/bin/phpunit --configuration web/modules/custom/hefmart_flag/phpunit.xml.dist --coverage-html coverage/
```

## Test Structure

- `tests/src/Unit/` - Unit tests that test individual components in isolation

### ParagraphVersionServiceTest
Tests for the `ParagraphVersionService` service class, including:
- `testGetVersionReturnsVersionWhenExists()` - Verifies that version numbers are correctly retrieved from the database
- `testGetVersionReturnsDefaultWhenNotExists()` - Verifies that a default version of 1 is returned when no record exists
- `testSetVersionReturnsTrue()` - Verifies that setting a version returns true on success
- `testIncrementVersionIncreasesVersion()` - Verifies that incrementing a version increases it by 1
- `testResetAllVersions()` - Verifies that resetting all versions returns true on success

## Test Philosophy

These tests use mock objects to isolate the service from its dependencies (database and entity type manager). This allows for fast, focused unit tests that don't require a full Drupal installation.

## Adding New Tests

When adding new tests:
1. Create a new test class in the appropriate directory under `tests/src/`
2. Extend `PHPUnit\Framework\TestCase` for unit tests
3. Name test files with `Test` suffix (e.g., `MyClassTest.php`)
4. Name test methods with `test` prefix (e.g., `testSomethingWorks()`)
5. Update `phpunit.xml.dist` to include the new test file if it's not auto-discovered
