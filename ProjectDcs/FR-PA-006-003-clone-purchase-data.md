# FR-PA-006-003 — Clone purchase data on child creation

@BABOK Related: UC-PA-006, BR-PA-006

## Status

Draft

## Requirement

When `clone_purchase_data` is selected, child creation shall copy parent
`purch_data` rows to the child stock_id. When not selected, no rows are copied.

## Acceptance Criteria

1. Copied rows preserve supplier, price, conversion factor and supplier UOM/part data.
2. `stock_id` is replaced with the child stock_id.
3. No-op when parent has no purch_data rows.

## Relationships

**Use Cases:** `FA_ProductAttributes/ProjectDcs/UC-PA-006-selective-clone-on-child-creation.md`
**Tests:** UAT-PA-006-003; `plugin-tests/CreateChildProductCloneOptionsTest.php`; `plugin-tests/PA006CloneOptionsIntegrationTest.php`
