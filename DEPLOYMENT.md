# Deployment Guide

How to deploy the **Mautic Zipline Bundle** to a Mautic 5 instance, activate it, verify it, and
upgrade/roll it back.

> The plugin registers a self-hosted [Zipline](https://zipline.diced.sh) instance as a URL
> shortener. Once installed, published, and configured, Mautic routes tracked links through Zipline.

---

## 1. Prerequisites

- **Mautic 5.x** (`mautic/core-lib ^5.0`) running and reachable.
- **PHP 8.0+** (tested on 8.5).
- CLI access to the Mautic server (to run `bin/console` and clear caches).
- A reachable **Zipline instance URL** and an **API token**
  (Zipline dashboard → avatar → *Copy token*, or Settings → User).

The plugin has **no runtime dependencies** beyond Mautic core — Guzzle and PSR-Log already ship
with Mautic. The `require-dev` (PHPUnit) is only for running this repo's tests.

**The install location must be `plugins/MauticZiplineBundle`** — the directory name has to match the
bundle namespace (`MauticPlugin\MauticZiplineBundle`), or Mautic won't discover it.

---

## 2. Deploy

Pick the method that matches how your Mautic was installed.

### Method A — Composer (recommended for Composer-managed Mautic)

The plugin isn't on Packagist, so register the GitHub repo as a VCS source in your **Mautic
project's** `composer.json`:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/bbloomberg/mautic-zipline-bundle" }
]
```

Then require it (a tagged `v1.0.0` release exists, so a stable constraint works):

```bash
composer require bbloomberg/mautic-zipline-bundle:^1.0
```

Composer's Mautic plugin installer places it in `plugins/MauticZiplineBundle` automatically.

### Method C — Mautic Marketplace (requires Packagist listing)

Mautic's built-in Marketplace (`bin/console mautic:marketplace:install …`) installs plugins **from
Packagist** — it runs Composer under the hood and only sees packages of type `mautic-plugin` that
are published there. It also requires your Mautic to be **Composer-managed** with the `composer`
binary available.

This plugin is not on Packagist by default, so this method only works once you publish it:

1. Sign in at [packagist.org](https://packagist.org) (GitHub login works).
2. **Submit** → `https://github.com/bbloomberg/mautic-zipline-bundle`. Packagist reads
   `composer.json` and creates the package page; the existing `v1.0.0` tag publishes as `1.0.0`.
3. Enable auto-updates so future tags sync — either authorize the **Packagist GitHub App**, or set
   the `PACKAGIST_USERNAME` / `PACKAGIST_TOKEN` repository secrets to activate the bundled
   [`.github/workflows/packagist.yml`](.github/workflows/packagist.yml) workflow. (You don't need
   both.)

Then, on a Composer-managed Mautic:

```bash
php bin/console mautic:marketplace:install bbloomberg/mautic-zipline-bundle
```

> If you don't want a Packagist listing, use Method A (Composer via VCS) — it gives the same result
> without publishing anywhere.

### Method B — Git clone / manual (recommended for tarball/manual Mautic installs)

From your Mautic project root:

```bash
git clone https://github.com/bbloomberg/mautic-zipline-bundle.git plugins/MauticZiplineBundle
cd plugins/MauticZiplineBundle
git checkout v1.0.0        # pin to a release; omit to track main
```

No `composer install` is needed inside the plugin — it has no runtime dependencies.

For a release tarball instead of git, download the `v1.0.0` archive and extract it so its contents
sit directly under `plugins/MauticZiplineBundle/` (i.e. `plugins/MauticZiplineBundle/composer.json`
exists).

---

## 3. Register the plugin with Mautic

After the files are in place (either method), clear the cache and reload plugins:

```bash
php bin/console cache:clear
php bin/console mautic:plugins:reload
```

Run these as the **web-server user** (e.g. `sudo -u www-data php bin/console …`) so cache file
ownership stays correct.

---

## 4. Activate & configure

1. In Mautic, go to **Settings → Plugins**. You should see **Zipline** in the list.
2. Open it and enter:
   - **Zipline instance URL** — e.g. `https://zip.example.com` (no trailing slash needed).
   - **API token** — your Zipline token.
3. Set the plugin to **Published** and **Save & Close**.

Saving triggers a live credential check (`GET {instanceUrl}/api/user`). An invalid token or URL is
rejected immediately with *"Invalid Zipline instance URL or API token."*

Once published, Mautic's shortener picks up the service automatically (via the
`mautic.shortener.service` tag) — no further configuration required.

---

## 5. Verify

1. **Credentials:** a clean save in step 4 already confirms the token/URL work.
2. **Live shortening:** trigger a tracked link — e.g. send a test SMS, or a test email with link
   tracking on — and confirm the link is rewritten to a `{instanceUrl}/…` short URL.
3. **Redirect:** open the short URL; it should `302` to the original destination.

If you have the repo checked out with PHP/Composer available, you can also run the automated live
test against your instance:

```bash
cp .env.example .env          # fill in ZIPLINE_URL and ZIPLINE_TOKEN
composer install              # dev deps (PHPUnit) — inside a full Mautic these resolve already
vendor/bin/phpunit
```

`.env` is gitignored. The integration test creates one throwaway short URL on your instance and
does **not** delete it — remove it from your Zipline dashboard afterward if you like.

---

## 6. Upgrade

**Composer install:**

```bash
composer update bbloomberg/mautic-zipline-bundle
php bin/console cache:clear
php bin/console mautic:plugins:reload
```

**Git install:**

```bash
cd plugins/MauticZiplineBundle
git fetch --tags && git checkout <new-tag>
cd -
php bin/console cache:clear
php bin/console mautic:plugins:reload
```

Your instance URL and token are stored in Mautic's integration config (database), not in the plugin
files, so they **survive upgrades**.

---

## 7. Roll back / uninstall

To roll back, check out the previous tag (git) or require the previous version (Composer), then
clear cache + reload plugins.

To disable without removing: **Settings → Plugins → Zipline → Unpublish**. When unpublished the
service is inert and Mautic emits the original (unshortened) URLs.

To fully remove:

```bash
# Composer:
composer remove bbloomberg/mautic-zipline-bundle
# or manual:
rm -rf plugins/MauticZiplineBundle

php bin/console cache:clear
php bin/console mautic:plugins:reload
```

---

## 8. Troubleshooting

| Symptom | Likely cause / fix |
|---|---|
| Plugin not listed in Settings → Plugins | Wrong directory name — must be `plugins/MauticZiplineBundle`. Re-run cache:clear + plugins:reload. |
| "Invalid Zipline instance URL or API token" on save | Bad/expired token, wrong URL, or instance unreachable from the Mautic server. Verify with `curl -H "Authorization: <token>" https://<instance>/api/user`. |
| Links aren't being shortened | Integration not **Published**, or stale cache. Publish it, then `cache:clear` + `mautic:plugins:reload`. |
| Links silently stay long (no error) | By design the plugin **fails open** on any API error so sends never break. Check Mautic logs (`var/logs/`) for the logged Zipline error. |
| Permission/500 after deploy | Cache written by the wrong user. Clear as the web-server user: `sudo -u www-data php bin/console cache:clear`. |

**Design note — fail-open:** if Zipline is unreachable or returns an error, the plugin logs it and
returns the original URL. This is intentional so a Zipline outage never blocks Mautic sends; the
trade-off is that shortening failures are silent to end users and only visible in the logs.
