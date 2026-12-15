# JL WP Plugins Pack

Custom WordPress content utilities for Jason Lamb sites.

Tested up to: 7.1
Stable tag: 1.5.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

- Website: https://jasonlamb.me
- GitHub repository: https://github.com/jasrasr/jl-wp-plugins-pack
- Git Updater: https://github.com/afragen/git-updater
- Git Updater website: https://git-updater.com/
- JL WP Updater: https://github.com/jasrasr/jl-wp-updater

## Plugin artwork

The repository's `assets/` folder contains `icon-128x128.png` and `icon-256x256.png` for normal and high-density plugin icons. The icon draws on the site's blue J and red L logo. [Git Updater reads plugin artwork](https://git-updater.com/knowledge-base/usage/) from this folder at the root of the Git repository for update notices and the View details window. The files need to be on GitHub before Git Updater can display them; a local copy alone does not update GitHub's artwork.

## Features

### Content Audit

- Open **Tools → JL Content Audit** as an administrator.
- Select the automation tag or any category and tag; enter comma-separated words or phrases (defaults to I, me, my, mine, myself).
- Scan published post body text for case-insensitive whole-word matches; code blocks and shortcode markup are excluded. Quoted prose can still match.
- Review highlighted passages, counts, publication dates and edit links, or export a CSV. No posts are modified.
- Test category and tag intersection, whole-word matching, CSV export and administrator-only access on a staging site before release. Large archives may require additional scan pagination.

### Bulk missing excerpts

- Adds `JL WP Plugins Pack -> Bulk Excerpts`.
- Finds published posts/pages with empty excerpts.
- Generates a reviewable batch of suggestions from existing content without saving them.
- Lets administrators edit, regenerate, and approve one, selected, or all excerpts in the batch.
- Checks that source content and excerpt eligibility have not changed before approval.
- Includes excerpt length and batch size controls. Change regeneration length to get a different suggestion. Generating a new preview discards unapproved edits in the current preview.

### Automatic excerpts

- Generates a 35-word excerpt when a normal post is saved with an empty excerpt.
- Does not overwrite manual excerpts.

### Hashtag linking

- Links hashtags such as `#PowerShell` to matching WordPress tag archives.
- Appends hashtag words as WordPress tags when a post is saved.
- Preserves manually assigned tags.
- Avoids existing links, code blocks, preformatted blocks, scripts, styles, and comments.

### Customizable polls

- Adds the [jl_poll] shortcode for polls with a custom question and 2–8 choices.
- Give each poll a unique ID to keep its results separate.
- Shows vote totals and percentages after a visitor votes.
- Adds JL WP Plugins Pack -> JL Polls to view and edit each named choice total, including zero-vote choices, or reset one poll without affecting the others. For older polls with missing names, enter the option names in shortcode order (for example, `Boy|Girl`) and save. Manually entered names stay in place when the poll page is viewed.
- Stores aggregate totals in WordPress options. A one-year first-party cookie per poll discourages repeat voting in the same browser; no voter names, email addresses, IP addresses, or user-agent strings are stored.
- Keeps [jl_baby_gender_poll] as a Boy/Girl shortcut.

Example:

```text
[jl_poll id="lunch" question="What should we eat?" options="Pizza|Tacos|Burgers"]
[jl_baby_gender_poll question="Will Baby Lamb be a boy or a girl?"]
```

### JL Webstats

- Available in JL WP Plugins Pack 1.5.3 or later.
- In WordPress, sign in as an administrator and open **JL WP Plugins Pack → JL Webstats**.
- Add the site's origin (for example, `https://example.com`) to the central Webstats collector's allowlist. Then select **Track public page views and clicks** and save.
- Tracking is off by default on each site. When enabled, the plugin loads the central tracker on public-facing pages for visitors without administrator privileges. Clear the checkbox and save to disable tracking.

### Optional site utilities

Version 1.5.5 adds **JL WP Plugins Pack → JL Site Utilities**. Each replacement starts disabled and pauses while its original plugin is active. The import buttons copy settings from the live WordPress database; downloaded plugin files do not contain a site's saved settings, short links, selected 404 page, or per-post hiding rules.

| Replacement | What it provides | Imported data |
| --- | --- | --- |
| WP Konami Code | Keyboard and touch Konami sequence leading to a chosen page or URL; optional search exclusion and noindex on the target page | Page, URL, and visibility settings from `wp_konami_code_options` |
| YOURLS Link Creator | Manual or on-publish short links, optional WordPress shortlink override, and scheduled click-count refresh | YOURLS URL, API signature, post types, and creation settings from `yourls_options`; existing `_yourls_url` and `_yourls_clicks` post metadata are reused |
| Smart Custom 404 Error Page | Render a selected published page with HTTP 404 status, with optional direct-page 404, search/sitemap hiding, and disabled URL guessing | Page and supported settings from `404page_settings` |
| Search Exclude | Post, post type, taxonomy, and author exclusions from native WordPress site search | Search Exclude 2.x groups from `qlse_settings` and older post IDs from `sep_exclude` |
| Hide Posts | Per-post controls for home and archive listings, search, RSS, WooCommerce listings, REST collections, recent-post widgets, navigation, direct pages, WordPress/Yoast sitemaps, and Yoast breadcrumbs/link suggestions | Rules from the `whp_posts_visibility` table or older `_whp_` post metadata |

To migrate: back up the WordPress database and files; install this pack update; import each original's settings **while the original and its database data still exist**; review affected posts and settings; enable one replacement; deactivate that original; test its public and admin behavior; then delete the original only after the result is verified. Imported settings do not automatically enable a replacement or delete original data. For Search Exclude and Hide Posts, deactivate both originals before the combined Post Visibility feature takes effect.

The YOURLS replacement requires an HTTPS YOURLS endpoint before sending an API signature. It reuses existing short URLs, preserves the original template tags for themes, and refreshes up to five saved click counts per hourly WP-Cron run. It does not include the old plugin's bulk import, delete-link, or API status screen. The custom 404 replacement does not reproduce the original plugin's HTTP 410 modes or multilingual integrations; its import message calls out saved 410 settings. Imported Search Exclude 2.x group rules currently have no group editing screen in the pack; edit them in the original plugin and re-import before removing it. Post type wide exclusions currently collect matching post IDs for each search, so test performance on sites with many posts. Native WordPress search exclusions do not automatically control a separate Jetpack Search index. Verify any such search experience separately. Post visibility controls filter presentation and discovery; use WordPress private or password-protected content for access control.

### GitHub PowerShell drafts

- Adds `JL WP Plugins Pack -> JL GitHub Drafts`.
- Monitors `jasrasr/powershell`, branch `main`, for new `.ps1` files.
- Runs weekly by default, with a daily option.
- Includes a manual **Save and Run Check Now** button.
- Uses a safe first-run baseline, so existing scripts do not create a flood of drafts.
- Creates drafts only for newly added scripts.
- Refreshes an already-linked draft or pending post when its source script changes.
- Does not create a new draft merely because an old baseline script was modified.
- Does not overwrite published posts.
- Does not copy or execute PowerShell code.
- Links to the original GitHub file so the latest source stays authoritative.

The header parser supports:

```powershell
# Filename: <ScriptName>.ps1
# Revision : 1.0.0
# Description : <Short description of what this script does>
# Author : Jason Lamb (with help from Codex)
# Created Date : <YYYY-MM-DD>
# Modified Date : <YYYY-MM-DD>
# Changelog :
# 1.0.0 initial release
```

## Configure GitHub PowerShell drafts

1. In WordPress admin, open:

   ```text
   JL WP Plugins Pack -> JL GitHub Drafts
   ```

2. Choose weekly or daily scans and save the settings.
3. Click **Save and Run Check Now**.
4. The first scan records all current `.ps1` files as the baseline and creates no drafts.
5. Add a new `.ps1` file to `jasrasr/powershell`.
6. Run another manual check or wait for WP-Cron.
7. Review the generated post under `Posts -> All Posts`.

## WP-Cron behavior

WP-Cron is request-driven. A weekly or daily event runs when WordPress receives traffic after the scheduled time; it is not an exact background clock.

For exact timing, configure a hosting cron job to request `wp-cron.php`.

## GitHub API behavior

The monitored repository is public, so no GitHub token is required.

Each scan performs:

- One repository-tree API request.
- One file-content API request for each new script or linked draft that needs refreshing.
- At most 20 changed/new files per scan to protect shared hosting and stay within unauthenticated GitHub API limits.

4. **Scheduled AI-assisted blog posts**
   - Adds a scheduled AI blog post generator under `JL WP Plugins Pack -> JL AI Posts`.
   - Uses WP-Cron to generate one post per run.
   - Supports hourly, twice-daily, daily, and weekly schedules.
   - Lets you choose the WordPress author account used for generated posts.
   - Saves posts as draft, pending review, or publish depending on the configured policy and the selected author's WordPress capabilities.
   - Stores the last run status and a link to the most recent generated post.
   - Supports a disclosure footer for AI-assisted content.

5. **Ask My Writing**
   - Creates an `Ask My Writing` page at `/ask/` the first time a site administrator opens WordPress after installing this version. If a page with that slug already exists, the plugin leaves its content unchanged.
   - Adds `JL WP Plugins Pack -> JL Ask My Writing` for index status, answer model settings, and a resumable manual index build.
   - Indexes published posts and pages as coherent passages. Each JSONL line includes the passage text, embedding, title, URL, date, and post ID.
   - Uses OpenAI `text-embedding-3-small` for semantic retrieval and the selected chat model for answers grounded in retrieved source passages.
   - Reuses the API key from `JL WP Plugins Pack -> JL AI Posts` or the `JL_WP_PLUGINS_PACK_OPENAI_API_KEY` constant. API usage is billed separately by OpenAI.
   - Stores generated files under `public_html/ask-data/`, outside this plugin repository. On multisite, each site uses its own `site-{blog-id}/` subdirectory. This avoids a physical `/ask/` directory conflicting with WordPress routing. The plugin writes `.htaccess` access rules and an `index.php` guard in the data directory.
   - Limits public searches to eight requests per minute per IP address. Signed-in administrators bypass this limit.
   - Excludes password-protected posts, rechecks that indexed sources are still public before returning them, and serializes concurrent index builds and per-IP rate-limit updates.

To initialize it, configure the OpenAI API key if it is not already set, open `JL WP Plugins Pack -> JL Ask My Writing`, and click **Build / Resume Search Index**. The index is rebuilt in small requests and replaced only after a full build completes. Click the button again after publishing or editing writing to refresh the index.

The `.htaccess` protection is used for the data directory. If the web server ignores `.htaccess`, configure the equivalent deny rule in the server configuration before making the feature public.

## Repository layout

```text
jl-wp-plugins-pack/
├── jl-wp-plugins-pack.php
├── README.md
├── CHANGELOG.md
└── includes/
    ├── class-jl-wp-plugins-pack-baby-poll.php
    ├── class-jl-wp-plugins-pack.php
    ├── class-jl-github-powershell-drafts.php
    ├── class-jl-wp-plugins-pack-ai-posts.php
    └── class-jl-wp-plugins-pack-ask-writing.php
```

## Install on a new WordPress site

### Choose an update provider

Git Updater and JL WP Updater can both offer updates for this plugin. Configure only one of them to manage each installed plugin or theme. JL WP Updater uses stable GitHub releases with an installable ZIP asset; Git Updater follows the GitHub repository headers described below.

If both update plugins are installed, review **Tools → JL WP Updater** and Git Updater's managed items before applying updates. JL WP Updater initially selects JL WP Plugins Pack and JL WP Theme Dark when they are installed. Deselect an item in one updater if the other will manage it. The active configuration on any particular WordPress site must be checked in its admin screens.

To use JL WP Updater for this pack, install the pack from its release ZIP, install and activate JL WP Updater, and select **JL WP Plugins Pack** in **Tools → JL WP Updater**. See the [JL WP Updater instructions](https://github.com/jasrasr/jl-wp-updater#readme) for its release asset requirements.

### Git Updater

1. Install and activate Git Updater:
   - https://github.com/afragen/git-updater
2. Install this repository through Git Updater:
   - https://github.com/jasrasr/jl-wp-plugins-pack
3. Activate **JL WP Plugins Pack**.
4. Open `JL WP Plugins Pack -> Bulk Excerpts` for excerpt and hashtag tools.
5. Open `JL WP Plugins Pack -> JL GitHub Drafts` for GitHub script monitoring.

### Manual ZIP upload

1. Download or build the install ZIP from `dist/` (for example, `jl-wp-plugins-pack-1.5.7.zip`). The install ZIP omits development dotfiles and `tests/`.
2. Open `Plugins -> Add New -> Upload Plugin`.
3. Upload and activate the plugin.
4. Open `JL WP Plugins Pack -> JL AI Posts` for scheduled AI post setup.

### Plugin Check on LocalWP

Run Plugin Check against the installed ZIP build. A raw repository copy contains `.gitattributes`, `.gitignore`, and PHP regression tests that are development files and can produce findings unrelated to the installed plugin. Version 1.5.6 fixed the four AI Posts output escaping findings reported against installed 1.5.3. The confirmed 1.5.6 LocalWP scan reported 15 errors and 42 warnings; version 1.5.7 addresses its Site Utilities and YOURLS output errors and the new form input and table identifier warnings. Verify the new counts with a fresh scan after installing 1.5.7.

The pack's `Update URI` points to GitHub because the current distribution uses Git Updater or JL WP Updater. Plugin Check's `plugin_updater_detected` finding is a WordPress.org directory rule. Do not suppress it to claim WordPress.org readiness; a directory release would need a separate update arrangement and another full review. Keep one update provider assigned to this pack.

The confirmed 1.5.6 LocalWP scan also identified direct file operation findings in Ask My Writing, a WordPress VIP `suppress_filters` rule, WordPress.org readme and naming requirements, query performance advisories, and direct AI provider advisories. Ask My Writing's direct file operations support locked, resumable index writes and atomic replacement. Verify access control for the generated `ask-data` directory on LocalWP. The current GitHub update arrangement and plugin name would need a separate review before WordPress.org submission. Version 1.5.7 requires WordPress 6.2 or newer so the Hide Posts import can prepare its table name with `%i`.

## Scheduled AI posts setup

Use this if you want the plugin to draft or publish posts automatically.

1. Create a separate WordPress user for the AI workflow.

   Recommended first setup:

   ```text
   Username: ai-author
   Role: Contributor
   ```

   A Contributor-style user can submit pending posts but cannot publish. That is the safest first version.

2. Open:

   ```text
   WordPress Admin -> JL WP Plugins Pack -> JL AI Posts
   ```

3. Add your OpenAI API key in the plugin settings page.

   This is the normal setup for most WordPress users. The key is stored in the WordPress database as part of the plugin option, not inside the plugin files. A Git Updater plugin update replaces plugin files but does not overwrite this saved WordPress option.

   Leave the API key field blank on future saves to keep the existing stored key.

   Advanced optional method: a site administrator can define the key in `wp-config.php` outside the plugin repo:

   ```php
   define('JL_WP_PLUGINS_PACK_OPENAI_API_KEY', 'replace-with-your-api-key');
   ```

   If that constant is defined, it overrides the key stored in plugin settings. This is useful for managed or locked-down sites, but it should not be required for normal users.

4. Configure **Scheduled AI Blog Posts**:
   - Enable schedule.
   - Choose Weekly unless you have a good reason to post more often.
   - Select the AI author.
   - Choose the status policy.
   - Add topic instructions.
   - Save settings.

5. Use **Generate One AI Post Now** for the first test.

6. Review the generated post before enabling auto-publishing.

### Status policy behavior

| Policy | Result |
|---|---|
| Always save as Draft | Creates a draft regardless of author role. |
| Always save as Pending Review | Creates a pending review post. |
| Role-based | Publishes only if the selected author has `publish_posts`; otherwise saves pending review. |
| Publish if allowed | Publishes only if the selected author has `publish_posts`; otherwise saves pending review. |

For an AI user with the Contributor role, use **Pending Review** or **Role-based**. For an Author role, **Role-based** can publish automatically.

### WP-Cron note

The schedule uses WP-Cron. WP-Cron runs when the site receives visits and the scheduled time has passed. If you need reliable exact timing on Hostinger, configure a host cron job to call `wp-cron.php`.

## New website install - manual upload

### SSH/Git

```bash
cd public_html/wp-content/plugins
git clone https://github.com/jasrasr/jl-wp-plugins-pack.git jl-wp-plugins-pack
```

To update:

```bash
cd public_html/wp-content/plugins/jl-wp-plugins-pack
git pull
```

## Git Updater headers

The main plugin file includes:

```php
GitHub Plugin URI: https://github.com/jasrasr/jl-wp-plugins-pack
Primary Branch: main
```

## Release workflow

Check the repository's [Actions tab](https://github.com/jasrasr/jl-wp-plugins-pack/actions) for build status and [Releases](https://github.com/jasrasr/jl-wp-plugins-pack/releases) for the installable ZIP before checking for updates in WordPress.

Update the plugin header and version constant to the same new stable version, update the changelog and documentation, test, and merge into main. GitHub Actions automatically validates the version, builds the install ZIP, and creates the matching tag and release. Existing releases are skipped; existing tags are never moved. Manual version tag pushes remain supported, as does running the workflow from main via Actions. Review the workflow outcome and test the ZIP on a staging WordPress site before production. No additional token is required.

## Safety notes

- Back up WordPress before installing major updates.
- Test the first scan manually.
- Generated posts remain drafts.
- PowerShell code is never executed by WordPress.
- Published posts are not automatically overwritten.
- Do not commit API keys, passwords, tokens, or local config files.
- Keep this plugin in a public repo only if you are comfortable with the source being public.
- Normal users can store the API key in the plugin settings page; future plugin updates should not overwrite that saved option.
- Site administrators can optionally use the `JL_WP_PLUGINS_PACK_OPENAI_API_KEY` constant in `wp-config.php` for managed environments.
- Use a separate WordPress user for AI-generated posts.
- Start with drafts or pending review before auto-publishing.
- Test on a staging or low-risk site before production.
- Back up the database before running bulk excerpt updates.

## Suggested `.gitignore`

```gitignore
.env
.env.*
*.log
.DS_Store
Thumbs.db
node_modules/
vendor/
.codex/
```

Do not ignore `.agents/` if you use it for shared Codex/agent project instructions.

## Jason Lamb Links

- Website: https://jasonlamb.me
- GitHub Repository: https://github.com/jasrasr/jl-wp-plugins-pack
- Git Updater: https://github.com/afragen/git-updater

## New WordPress Site Implementation

1. Create or confirm the GitHub repository:
   - https://github.com/jasrasr/jl-wp-plugins-pack

2. Install Git Updater on WordPress:
   - Project: https://github.com/afragen/git-updater
   - Site: https://git-updater.com/

3. Install this Plugin:
   - WordPress Admin -> Plugins -> Add New, or use Git Updater
   - Or use SSH/Git in the appropriate WordPress folder.

4. Confirm expected install path:
   - Plugin: /wp-content/plugins/jl-wp-plugins-pack/

5. Activate:
   - Plugin: WordPress Admin -> Plugins -> JL WP Plugins Pack -> Activate

6. Future updates:
   - Edit files locally.
   - Bump the plugin version constants/header.
   - Commit and push to GitHub.
   - Update from WordPress Admin using Git Updater.

## JL Migration Audit

**Tools → JL Migration Audit** inventories stored links and media in published posts
without editing content, WordPress settings, or URLs. Enter the old site's hostname
on both copies. Set staging's WordPress home URL to a distinct staging host that
already routes to the VPS (otherwise HTTP checks are not a migration comparison). On staging, an absolute URL to that hostname is flagged even when
the original site still serves it; a local check uses the staging origin, not the
absolute URL's origin. Use the same report on shared hosting as a baseline.

For a full comparison from a host that has WP-CLI:

```sh
wp jl migration-audit --source-host=example.com > migration-audit.csv
# Optional live checks. Run at a quiet time; remote requests are sequential.
wp jl migration-audit --source-host=example.com --check-http > migration-audit-http.csv
```

Compare by post path and stored URL. Check missing uploads on staging first. Relative
internal links can still be broken; absolute internal links are migration flags,
not necessarily broken. The HTTP option uses safe HEAD requests; redirects, timeouts,
blocked requests and non-success statuses other than 404/410 require review.
A 2xx does not verify the returned content or rule out a soft 404. A missing local
file can be intentional if media is offloaded. The audit does not expand dynamic
blocks, execute shortcodes, scan themes, follow redirects, or schedule recurring
checks. Keep the existing broken-link checker for ongoing monitoring.
