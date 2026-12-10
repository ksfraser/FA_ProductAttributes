# UC-PA-004 — Autoload module dependencies

@BABOK Related: UC-PA-004, BR-PA-004

Status: Draft — design only
Module: FA_ProductAttributes

## Summary
`hooks.php` loads Composer dependencies from the local vendor directory and
falls back to running Composer when it is missing, avoiding class-redeclare
fatals.

## Actors
- Module bootstrap (system)

## Preconditions
- The module is installed and activated.

## Main flow
1. If `vendor/autoload.php` exists, require it and return.
2. If `composer.json` exists but the autoloader is missing, run
   `composer install` via `exec()`.
3. Do not load `ComposerDependencies` from another module's PSR-4 path.

## Alternate flows
- **2a. Composer fails:** surface the failure without redeclaring classes.

## Postconditions
- Dependencies load once; consuming modules' autoloaders are not corrupted.

## Acceptance
- Vendor load and fallback per UAT-PA-004.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/BR-PA-004-module-autoloading.md`
**Children:** _none_
**Requirements covered:** BR-PA-004
**Tests:** UAT-PA-004
