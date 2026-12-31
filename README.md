# SolidPing for Pelican

Plugin for the [Pelican](https://pelican.dev) game server panel. Connect the panel to
[SolidPing](https://solidping.io), hosted or self-hosted, and each game server gets its checks:
SolidPing creates them, renames them with the server, and pauses them when the server is deleted.

- Install and use it: [`solidping/README.md`](solidping/README.md), which ships with the plugin, or
  the [documentation](https://docs.solidping.io/features/pelican).
- Download: [latest release](https://github.com/solidping/pelican/releases/latest).

It needs Pelican 1.0.1 or later (1.x) and SolidPing v0.79 or later.

## Development

The plugin is the `solidping/` folder: its name must equal the plugin id. The tests run inside a
Pelican checkout.

```bash
git clone --branch v1.0.1 https://github.com/pelican-dev/panel
cd panel
composer install
cp .env.example .env && php artisan key:generate --force
touch database/testing.sqlite
cp -r ../solidping plugins/solidping
vendor/bin/pint --config=pint.json --test plugins/solidping
vendor/bin/phpunit --bootstrap plugins/solidping/tests/bootstrap.php plugins/solidping/tests
```

`scripts/build.sh` makes `dist/solidping-<version>.zip` (needs `jq` and `zip`).

[Pelican's plugin hub](https://pelican.dev/plugins) reads the `hub` branch, which holds only the
released plugin, at its root. The release workflow updates it (`scripts/publish-hub.sh`): never
commit to it by hand.

## License

AGPL-3.0, see [LICENSE](LICENSE).
