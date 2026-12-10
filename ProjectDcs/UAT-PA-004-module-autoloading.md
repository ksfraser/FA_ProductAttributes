# UAT-PA-004 — Module autoloading

@BABOK Related: UC-PA-004, BR-PA-004

| | |
|---|---|
| ID | UAT-PA-004 |
| Status | Draft — not executed |
| Module | FA_ProductAttributes |
| Environment | FA 2.4.19 + FA_ProductAttributes, MySQL |

## Use Cases

- `FA_ProductAttributes/ProjectDcs/UC-PA-004-autoload-module-dependencies.md`

## Test Cases

### UAT-PA-004-001-vendor-present

**Given** `vendor/autoload.php` exists,
**When** `hooks.php` boots,
**Then** it is required and returned.

### UAT-PA-004-002-vendor-missing

**Given** `composer.json` but no vendor autoloader,
**When** `hooks.php` boots,
**Then** `composer install` runs via `exec()`.

### UAT-PA-004-003-no-redeclare

**Given** another module already registered the same FQCN,
**When** this module boots,
**Then** no "Cannot redeclare class" fatal occurs.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/UC-PA-004-autoload-module-dependencies.md`
**Requirements covered:** BR-PA-004
**Tests:** _none_
