# Feature Layer Simplification Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Simplify feature architecture by removing service classes that only delegate to repositories without adding business logic, while preserving API behavior and test coverage.

**Architecture:** Controllers may depend directly on feature contracts when the removed service is only a pass-through. Services that transform data, calculate values, filter or sort results, construct domain responses, or perform business-specific validation remain in place. Repository bindings in feature service providers remain unchanged.

**Tech Stack:** PHP 8, Laravel, Pest, Mockery, Graphify.

**Spec:** Requirements approved in conversation: inspect every directory under `backend/app/Features`, refactor qualifying features, and update unit tests.

## Global Constraints

- Inspect all feature directories before deleting any service.
- Remove a service only when its successful path delegates directly to one repository method without business logic.
- Logging, performance measurement, and exception wrapping alone do not justify a service layer.
- Keep repository contracts and their service-provider bindings so controllers remain decoupled from Eloquent implementations.
- Preserve route paths, successful response schemas, validation behavior, HTTP status codes, and public error messages.
- Use `report($exception)` for unexpected failures and do not expose database exception messages to clients.
- Follow test-driven development: update the API test, observe the expected failure, implement the minimum change, and rerun tests.
- Preserve unrelated user changes in the dirty worktree.

---

## Inspection Result

| Feature | Service decision | Evidence |
| --- | --- | --- |
| `AvailableStockCode` | Remove | `getStockCodes()` only delegates to the repository; logging and exception wrapping can be handled by the controller. The removal is already present as an uncommitted worktree change and must be completed and verified. |
| `CumulativeNetValue` | Keep | Calculates a running cumulative value, casts values, and formats dates. |
| `DominanceRatio` | Keep | Maps ratios, calculates totals, checks tolerance, emits a domain warning, and constructs response metadata. |
| `ForeignBuyVsSell` | Keep | Maps repository rows into the public response and applies numeric casts. |
| `ForeignDomesticNetFlow` | Keep | Maps repository rows into the public response and applies numeric casts. |
| `ForeignFlowVsNetValue` | Keep | Calculates quadrants, applies minimum-value filtering, sorts results, normalizes stock codes, and shapes output. |
| `HeatmapNetValue` | Keep | Handles empty data, calculates normalization and color bounds, formats dates, and builds the heatmap response. |
| `TopAccumulationDistribution` | Keep | Assigns ranks and accumulation/distribution classifications and shapes the combined response. |
| `TrenNetValuePerEmiten` | Remove | `getNetValuePerEmiten()` only delegates to the repository; logging, performance measurement, and exception wrapping are infrastructure concerns. |

The refactor therefore changes only `AvailableStockCode` and `TrenNetValuePerEmiten`. The other seven services remain untouched.

### Task 1: Complete the Available Stock Code service removal

**Files:**

- Modify: `backend/tests/Unit/AvailableStockCode/AvailableStockCodeControllerApiTest.php`
- Modify: `backend/app/Features/AvailableStockCode/Http/Controller/AvailableStockCodeController.php`
- Delete: `backend/app/Features/AvailableStockCode/Services/AvailableStockCodeService.php`
- Delete: `backend/app/Features/AvailableStockCode/Exceptions/AvailableStockCodeException.php`
- Delete: `backend/tests/Unit/AvailableStockCode/AvailableStockCodeServiceTest.php`
- Preserve: `backend/app/Providers/AvailableStockCode/AvailableStockCodeServiceProvider.php`

**Interfaces:**

- Consumes: `AvailableStockCodeContract::getStockCodes(): array`
- Produces: `GET /api/v1/market/stock-codes` with `{ "items": [...] }` on success and HTTP 500 with `Failed to get available stock codes.` on unexpected failure.

- [ ] **Step 1: Strengthen the controller failure test**

Ensure the existing repository-failure test asserts both the status and safe public message:

```php
$this->getJson('/api/v1/market/stock-codes')
    ->assertInternalServerError()
    ->assertJson([
        'success' => false,
        'message' => 'Failed to get available stock codes.',
    ]);
```

- [ ] **Step 2: Run the controller test as characterization coverage**

Run:

```bash
cd backend
php artisan test tests/Unit/AvailableStockCode/AvailableStockCodeControllerApiTest.php
```

Expected on the pre-refactor implementation: PASS because the service already exposes this stable message. This records existing API behavior before changing dependency resolution.

- [ ] **Step 3: Remove the pass-through service and prove the controller dependency breaks**

Delete:

```text
backend/app/Features/AvailableStockCode/Services/AvailableStockCodeService.php
backend/tests/Unit/AvailableStockCode/AvailableStockCodeServiceTest.php
```

Run:

```bash
cd backend
php artisan test tests/Unit/AvailableStockCode/AvailableStockCodeControllerApiTest.php
```

