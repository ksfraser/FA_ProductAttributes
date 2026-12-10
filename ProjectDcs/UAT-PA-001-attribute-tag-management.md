# UAT-PA-001 — Attribute tag management

@BABOK Related: UC-PA-001, BR-PA-001, FR-PA-001-001, FR-PA-001-002, FR-PA-001-003

| | |
|---|---|
| ID | UAT-PA-001 |
| Status | Draft — not executed |
| Module | FA_ProductAttributes |
| Environment | FA 2.4.19 + FA_ProductAttributes, MySQL |

## Use Cases

- `FA_ProductAttributes/ProjectDcs/UC-PA-001-manage-product-attribute-tags.md`

## Test Cases

### UAT-PA-001-001-save-syncs-checkboxes

**Given** tags ticked on the Tags tab,
**When** Save is clicked,
**Then** `syncAssignments` receives exactly the ticked ids.

### UAT-PA-001-002-plain-save-no-category

**Given** a `pa_category_id` DDL value in POST,
**When** a plain Save runs,
**Then** no category assignment is created.

### UAT-PA-001-003-category-tag-retained

**Given** a category-derived tag,
**When** tags are synced on Save,
**Then** the derived tag is re-applied and not lost.

### UAT-PA-001-004-remove-category

**Given** an assigned category,
**When** the user removes it and saves,
**Then** it is not silently re-added.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/UC-PA-001-manage-product-attribute-tags.md`
**Requirements covered:** BR-PA-001, FR-PA-001-001, FR-PA-001-002, FR-PA-001-003
**Tests:** _none_
