# UAT-PA-003 — Product URL management

@BABOK Related: UC-PA-003, BR-PA-003, FR-PA-003-001

| | |
|---|---|
| ID | UAT-PA-003 |
| Status | Draft — not executed |
| Module | FA_ProductAttributes |
| Environment | FA 2.4.19 + FA_ProductAttributes, MySQL |

## Use Cases

- `FA_ProductAttributes/ProjectDcs/UC-PA-003-manage-product-urls.md`

## Test Cases

### UAT-PA-003-001-add-url

**Given** a product,
**When** a URL and description are added,
**Then** the URL is stored and displayed.

### UAT-PA-003-002-empty-rejected

**Given** a blank or whitespace URL,
**When** Add is submitted,
**Then** an error is shown and the DAO is not called.

### UAT-PA-003-003-delete-with-confirm

**Given** a stored URL,
**When** delete is chosen and confirmed,
**Then** only that URL is removed.

### UAT-PA-003-004-url-input-type

**Given** the Add URL form,
**When** it renders,
**Then** the field is `type="url"`.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/UC-PA-003-manage-product-urls.md`
**Requirements covered:** BR-PA-003, FR-PA-003-001
**Tests:** _none_
