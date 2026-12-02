# Finance Master Status and BOS Codes Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add reversible activation status to income and expense master data, generate `BOS-####` codes for BOS expenses, and filter BOS components by the selected BOS source.

**Architecture:** Add `is_active` columns and model scopes, expose school-scoped status endpoints, and restrict operational selectors to active records. Keep master listings complete so inactive records remain visible, while deriving BOS components from active `budget_categories` grouped by `source_funding`.

**Tech Stack:** Laravel, Eloquent, Blade, Alpine.js, Pest, SQLite/MySQL migrations

**Spec:** `docs/superpowers/specs/2026-12-01-finance-master-status-and-bos-codes-design.md`

## Global Constraints

- BOS sources are exactly `BOS Reguler`, `BOS Afirmasi`, and `BOS Kinerja`.
- New BOS expense types use `BOS-####`; non-BOS expense types use `JPK-####`.
- Existing records remain active after migration and existing codes are not rewritten.
- Master records are never deleted through the application; they can be deactivated and reactivated.
- Inactive records remain readable through historical relations but cannot be selected for new operations.

## Review Focus

- Forged BOS component/source pairs must fail server validation.
- Status changes must be scoped to the active school.
- Separate BOS and JPK sequences must advance despite gaps or mixed existing codes.
- Inactive records referenced by history must still render without errors.
- Deactivating the last active type must yield a usable empty state instead of silently accepting an invalid type.

---

### Task 1: Persist and expose master activation status

**Files:**
- Create: `database/migrations/2026_12_01_000001_add_is_active_to_finance_master_types.php`
- Modify: `app/Models/IncomeType.php`
- Modify: `app/Models/ExpenseType.php`
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/FinanceFoundationController.php`
- Test: `tests/Feature/FinanceRouteIntegrationTest.php`

**Interfaces:**
- Produces: `IncomeType::scopeActive(Builder $query): Builder`
- Produces: `ExpenseType::scopeActive(Builder $query): Builder`
- Produces: `setIncomeTypeStatus(Request, IncomeType, SchoolContext): RedirectResponse`
- Produces: `setExpenseTypeStatus(Request, ExpenseType, SchoolContext): RedirectResponse`

- [ ] Write failing feature tests for default-active migration behavior, deactivate/reactivate, school scoping, and absence of delete routes.
- [ ] Run the focused tests and confirm failures are caused by missing status support.
- [ ] Add `is_active` with default `true`, model casts/scopes, PATCH status routes, and school-scoped controller actions.
- [ ] Remove permanent-delete routes and controller methods for both master types.
- [ ] Run focused tests and confirm they pass.

### Task 2: Generate source-aware codes and validate BOS components

**Files:**
- Modify: `app/Http/Controllers/FinanceFoundationController.php`
- Modify: `resources/views/pages/keuangan/expense-types.blade.php`
- Test: `tests/Feature/FinanceRouteIntegrationTest.php`

**Interfaces:**
- Consumes: active `BudgetCategory` records grouped by exact `source_funding`.
- Produces: `nextExpenseTypeCode(int $schoolId, string $sourceFunding): string` or equivalent private controller helper.
- Produces: Blade `bosComponentsBySource` mapping.

- [ ] Write failing tests asserting exact source options, independent `BOS-####`/`JPK-####` sequences, and rejection of mismatched or inactive components.
- [ ] Run the focused tests and confirm the intended failures.
- [ ] Generate codes server-side from the selected source and ignore client-supplied generated codes.
- [ ] Restrict sources and validate BOS components against an active same-school, same-source `budget_categories` row.
- [ ] Update Alpine state so changing the BOS source clears the component and shows only matching components.
- [ ] Run focused tests and confirm they pass.

### Task 3: Replace delete controls with activation controls

**Files:**
- Modify: `resources/views/pages/keuangan/income-types.blade.php`
- Modify: `resources/views/pages/keuangan/expense-types.blade.php`
- Modify: `resources/views/components/common/data-table.blade.php`
- Test: `tests/Feature/FinanceRouteIntegrationTest.php`

**Interfaces:**
- Consumes: PATCH status endpoints from Task 1.
- Produces: row fields `status_label`, `status_url`, and `is_active` for both master tables.

