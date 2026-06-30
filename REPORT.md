# Wind4Life Project Report - Part 2

This report documents the technical audit of the Wind4Life Laravel application, identifying hidden issues.

---

## Part 2 — Hidden Issues & Findings

During the audit, the following issues were identified across correctness, security, performance, and data integrity.

### 1. Inefficient Exact Tag Filtering (Performance & Stability)
*   **What**: In `App\Http\Filters\ReadingFilter::filterTagsExact`, the implementation fetches all candidate readings from the database using `->get()` and then filters them using a PHP collection.
*   **Why**: Major performance bottleneck. On a large dataset, loading thousands of records into memory leads to `OutOfMemory` errors and slow response times.
*   **Fix**: Perform the set equality check at the database level using `HAVING COUNT` or multiple `whereHas` clauses.

### 2. Broken Filter Chaining (Correctness)
*   **What**: `ReadingFilter::filterTagsExact` returns a fresh query builder (`Reading::query()`) instead of continuing from the passed `$query`.
*   **Why**: Any filters applied before `tags_exact` (like `tags_any`) are silently discarded if `tags_exact` is present.
*   **Fix**: Ensure the method returns `$query->whereIn(...)` to preserve the query chain.

### 3. Hardcoded `recorded_at` Timestamp (Data Integrity)
*   **What**: The `Reading` model has a `creating` observer that forces `recorded_at = now()`.
*   **Why**: It ignores any timestamp provided in the API request, making it impossible to import historical data.
*   **Fix**: Modify the observer to only set the timestamp if it is missing: `$reading->recorded_at ??= now();`.

### 4. N+1 Query Problem in Recent Readings (Performance)
*   **What**: `AnemometerController::recentReadings` executes a separate database query for each anemometer in a loop to fetch its 5 latest readings.
*   **Why**: Results in `1 + N` queries, leading to significant latency as the number of anemometers grows.
*   **Fix**: Use a subquery join or specialized relationship eager-loading to fetch all required data in a single query.

### 5. Potential OOM in Anemometer Detail (Performance & Stability)
*   **What**: `AnemometerController::show` eager-loads `readings.tags` without any limits.
*   **Why**: For stations with thousands of readings, this endpoint will attempt to load the entire history into memory, causing crashes.
*   **Fix**: Implement pagination for the readings relation or limit it to the most recent records.

### 6. N+1 Query Problem in Reading List (Performance)
*   **What**: `ReadingResource` triggers a query for tags if they aren't loaded, and `ReadingController::index` doesn't eager-load them.
*   **Why**: Every reading in a paginated list results in an extra database hit.
*   **Fix**: Eager-load tags in the controller using `Reading::with('tags')->...`.

### 7. Horizontal Privilege Escalation (Security)
*   **What**: `UserController::update` allows any authenticated user to modify the name of any other user via their username.
*   **Why**: Lack of ownership verification or authorization policies.
*   **Fix**: Implement a Laravel Policy to ensure users can only update their own profile.

### 8. Inadequate Authorization (Security & Architecture)
*   **What**: Sensitive actions like creating/deleting anemometers are open to all authenticated users.
*   **Why**: The `is_staff` and `is_superuser` flags are present in the database but never checked in the application logic.
*   **Fix**: Apply role-based access control (RBAC) middleware or policies to administrative endpoints.

### 9. Missing Rate Limiting (Security & Stability)
*   **What**: No throttling is applied to API endpoints.
*   **Why**: Vulnerable to brute-force attacks on authentication and DoS on expensive queries.
*   **Fix**: Apply the `throttle` middleware to the API route group.

### 10. Lack of Input Validation for Wind Speed (Data Integrity)
*   **What**: `StoreReadingRequest` allows negative values for wind speed.
*   **Why**: Physical impossibility that should be caught at the validation layer.
*   **Fix**: Add a `min:0` constraint to the `speed` validation rule.

### 11. Synchronous Tag Creation Loop (Performance)
*   **What**: `ReadingController::syncTags` performs individual `firstOrCreate` calls in a loop.
*   **Why**: Unnecessary database roundtrips that can be optimized.
*   **Fix**: Use bulk operations to find and create tags in larger batches.

### 12. Missing `anemometer` Filter on Readings (Developer Experience)
*   **What**: The `/api/readings` endpoint lacks a direct filter for the anemometer UUID.
*   **Why**: Forces awkward usage of nested routes for simple filtering tasks.
*   **Fix**: Add the `anemometer` filter to the `ReadingFilter` class.
