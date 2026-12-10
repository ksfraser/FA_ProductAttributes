# UC-PA-002 — Generate product variations

@BABOK Related: UC-PA-002, BR-PA-002, FR-PA-002-001, FR-PA-002-002

Status: Draft — design only
Module: FA_ProductAttributes

## Summary
Generating variations from a parent records each variation's attribute
combination and clones parent shipping attributes.

## Actors
- Product editor

## Preconditions
- Parent has assigned attribute values and (optionally) shipping attributes.

## Main flow
1. Create each variation with `parent_stock_id`.
2. Insert one `product_attribute_assignments` row per selected attribute value
   in the combination.
3. Clone the parent's shipping attributes to each new child when available.

## Alternate flows
- **3a. No ShippingAttributesDao or no parent shipping:** cloning is a silent
  no-op.

## Postconditions
- Variations are discoverable by the Variations tab and filter via assignments.

## Acceptance
- Assignment rows and shipping clone per UAT-PA-002.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/BR-PA-002-product-variation-generation.md`
**Children:** _none_
**Requirements covered:** BR-PA-002, FR-PA-002-001, FR-PA-002-002
**Tests:** UAT-PA-002