Expected: FAIL with a container resolution error stating that `AvailableStockCodeService` does not exist. This is the RED state proving the controller still depends on the removed layer.

- [ ] **Step 4: Inject the contract and call the repository directly**

Use the contract import and constructor dependency:

```php
use App\Features\AvailableStockCode\Contracts\AvailableStockCodeContract;

public function __construct(
    private readonly AvailableStockCodeContract $repository,
) {}
```

Return data through the existing controller-level performance measurement:

```php
return PerformanceTracker::measure(
    'AvailableStockCodeController@__invoke',
    fn (): JsonResponse => response()->json([
        'items' => $this->repository->getStockCodes(),
    ]),
);
```

Use a single unexpected-error branch after removing the obsolete feature exception:

```php
} catch (\Throwable $exception) {
    report($exception);

    return $this->serverError('Failed to get available stock codes.');
}
```

- [ ] **Step 5: Remove the now-unused feature exception**

Delete the feature exception after removing its import and catch branch from the controller:

```text
backend/app/Features/AvailableStockCode/Exceptions/AvailableStockCodeException.php
```

Do not remove `AvailableStockCodeServiceProvider`; it binds `AvailableStockCodeContract` to `EloquentAvailableStockCode` for controller injection.

- [ ] **Step 6: Verify no obsolete references remain**

Run from the repository root:

```powershell
Get-ChildItem backend -Recurse -File |
    Select-String -Pattern 'Features\\AvailableStockCode\\Services\\AvailableStockCodeService|Features\\AvailableStockCode\\Exceptions\\AvailableStockCodeException'
```

Expected: no matches.

- [ ] **Step 7: Run the feature tests**

Run:

```bash
cd backend
php artisan test tests/Unit/AvailableStockCode
```

Expected: all Available Stock Code tests PASS.

- [ ] **Step 8: Commit the independently verified feature**

```bash
git add backend/app/Features/AvailableStockCode backend/tests/Unit/AvailableStockCode
git commit -m "refactor: remove available stock code service layer"
```

### Task 2: Remove the Tren Net Value Per Emiten pass-through service

**Files:**

- Modify: `backend/tests/Unit/TrenNetValuePerEmiten/NetValuePerEmitenControllerApiTest.php`
- Modify: `backend/app/Features/TrenNetValuePerEmiten/Http/Controller/NetValuePerEmitenController.php`
- Delete: `backend/app/Features/TrenNetValuePerEmiten/Services/NetValuePerEmitenService.php`
- Delete: `backend/app/Features/TrenNetValuePerEmiten/Exceptions/NetValuePerEmitenException.php`
- Delete: `backend/tests/Unit/TrenNetValuePerEmiten/NetValuePerEmitenServiceTest.php`
- Preserve: `backend/app/Providers/TrenNetValue/TrenNetValueServiceProvider.php`

**Interfaces:**

- Consumes: `NetValuePerEmitenContract::getNetValuePerEmiten(string $stockCode, string $startDate, string $endDate)`
- Produces: `GET /api/v1/tren-net-value/{stockCode}` with the existing `stock_code`, `period`, `points`, and `meta` response; failures remain HTTP 500 with `Failed to get net value per emiten`.

- [ ] **Step 1: Make the API test assert the complete failure contract**

Update the existing failure test so it verifies the response status, success flag, and stable message:

```php
$this->getJson('/api/v1/tren-net-value/BBCA?start_date=2024-01-01&end_date=2024-01-31')
    ->assertInternalServerError()
    ->assertJson([
        'success' => false,
        'message' => 'Failed to get net value per emiten',
    ]);
```

- [ ] **Step 2: Run the API test as characterization coverage**

Run:

```bash
cd backend
php artisan test tests/Unit/TrenNetValuePerEmiten/NetValuePerEmitenControllerApiTest.php
```

Expected: current tests PASS against the service. This records the existing public behavior.

- [ ] **Step 3: Remove the pass-through service and prove the controller dependency breaks**

Delete:

```text
backend/app/Features/TrenNetValuePerEmiten/Services/NetValuePerEmitenService.php
backend/tests/Unit/TrenNetValuePerEmiten/NetValuePerEmitenServiceTest.php
```

Run:

```bash
cd backend
php artisan test tests/Unit/TrenNetValuePerEmiten/NetValuePerEmitenControllerApiTest.php
```

Expected: FAIL with a container resolution error stating that `NetValuePerEmitenService` does not exist. This is the RED state proving the controller still depends on the removed layer.

- [ ] **Step 4: Replace the controller service dependency with the contract**

Replace the service and feature-exception imports with:

```php
use App\Features\TrenNetValuePerEmiten\Contracts\NetValuePerEmitenContract;
```

Change constructor injection to:

