# UC-PA-006 — Selectively clone parent data when creating child products

@BABOK Related: UC-PA-006, BR-PA-006, FR-PA-006-001, FR-PA-006-002, FR-PA-006-003, FR-PA-006-004, FR-PA-006-005, FR-PA-006-006

Status: Draft — design only
Module: FA_ProductAttributes

## Summary
When creating child products from the Variations tab, the user can choose which
parent data to clone: sales pricing, purchase data, URLs, and/or media.

## Actors
- Product editor

## Preconditions
- Parent product exists and has a saved combination pool.

## Main flow
1. User selects desired clone checkboxes (Sales Price, Purchase Data, URLs, Media).
2. User clicks "Create Child Product".
3. System creates missing child products and clones only selected data categories.
4. System does not clone barcode/trade-identification fields that must remain unique.

## Alternate flows
- **1a. No clone options selected:** child is created with existing base/attribute behavior; no selected optional data cloned.
- **3a. Parent has no rows for a selected category:** clone for that category is a no-op.

## Postconditions
- Each created child has only the selected optional data cloned from the parent.

## Acceptance
- Per UAT-PA-006.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/BR-PA-006-selective-clone-on-child-creation.md`
**Children:** _none_
**Requirements covered:** BR-PA-006, FR-PA-006-001..FR-PA-006-006
**Tests:** UAT-PA-006; `plugin-tests/VariationActionButtonsTest.php`; `plugin-tests/CreateChildProductCloneOptionsTest.php`; `plugin-tests/PA006CloneOptionsIntegrationTest.php`; `plugin-tests/Tabs/VariationsTabTest.php`
