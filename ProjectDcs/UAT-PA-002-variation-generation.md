# UAT-PA-002 — Variation generation

@BABOK Related: UC-PA-002, BR-PA-002, FR-PA-002-001, FR-PA-002-002

| | |
|---|---|
| ID | UAT-PA-002 |
| Status | Draft — not executed |
| Module | FA_ProductAttributes |
| Environment | FA 2.4.19 + FA_ProductAttributes, MySQL |

## Use Cases

- `FA_ProductAttributes/ProjectDcs/UC-PA-002-generate-product-variations.md`

## Test Cases

### UAT-PA-002-001-record-assignments

**Given** a parent with colour and size values,
**When** variations are generated,
**Then** each child has one assignment row per attribute value linked to the parent.

### UAT-PA-002-002-clone-shipping

**Given** a parent with shipping attributes,
**When** a child is generated,
**Then** the shipping attributes are cloned to the child.

### UAT-PA-002-003-no-shipping-noop

**Given** no shipping DAO or no parent shipping,
**When** a child is generated,
**Then** cloning is a silent no-op.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/UC-PA-002-generate-product-variations.md`
**Requirements covered:** BR-PA-002, FR-PA-002-001, FR-PA-002-002
**Tests:** _none_
