# FR-PA-006-005 — Clone media on child creation

@BABOK Related: UC-PA-006, BR-PA-006

## Status

Draft

## Requirement

When `clone_media` is selected, child creation shall copy parent
`product_media` rows to the child stock_id. When not selected, no rows are copied.

## Acceptance Criteria

1. Copied rows preserve url, alt_text, sort_order, media_type, is_primary, download_url.
2. `stock_id` is replaced with child stock_id; surrogate id is not copied.
3. No-op when parent has no media rows.

## Relationships

**Use Cases:** `FA_ProductAttributes/ProjectDcs/UC-PA-006-selective-clone-on-child-creation.md`
**Tests:** UAT-PA-006-005; `plugin-tests/CreateChildProductCloneOptionsTest.php`; `plugin-tests/PA006CloneOptionsIntegrationTest.php`