- [ ] Write failing rendered-view tests for status badges, Nonaktifkan/Aktifkan actions, and no delete controls.
- [ ] Run tests and confirm the controls are missing.
- [ ] Add a reusable status action event/control to the data table and confirmation dialogs/forms in both pages.
- [ ] Keep edit available for active and inactive rows and show all rows in master tables.
- [ ] Run focused tests and confirm they pass.

### Task 4: Exclude inactive masters from new operational records

**Files:**
- Modify: `app/Services/GrantIncomeService.php`
- Modify: `app/Services/BosIncomeService.php`
- Modify: `app/Services/ExpensePostingService.php`
- Modify: `app/Services/FinanceService.php`
- Modify: `app/Http/Controllers/BosController.php`
- Modify: `app/Http/Controllers/FinanceFoundationController.php`
- Modify: `app/Http/Controllers/SppTransactionController.php`
- Test: `tests/Feature/BosIncomeFlowTest.php`
- Test: `tests/Feature/GrantIncomeFlowTest.php`
- Test: `tests/Feature/OtherIncomeFlowTest.php`
- Test: `tests/Feature/CommitteeExpenseFlowTest.php`
- Test: `tests/Feature/FinanceRouteIntegrationTest.php`

**Interfaces:**
- Consumes: `active()` scopes from Task 1.
- Produces: operational queries and validation rules that accept active master records only.

- [ ] Write failing tests for inactive income/expense types disappearing from selectors and being rejected by forged submissions.
- [ ] Run focused tests and confirm the failures.
- [ ] Apply `active()` to selector queries and matching server validation while leaving historical eager loading unchanged.
- [ ] Run all focused finance tests.

### Task 5: Final verification

**Files:**
- Modify only files required by failures attributable to this change.

- [ ] Run `php artisan test --compact` and require zero failures.
- [ ] Run `npm run build` and require a successful build without chunk-size warnings.
- [ ] Run `git diff --check` and inspect the complete diff for unintended changes.
- [ ] Verify the rendered Jenis Pemasukan and Jenis Pengeluaran flows: filter components, deactivate, reactivate, and confirm no delete action exists.

### Task 6: Repair committee report expense filtering

**Files:**
- Modify: `app/Http/Controllers/FinanceFoundationController.php`
- Test: `tests/Feature/FinanceRouteIntegrationTest.php`

- [ ] Write a failing MySQL-compatible query regression test proving reports do not reference `expenses.category`.
- [ ] Replace the missing-column predicate with source-funding and expense-type relationship predicates.
- [ ] Run the focused report tests.

### Task 7: Simplify billing table and unify create/edit fields

**Files:**
- Modify: `app/Http/Controllers/FinanceFoundationController.php`
- Modify: `resources/views/pages/keuangan/billing.blade.php`
- Create or Modify: `resources/views/pages/keuangan/partials/billing-fields.blade.php`
- Test: `tests/Feature/CommitteeBillingTest.php`
- Test: `tests/Feature/FinanceRouteIntegrationTest.php`

- [ ] Write failing tests for aggregate `Lunas`/`Menunggak`/`Belum Bayar` status, shared datatable rendering, removed filter/sort controls, and edit parity.
- [ ] Compute aggregate payment status independently of configuration status.
- [ ] Replace the manual billing table with the shared datatable and remove the filter/sort controls.
- [ ] Extract or mirror one field contract for create and edit, including target, schedule, installment, fee, and deadline fields.
- [ ] Run billing tests and browser-check create/edit interactions.

### Task 8: Expose budget context while recording expenses

**Files:**
- Modify: `app/Http/Controllers/BosController.php`
- Modify: `app/Services/ExpensePostingService.php`
- Modify: `resources/views/pages/keuangan/bos/belanja.blade.php`
- Test: `tests/Feature/CommitteeExpenseFlowTest.php`

- [ ] Write failing tests for budget figures, missing-budget guidance, and over-budget revision guidance.
- [ ] Return approved plan amount, posted realization, remaining amount, and revision URL with each selectable budget.
- [ ] Render the selected plan figures and projected balance in the expense form.
- [ ] Reject over-budget submissions with a revision-specific validation message and link to revision workflow.
- [ ] Run focused expense tests and browser-check the budget states.
