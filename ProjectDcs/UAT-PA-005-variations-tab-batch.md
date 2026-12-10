# UAT-PA-005 — Variations tab batch generation

@BABOK Related: UC-PA-005, BR-PA-005, FR-PA-005-001, FR-PA-005-002

| | |
|---|---|
| ID | UAT-PA-005 |
| Status | Draft — not executed |
| Module | FA_ProductAttributes |
| Environment | FA 2.4.19 + FA_ProductAttributes, MySQL |

## Use Cases

- `FA_ProductAttributes/ProjectDcs/UC-PA-005-batch-generate-variations.md`

## Test Cases

### UAT-PA-005-001-two-buttons

**Given** the Variations tab,
**When** it renders,
**Then** exactly Generate Combinations and Create Child Product are offered.

### UAT-PA-005-002-generate-persists-pool

**Given** assigned category values,
**When** Generate Combinations runs,
**Then** the cartesian product is persisted to `product_variation_combos` with no children created.

### UAT-PA-005-003-create-child-per-combo

**Given** a persisted pool,
**When** Create Child Product runs,
**Then** one child is created per not-yet-instantiated combo with deterministic stock ids.

### UAT-PA-005-004-reconcile-existing

**Given** some children already exist,
**When** Create Child Product runs,
**Then** only missing combos are created and no duplicates appear.

### UAT-PA-005-005-constructor-injection

**Given** the tab is built,
**When** it handles post actions,
**Then** DAO and DB adapter come from the constructor, not created ad hoc.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/UC-PA-005-batch-generate-variations.md`
**Requirements covered:** BR-PA-005, FR-PA-005-001, FR-PA-005-002
**Tests:** _none_
