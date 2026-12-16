# FR-PA-006-002 — Clone sales prices on child creation

@BABOK Related: UC-PA-006, BR-PA-006

## Status

Draft

## Requirement

When `clone_sales_price` is selected, child creation shall copy all parent rows
from `prices` to the child stock_id. When not selected, no `prices` rows are copied.

## Acceptance Criteria

1. Each copied row preserves `sales_type_id`, `curr_abrev`, and `price`.
2. `stock_id` is replaced with the child stock_id.
3. No-op when parent has no price rows.

## Relationships

**Use Cases:** `FA_ProductAttributes/ProjectDcs/UC-PA-006-selective-clone-on-child-creation.md`
**Tests:** UAT-PA-006-002; `plugin-tests/CreateChildProductCloneOptionsTest.php`; `plugin-tests/PA006CloneOptionsIntegrationTest.php`
