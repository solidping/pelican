# AGENTS.md

Agent instructions for every coding agent. `CLAUDE.md` is a one-line `@AGENTS.md` stub: edit this file.

SolidPing plugin for the Pelican game server panel (PHP, Filament). How to run the tests: `README.md`.
The user guide is `web/docs/docs/features/pelican.md` in `../solidping`: keep it and
`solidping/README.md` in step.

## Rules

- The plugin only calls SolidPing's API. SolidPing's discovery creates, renames, pauses and resumes
  the checks: a missing behaviour there is a change in `../solidping`.
- The folder `solidping/` is what ships, and its name must equal the plugin id in `plugin.json`.
- An unreachable SolidPing never blocks an installation or a deletion in the panel: those calls are queued.
- No telemetry. Every remote call is listed under "Remote services" in `solidping/README.md`.
- The key SolidPing gets can only read: it belongs to the account of `ReadOnlyAccount`, never to the
  administrator. No application key either: its read permissions show passwords and daemon tokens.
- The access token is never shown again, never logged.
- The `hub` branch is what Pelican's plugin hub reads: each commit there becomes a public version.
  Only the release workflow writes to it.
- Own semver, not SolidPing's, by release-please: never set `version` in `plugin.json` by hand.
- Before a push: Pint and PHPUnit, inside a checkout of the Pelican version pinned in `ci.yml`.
- Never name a real company: use `acme`. PR titles are conventional commits.
