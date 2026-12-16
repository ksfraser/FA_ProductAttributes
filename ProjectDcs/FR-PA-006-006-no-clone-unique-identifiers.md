# FR-PA-006-006 — Do not clone unique barcodes/trade IDs

@BABOK Related: UC-PA-006, BR-PA-006

## Status

Draft

## Requirement

Child creation shall not copy unique barcode/trade-identification fields from the
parent's identifier record. Brand/manufacturer/model/supplier part may remain
clonable only where explicitly allowed by existing identifier-clone behavior;
unique identifiers must be blank on the child.

## Acceptance Criteria

1. UPC, EAN, GTIN, ISBN, ASIN, internal_barcode are not copied to child.
2. Child creation does not create duplicate barcode/trade IDs.
3. Behavior is covered by unit test.

## Relationships

**Use Cases:** `FA_ProductAttributes/ProjectDcs/UC-PA-006-selective-clone-on-child-creation.md`
**Tests:** UAT-PA-006-006; `plugin-tests/CreateChildProductCloneOptionsTest.php`
