# Setup (Task 1)

These are the exact steps used to run the site from a clean machine.

1. Install Docker Desktop on macOS.
2. Open a terminal and go to the project folder:
   ```bash
   cd /Users/yofanalfiatur/Downloads/candidate-repo
   ```
3. Copy the environment example file:
   ```bash
   cp .env.example .env
   ```
4. Start the containers:
   ```bash
   docker compose up -d
   ```
5. Install WordPress and load demo content:
   ```bash
   docker compose --profile setup run --rm wp-setup
   ```
6. Open the site in the browser:
   - http://localhost:8080
   - Admin: http://localhost:8080/wp-admin
7. Log in with:
   - Username: `admin`
   - Password: `admin`
8. Activate the plugin:
   - Go to **Plugins** in the WordPress admin.
   - Activate **Agency Client Plugin**.
9. If case study links do not load or show a 404, go to **Settings → Permalinks** and click **Save Changes** to refresh permalink rules.
10. Confirm the homepage shows:

- partner feed
- newsletter sign-up form
- case study listing / demo content

If the homepage is a WordPress page, make sure its content includes these shortcodes:

```text
[acp_partner_feed]
[acp_newsletter]
[acp_case_studies]
```

If the plugin is not active after setup, activate it manually in the WordPress admin.

> Note: the project expects WordPress 6.2+ and PHP 8.0+.
