# Notes

This file explains what changed and why.

## Task 2: Case Study feature

- What I changed:
  - Finished the `acp_case_study` custom post type so it appears in the admin.
  - Added editor support for title, body, excerpt, and featured image.
  - Registered a headline metric meta field (`acp_headline_metric`) and added a meta box for it.
  - Added save handling with nonce verification and sanitization.
  - Implemented `get_case_studies()` to fetch published case studies.
  - Added a shortcode: `[acp_case_studies]` to render a list of case studies with their metrics.
- This shortcode should be placed on the homepage page if the site uses a static front page.
- Why I chose a shortcode vs a block:
  - The plugin already uses shortcodes, so this is the smallest reliable fix.
  - A shortcode is simple to implement and works immediately without adding block editor assets.
  - This keeps the feature ready-to-use and easy to maintain in this exercise.

## Task 3: Performance

- What was wrong:
  - The partner feed called `wp_remote_get()` once for every partner domain on every page load.
  - It also ran a separate `WP_Query` for each partner to count case study mentions.
  - That means multiple slow external requests and repeated database work every time the page renders.
- How I confirmed it:
  - I reviewed `wp-content/plugins/agency-client-plugin/includes/class-acp-market-widget.php`.
  - The `render()` method clearly contained the slow work inside a loop.
  - The fix is obvious from the code path: caching reduces repeated work.
- What my fix changes:
  - Added transient caching for authority scores.
  - Added transient caching for mention counts.
  - The partner feed now reuses cached results for a short time instead of fetching and querying every page view.

## Task 4: Security

- What I found:
  - The newsletter form wrote `$_POST` data directly into the database using a raw SQL string.
  - It did not use a nonce or verify the request source.
  - It echoed the submitted name back to the page without escaping.
- Why it was dangerous:
  - Raw SQL can allow SQL injection if the input contains malicious characters.
  - Missing nonce means the form is vulnerable to CSRF attacks.
  - Unescaped output can allow XSS if the input contains HTML or script content.
- How I fixed it:
  - Added `wp_nonce_field()` to the form and `wp_verify_nonce()` to the handler.
  - Sanitized submitted values with `sanitize_text_field()` and `sanitize_email()`.
  - Checked that the email is valid with `is_email()`.
  - Inserted data with `$wpdb->insert()` and typed placeholders.
  - Escaped output with `esc_html()` before rendering the thank-you message.

## Task 6: Headless widget (bonus, optional)

- What I changed:
  - Implemented the REST endpoint in `includes/class-acp-rest.php`.
  - The endpoint is available at `/wp-json/acp/v1/case-studies`.
  - It returns published case studies with `id`, `title`, `permalink`, and `headline_metric`.
  - It supports pagination with `page` and `per_page` parameters.
- Trade-offs:
  - I built a simple read-only endpoint, which is enough for a headless slice.
  - I did not add a React/Vue widget yet, because the endpoint itself is the key bonus feature.

## Anything else

- Assumptions:
  - The exercise is meant to fix the existing plugin quickly, not to rewrite the whole architecture.
  - The partner feed should stay simple, so caching is a good performance fix.
- Things I'd do with more time:
  - Add a small front-end widget that consumes the REST endpoint.
  - Add automated tests for the shortcode, REST endpoint, and data saving.
  - Add a settings page or plugin option for the partner list and cache duration.
  - Add migration or activation logic to ensure the case study meta field is registered cleanly.
