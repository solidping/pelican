# SolidPing for Pelican

## Remote services

The plugin calls one remote service only: **the SolidPing server set in its
settings** (by default the hosted service, `https://solidping.io`). It has no
telemetry and calls nothing else.

| When | What is sent |
|---|---|
| **Test connection** | The access token, to read the organization |
| **Connect** | The access token, the address of this panel (`APP_URL`) and a **read-only** API key of this panel, which SolidPing stores |
| **Sync now**, and when a server finishes installing | The access token, to ask for a new listing |
| When a server is deleted | The access token and the UUID of the server, to pause its checks |

**SolidPing then calls the Client API of this panel** with that key, every few
minutes, to read the list of the servers and their state.

### What the key can do

A key of the Client API has the rights of its owner. So **Connect** creates an
account for it, `solidping`, with a role, `SolidPing (read only)`, that holds two
permissions: list servers and view servers. The key does not have the rights of
the administrator who presses the button.

| The key can read, for every server | The key cannot |
|---|---|
| Name, description, node, main address, egg, Docker image and limits | Start, stop, reinstall, change or delete a server, or send a command |
| State, and the CPU, memory, disk and network in use | Read or write files, backups, databases, schedules, users or startup variables |
| The output of the console and of the installation. SolidPing does not read it | Call the Application API: nodes, users, settings |

The only thing it can change is its own account, which has no other right. Nobody
knows the password of that account. Each **Connect** sets its role back to these
two permissions. To show SolidPing only some nodes, limit the role to them.

**The panel itself checks for updates** of the plugin on Pelican's hub, at
`https://pelican.dev/plugins/solidping/update.json`. SolidPing is not involved.

## What it does

Monitor the servers of your [Pelican](https://pelican.dev) panel with
[SolidPing](https://solidping.io), hosted or self-hosted. Connect the panel once:
SolidPing then creates a check for each server, renames it with the server, and
pauses it when the server is deleted.

## Requirements

- Pelican 1.0.1 or later (1.x).
- A queue worker (the panel's Docker image runs one). The calls made when a
  server is installed or deleted are queued.
- A SolidPing organization and an access token of one of its admins.
- SolidPing must be able to reach the panel, directly or from a private
  location (see below).
- A writable `.env` file: the settings are saved there. A `SOLIDPING_*`
  variable set in the environment of the server wins over the settings.

## Installation

Download `solidping-<version>.zip` from the
[latest release](https://github.com/solidping/pelican/releases/latest) and import
it under **Admin > Plugins**.

Or unzip it in the panel's `plugins/` directory, then:

```bash
php artisan p:plugin:install solidping
```

## Setup

1. In SolidPing, create an access token with an admin account of your
   organization.
2. In the panel, under **Admin > Plugins**, open the settings of SolidPing.
3. Open **Admin > SolidPing**, press **Test connection**, then **Connect**.

| Setting | Default |
|---|---|
| SolidPing URL | `https://solidping.io`. Change it for your own server |
| Organization (slug) | empty |
| Access token | empty. Never shown again: leave it empty to keep the stored one |
| Follow servers automatically | on |
| Private location | empty |

**Connect** creates the read-only account, a key of it (memo `SolidPing`), and a
check of type `pterodactyl` named `Pelican panel` (slug `pelican-panel`) with
`allServers` and automatic check creation. Pressing it again updates that check
and uses the same key. A check with this slug that the plugin did not create is
never overwritten.

After changing the URL, the organization, the private location or the automatic
following, press **Connect** again.

**Coming from version 0.1.1 or earlier:** the key of these versions had the rights
of the administrator who pressed Connect, so it could also write. Press **Connect**
once after the update: SolidPing gets a read-only key, and the old one is deleted.

A panel without any server shows the `Pelican panel` check as down in SolidPing,
with a message about the key, until its first server exists.

## A panel on a private network

If SolidPing cannot reach the panel, run a
[private location](https://docs.solidping.io/features/private-locations) near it
and set its name in **Private location** (`@office`). An agent of the location
must be running before you press **Connect**.

**Limit:** the secrets of a check that only runs on a private location are
sealed for its agents, so SolidPing cannot copy the panel's key to the server
checks. The servers are then **suggested** in SolidPing, for you to promote,
instead of being created automatically. Deleted servers still pause the checks
you promoted.

## Uninstalling

Uninstalling the plugin leaves:

- **The checks in SolidPing.** Delete or pause the `Pelican panel` check and the
  checks of your servers there (they carry the label `discovery-source`).
- **The account in the panel.** Delete the user `solidping`, which deletes its API
  key, then the role `SolidPing (read only)`.

The `SOLIDPING_*` lines of the `.env` file also remain: remove them.

## License

AGPL-3.0, see [LICENSE](LICENSE).
