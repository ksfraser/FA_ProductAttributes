# FR-PA-006-001 — Clone options UI on Variations tab

@BABOK Related: UC-PA-006, BR-PA-006

## Status

Draft

## Requirement

`VariationActionButtons` shall render checkboxes between "Generate Combinations"
and "Create Child Product" for: `clone_sales_price`, `clone_purchase_data`,
`clone_urls`, `clone_media`.

## Acceptance Criteria

1. Each checkbox has a stable name/id usable as a POST key.
2. Labels are user-visible: Clone Sales Price, Clone Purchase Data, Clone URLs, Clone Media.
3. The control row remains inside the host FA form (no nested form).

## Relationships

**Use Cases:** `FA_ProductAttributes/ProjectDcs/UC-PA-006-selective-clone-on-child-creation.md`
**Tests:** UAT-PA-006-001; `plugin-tests/VariationActionButtonsTest.php`; `plugin-tests/Tabs/VariationsTabTest.php`; `plugin-tests/PA006CloneOptionsIntegrationTest.php`
