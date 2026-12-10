# UC-PA-005 — Batch-generate variations from the tab

@BABOK Related: UC-PA-005, BR-PA-005, FR-PA-005-001, FR-PA-005-002

Status: Draft — design only
Module: FA_ProductAttributes

## Summary
The Variations tab exposes two actions: persist the combination pool, and create
one child product per not-yet-instantiated combination.

## Actors
- Product editor

## Preconditions
- Parent has assigned category/value combinations.

## Main flow
1. "Generate Combinations" computes the cartesian product and persists it to
   `product_variation_combos`; it creates no stock items.
2. "Create Child Product" reads the pool and creates one `stock_master` child
   per not-yet-instantiated combo.
3. It reconciles existing children against the pool, using deterministic stock
   ids from the combos' slug chains.
4. Apply the full PA-attribute clone to each raised child.

## Alternate flows
- **2a. Pool empty:** create-child creates nothing and reports it.

## Postconditions
- The pool and the set of children agree; no duplicate children.

## Acceptance
- Two-button behaviour, pool persistence and deterministic child creation per
  UAT-PA-005.

## Relationships

**Parent:** `FA_ProductAttributes/ProjectDcs/BR-PA-005-variations-tab-batch-generation.md`
**Children:** _none_
**Requirements covered:** BR-PA-005, FR-PA-005-001, FR-PA-005-002
**Tests:** UAT-PA-005
