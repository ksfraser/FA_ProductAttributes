# UAT-PA-006 — Selective clone on child creation

@BABOK Related: UC-PA-006, BR-PA-006, FR-PA-006-001..FR-PA-006-006

| | |
|---|---|
| ID | UAT-PA-006 |
| Status | Draft — not executed |
| Module | FA_ProductAttributes |
| Environment | FA 2.4.19 + FA_ProductAttributes, MySQL |

## Use Cases

- `FA_ProductAttributes/ProjectDcs/UC-PA-006-selective-clone-on-child-creation.md`

## Test Cases

### UAT-PA-006-001-ui-checkboxes
**Given** a parent with a saved combo pool,
**When** Variations tab renders,
**Then** Clone Sales Price/Purchase Data/URLs/Media checkboxes appear between Generate Combinations and Create Child Product.

### UAT-PA-006-002-clone-sales-price
**Given** clone_sales_price selected and parent has prices,
**When** Create Child Product runs,
**Then** child has matching `prices` rows and no prices copied when unselected.

### UAT-PA-006-003-clone-purchase-data
**Given** clone_purchase_data selected and parent has purch_data,
**When** Create Child Product runs,
**Then** child has matching `purch_data` rows and no rows copied when unselected.

### UAT-PA-006-004-clone-urls
**Given** clone_urls selected and parent has URL attachments,
**When** Create Child Product runs,
**Then** child has matching URL rows and no rows copied when unselected.

### UAT-PA-006-005-clone-media
**Given** clone_media selected and parent has media,
**When** Create Child Product runs,
**Then** child has matching media rows and no rows copied when unselected.

### UAT-PA-006-006-no-unique-identifiers
**Given** parent has UPC/EAN/GTIN/ISBN/ASIN/internal_barcode,
**When** child is created/cloned,
**Then** those unique fields are not copied to child.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/UC-PA-006-selective-clone-on-child-creation.md`
**Requirements covered:** BR-PA-006, FR-PA-006-001..FR-PA-006-006
**Tests:** UAT-PA-006-001..UAT-PA-006-006; `plugin-tests/VariationActionButtonsTest.php`; `plugin-tests/CreateChildProductCloneOptionsTest.php`; `plugin-tests/PA006CloneOptionsIntegrationTest.php`; `plugin-tests/Tabs/VariationsTabTest.php`
