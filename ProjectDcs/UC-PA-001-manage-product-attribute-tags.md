# UC-PA-001 — Manage product attribute tags

@BABOK Related: UC-PA-001, BR-PA-001, FR-PA-001-001, FR-PA-001-002, FR-PA-001-003

Status: Draft — design only
Module: FA_ProductAttributes

## Summary
The Tags tab keeps product–tag associations in sync on Save, without being
confused by category DDL values, and preserves category-derived tags.

## Actors
- Product editor

## Preconditions
- A product exists; tags and categories are defined.

## Main flow
1. On Save, call `syncAssignments(stockId, tagIds)` with the selected tag ids.
2. A plain Save must not interpret `pa_category_id` as an add-category request.
3. After syncing, re-apply tags derived from assigned categories.
4. Adding a category is done only via the dedicated Add Category button.

## Alternate flows
- **3a. Category-derived tag removed by sync:** it is re-added so Save never
  silently drops it.

## Postconditions
- Tag associations match the checkboxes; category assignments only change via
  their dedicated action.

## Acceptance
- Checkbox sync, DDL non-assignment and category-tag retention per UAT-PA-001.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/BR-PA-001-product-attribute-tags-management.md`
**Children:** _none_
**Requirements covered:** BR-PA-001, FR-PA-001-001, FR-PA-001-002, FR-PA-001-003
**Tests:** UAT-PA-001
