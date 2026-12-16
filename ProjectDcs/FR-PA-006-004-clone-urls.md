# FR-PA-006-004 — Clone URLs on child creation

@BABOK Related: UC-PA-006, BR-PA-006

## Status

Draft

## Requirement

When `clone_urls` is selected, child creation shall copy parent URL rows
(`product_media_attachments`) to the child stock_id. When not selected, no rows
are copied.

## Acceptance Criteria

1. Copied rows preserve URL and description.
2. `stock_id` is replaced with child stock_id; surrogate id is not copied.
3. No-op when parent has no URL rows.

## Relationships

**Use Cases:** `FA_ProductAttributes/ProjectDcs/UC-PA-006-selective-clone-on-child-creation.md`
**Tests:** UAT-PA-006-004; `plugin-tests/CreateChildProductCloneOptionsTest.php`; `plugin-tests/PA006CloneOptionsIntegrationTest.php`