```php
public function __construct(
    private readonly NetValuePerEmitenContract $repository,
) {}
```

Inside the existing `PerformanceTracker::measure()` callback, call the contract directly:

```php
$data = $this->repository->getNetValuePerEmiten(
    $stockCode,
    $validated['start_date'],
    $validated['end_date'],
);
```

Keep validation and the successful JSON response unchanged.

- [ ] **Step 5: Move failure reporting to the controller boundary**

Remove the `catch (NetValuePerEmitenException $exception)` branch. Replace the generic error message in the remaining unexpected-error branch:

```php
} catch (\Throwable $exception) {
    report($exception);

    return $this->serverError('Failed to get net value per emiten');
}
```

This preserves a safe client message while Laravel records the original repository exception through the configured logging channel. Delete `backend/app/Features/TrenNetValuePerEmiten/Exceptions/NetValuePerEmitenException.php` after removing its controller import and catch branch.

- [ ] **Step 6: Confirm the provider binding is preserved**

Do not remove `TrenNetValueServiceProvider`; confirm it still contains the contract-to-repository binding:

```php
$this->app->bind(
    NetValuePerEmitenContract::class,
    EloquentNetValuePerEmiten::class,
);
```

- [ ] **Step 7: Verify no obsolete references remain**

Run:

```powershell
Get-ChildItem backend -Recurse -File |
    Select-String -Pattern 'NetValuePerEmitenService|NetValuePerEmitenException'
```

Expected: no matches.

- [ ] **Step 8: Run the feature tests**

Run:

```bash
cd backend
php artisan test tests/Unit/TrenNetValuePerEmiten
```

Expected: five controller/API tests PASS, covering success, empty results, repository failure, date validation, and rate limiting.

- [ ] **Step 9: Commit the independently verified feature**

```bash
git add backend/app/Features/TrenNetValuePerEmiten backend/tests/Unit/TrenNetValuePerEmiten
git commit -m "refactor: remove net value per emiten service layer"
```

### Task 3: Verify retained service boundaries and the complete backend

**Files:**

- Inspect only: remaining `backend/app/Features/*/Services/*.php`
- Update generated graph: `graphify-out/graph.json`, `graphify-out/graph.html`, and `graphify-out/GRAPH_REPORT.md`

**Interfaces:**

- Consumes: the inspection matrix in this plan and all backend tests.
- Produces: a verified backend in which only services containing additional logic remain.

- [ ] **Step 1: Confirm the retained services still contain qualifying logic**

Run from the repository root:

```powershell
Get-ChildItem backend/app/Features -Recurse -File -Filter '*Service.php' |
    Sort-Object FullName |
    Select-Object FullName
```

Expected remaining services:

```text
CumulativeNetValueService.php
DominanceRatioService.php
ForeignBuyVsSellService.php
ForeignDomesticNetFlowService.php
ForeignFlowVsNetValueService.php
HeatmapNetValueService.php
TopAccumulationDistributionService.php
```

Do not move their mapping, calculation, filtering, sorting, normalization, ranking, or domain-warning behavior into controllers or repositories as part of this refactor.

- [ ] **Step 2: Run the complete backend test suite**

Run:

```bash
cd backend
php artisan test
```

Expected: all backend tests PASS with zero failures and zero errors.

- [ ] **Step 3: Check formatting and whitespace**

Run from the repository root:

```bash
git diff --check
```

Expected: no output and exit code 0.

- [ ] **Step 4: Refresh the project knowledge graph**

Run from the repository root:

```bash
graphify update .
```

Expected: Graphify completes successfully and no removed service or exception appears in a focused query:

```bash
graphify query "remaining service layers under app Features"
```

- [ ] **Step 5: Review the final diff scope**

Run:

```bash
git status --short
git diff --stat
```

Expected: changes are limited to the two qualifying features, their tests, this plan, and generated Graphify files. No retained service implementation is modified.

- [ ] **Step 6: Commit verification metadata if Graphify files are tracked**

```bash
git add graphify-out refactoring-plan.md
git commit -m "docs: record feature layer simplification plan"
```

If generated Graphify files are intentionally ignored, stage only `refactoring-plan.md`.

## Completion Criteria

- `AvailableStockCodeController` and `NetValuePerEmitenController` inject repository contracts directly.
- Both pass-through service classes and their service-only tests are removed.
- Their unused feature-specific exception classes are removed.
- Repository contract bindings remain registered in their existing service providers.
- Public success payloads, validation behavior, routes, rate limiting, and failure status codes remain unchanged.
- Unexpected exceptions are reported internally and return stable, non-sensitive messages.
- The seven services with additional logic remain unchanged.
- The full backend test suite passes.
- `git diff --check` passes.
- The root Graphify knowledge graph is refreshed.
