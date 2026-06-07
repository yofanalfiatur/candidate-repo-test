<!-- reviewed-by-orchestrator: TUMBLEWEED -->

# Task 5: Staging → Production Promotion Plan

## 1. Code promotion

Keep code promotion simple and repeatable.

- Work on feature branches and review changes with pull requests.
- Merge tested work into `staging` and deploy that branch for QA.
- After staging is approved, merge the same commit into `main`.
- Deploy production using the exact commit SHA or Git tag that passed staging tests.
- This ensures production runs the same code that was verified on staging.

## 2. Database handling (most important)

WordPress stores important site settings and content in the database, so handle DB changes carefully.

- Separate code changes from database changes when possible.
- If a code change needs database configuration, use migration scripts that can run safely on production.
- Do not copy the staging database into production. That can overwrite live content, form submissions, or orders.
- If staging needs production-like content, refresh staging from production with a sanitized export.
- Use a serialization-safe tool such as WP-CLI `search-replace` when changing URLs or domains.
- Be aware of serialized values in `wp_options`, `wp_postmeta`, and plugin data. Never use plain text replacement on these fields.
- Treat production as the source of truth for live transactional data.

## 3. Secrets and per-environment config

Keep secrets out of the repo and use different values per environment.

- Store keys and passwords in environment variables or a secret manager.
- Keep a `.env.example` file in the repo, but do not store real secrets there.
- Load environment-specific values in `wp-config.php` from the environment.
- Use a variable like `WP_ENV` to distinguish `local`, `staging`, and `production`.
- Make sure staging and production each use their own API keys, database credentials, and service endpoints.

## 4. Safety net

Before deploying to production:

- Verify the same code is running on staging.
- Run smoke tests for the main site flows: homepage, newsletter, case studies, and partner feed.
- Take or confirm a recent backup of the production database and files.
- Use a known-good commit or tag for the deployment.

If production breaks:

- Roll back the code to the last working commit or tag.
- If the issue is a bad database change, restore the latest production database backup.
- Keep a documented rollback procedure so the team can act quickly.
