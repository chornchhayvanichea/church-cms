# SDD ledger — plan: audit report items 1-15 (session, no plan file)

Spec: the audit report in this conversation (items 1-17; 16-17 deferred by user).

Batch 1 (items 1, 5, 7, 10, 15): laravel bug fixes + pest tests
Batch 2 (items 2, 3): editor image URLs + temp media sync
Batch 3 (items 4, 11, 12, 13, 14): lean deletions + brief public authors + drop view_count
Batch 4 (items 6, 8, 9): deploy backup + rsync + VITE_API_BASE; final full suite

Baseline: `php artisan test` → 1 failed (Feature ExampleTest hits `/`, no route — scaffold), 1 passed.
Ruling: scaffold ExampleTest will be replaced by real tests; the failing scaffold is deleted, not "fixed".
Ruling: working branch `fix/audit-15` off main instead of a worktree — PHP-only test run, no npm needed; user asked to fix in place.

Task Batch 1: complete (items 1, 5, 7, 10, 15)
- RED watched: 9 failed for the right reasons (role column error, notes not purified, media deleted while sermon/series use it, past events + wildcards in search).
- Ruling (item 10): the DB::transaction wrap itself is not directly testable without heavy query mocking; covered by the behavior test `SeriesApiTest::test_sync_sermons_replaces_series_membership` and manual reasoning.
- Ruling: `AllowedFilter::exact('role')` replaced with a `whereHas('roles')` callback instead of deletion — the dashboard UI ships the role filter; silently ignoring it would be a worse bug.
- Ruling: media "in use" = media row belongs to Blog/Sermon/Event/Series (its own content file), plus legacy blog thumbnail/original_url checks.
- Note (out of scope, not fixed): Event fillable lacks `end_date`/`end_time`, so store/update silently drop them.
- Tests: `php artisan test` → 13 passed, 0 failed. Commit: batch 1.

Task Batch 2: complete (items 2, 3)
- RED watched: absolute-url test failed with '/storage/2/pic.png', store/update sync tests failed on copies/rewrite/temp count.
- Ruling: temp media are re-queried by model_type/model_id/collection instead of `$user->getMedia()` — the morph relation cache can be stale across requests in tests; the query is semantically identical and avoids the cache.
- Ruling: `User::class` import was missing in BlogController — unqualified class in a namespaced file resolved to `App\Http\Controllers\User`, silently matching nothing. Lesson recorded.
- Ruling: item 3 fixed by copying temp images to the blog, rewriting content URLs (absolute + legacy relative forms) to the copies, then emptying editor-temp. Self-healing: unreferenced copies are dropped on the next update.
- shortcut comment left in code: all temp images go to one blog per save; concurrent drafts on two blogs would lose images.
- Cleanups for item 2: removed MediaResource localhost:8000→3000 rewrite and nuxt.config devProxy /storage/.
- Tests: `php artisan test` → 16 passed, 0 failed. Commit: batch 2.

Task Batch 3: complete (items 4, 11, 12, 13, 14)
- RED watched: public blog/sermon exposed author email (assertArrayNotHasKey failed), view_count column still present.
- Item 14 (roles eager load) was done with batch 1 in UserController.
- Brief UserResource now returns id/name/avatar (fixed the dead branch that read nonexistent `$this->image`); key is `avatar` to match the frontend (`author?.avatar`).
- Deletions: signup(), empty update(), SignupRequest.php, SIGNUP endpoint, commented signupApi, FileHandling service (+ empty Services dir), media/test.vue, view_count (migration + fillable + resource + frontend type).
- Ruling: dashboard users list keeps full UserResource with email — admin-only route, email exposure is fine there.
- Tests: `php artisan test` → 19 passed, 0 failed; eslint clean on touched frontend files. Commit: batch 3.
