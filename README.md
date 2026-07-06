# Mautic Zipline Bundle

Registers a self-hosted [Zipline](https://zipline.diced.sh) instance as a URL shortener in Mautic.
Once configured and published, Mautic rewrites tracked links (emails, SMS, page redirects) into
short links created through your Zipline instance.

Built to the same conventions as the Mautic Bitly bundle — it plugs into Mautic core's shortener
extension point (`mautic.shortener.service`).

## Requirements

- Mautic 5 (`mautic/core-lib ^5.0`)
- PHP 8.0+
- A reachable Zipline instance and an API token

## Installation

Install into your Mautic project with Composer:

```bash
composer require bbloomberg/mautic-zipline-bundle
```

The plugin installs to `plugins/MauticZiplineBundle`. Then clear the cache and reload plugins:

```bash
php bin/console cache:clear
php bin/console mautic:plugins:reload
```

## Configuration

1. In Mautic, go to **Settings → Plugins → Zipline**.
2. Enter:
   - **Zipline instance URL** — e.g. `https://zip.example.com`
   - **API token** — from your Zipline dashboard (avatar → *Copy token*, or Settings → User).
3. **Publish** the integration and save. The token/URL are validated against your instance on save.

With the integration published, Mautic automatically shortens links through Zipline. If Zipline is
unreachable or the integration is unpublished, Mautic falls back to the original (unshortened) URL
and logs the error — sends are never blocked.

## How it works

- `Client\Connection` calls `POST {instanceUrl}/api/user/urls` with `{"destination": "<url>"}` and
  the `Authorization: <token>` header (Zipline uses the raw token, no `Bearer` prefix).
- `Shortener\ZiplineService` reads the short link from the `url` field of the JSON response.
- Validation checks the credentials with `GET {instanceUrl}/api/user`.

## Deployment

For full deploy, upgrade, rollback, and troubleshooting instructions, see
[DEPLOYMENT.md](DEPLOYMENT.md).

## License

MIT — see [LICENSE](LICENSE).
