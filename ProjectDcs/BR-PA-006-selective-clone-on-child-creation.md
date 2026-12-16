# BR-PA-006 — Selective cloning when creating child products

@BABOK Related: UC-PA-006, BR-PA-006

## Status

Draft

## Statement

When generating child products from a parent, the system shall allow the user to
select whether to clone Sales Pricing, Purchase Data, URLs, and Media. Barcodes
and trade-identification values shall not be cloned because they must be unique.

## Rationale

Not all variations share the same price, supplier data, or media. Cloning must be
explicit to avoid incorrect commercial data and duplicate unique identifiers.

## Acceptance Criteria

1. Variations UI shows checkboxes for Clone Sales Price, Clone Purchase Data, Clone URLs, Clone Media.
2. Create Child Product clones only the selected categories.
3. Sales Price clone copies parent `prices` rows to the new child.
4. Purchase Data clone copies parent `purch_data` rows to the new child.
5. URLs clone copies parent URL/media-attachment rows to the new child.
6. Media clone copies parent product media rows to the new child.
7. Barcode/trade ID fields are not copied (UPC, EAN, GTIN, ISBN, ASIN, internal barcode).

## Relationships

**Use Cases:** `FA_ProductAttributes/ProjectDcs/UC-PA-006-selective-clone-on-child-creation.md`
**Tests:** UAT-PA-006; `plugin-tests/VariationActionButtonsTest.php`; `plugin-tests/CreateChildProductCloneOptionsTest.php`; `plugin-tests/PA006CloneOptionsIntegrationTest.php`; `plugin-tests/Tabs/VariationsTabTest.php`
