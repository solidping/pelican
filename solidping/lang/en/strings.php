<?php

return [
    'title' => 'SolidPing',

    'settings' => [
        'url' => 'SolidPing URL',
        'url_help' => 'The hosted service, or the address of your own server.',
        'organization' => 'Organization (slug)',
        'token' => 'Access token',
        'token_help' => 'A token of an organization admin. Never shown again: leave it empty to keep the stored one.',
        'follow' => 'Follow servers automatically',
        'follow_help' => 'Create checks for new servers, and pause the checks of deleted ones.',
        'private_location' => 'Private location',
        'private_location_help' => 'For a panel SolidPing cannot reach. The key is then sealed for the agents of the location, which SolidPing cannot copy: servers are suggested in SolidPing, not created automatically.',
        'saved' => 'Settings saved',
        'reconnect' => 'Open the SolidPing page and press Connect to apply the change in SolidPing.',
        'not_saved' => 'Settings not saved',
        'read_only' => 'The .env file is read only.',
    ],

    'page' => [
        'state' => 'Connection',
        'connected' => 'Connected',
        'not_connected' => 'Not connected',
        'not_configured' => 'Set the organization and the access token in the plugin settings, under Plugins.',
        'check' => 'Check of this panel',
        'open' => 'Open in SolidPing',
        'before_connect' => 'Connect creates an account in this panel that can only view servers, and gives SolidPing an API key of that account. With it, SolidPing calls this panel (:panel) to read the list of the servers and their state. The key is read only: it cannot start, stop, change or delete a server, nor read its files. It does not have your rights as an administrator.',
        'writable_key' => 'SolidPing still holds a key made by an older version of this plugin, with the rights of an administrator: it can read and write. Press Connect to replace it with a read-only key and delete it.',
        'private_note' => 'A private location is set: servers are suggested in SolidPing, not created automatically.',
    ],

    'actions' => [
        'test' => 'Test connection',
        'connect' => 'Connect',
        'sync' => 'Sync now',
    ],

    'notifications' => [
        'test_ok' => 'Connection works',
        'connected' => 'Connected to SolidPing',
        'synced' => 'Synchronization started',
        'failed' => 'SolidPing request failed',
    ],

    'errors' => [
        'invalid_url' => 'The SolidPing URL must be an http or https address.',
        'not_configured' => 'Set the URL, the organization and the access token first.',
        'not_connected' => 'Connect first.',
        'unreachable' => 'SolidPing cannot be reached at this URL.',
        'redirect' => 'This URL redirects elsewhere. Set the final address of SolidPing.',
        'not_solidping' => 'This URL does not answer like a SolidPing server.',
        'refused' => 'The access token was refused.',
        'wrong_organization' => 'The access token belongs to another organization.',
        'unknown_organization' => 'This organization does not exist.',
        'not_admin' => 'The access token does not have the admin role on this organization.',
        'not_found' => 'SolidPing did not find it.',
        'error' => 'SolidPing answered with an error: :detail',
        'account_has_servers' => 'The account ":account" owns a server or is a user of one, so its key could change it. Remove it from these servers first.',
        'foreign_check' => 'A check named ":slug" already exists and this plugin did not create it. Rename or delete it in SolidPing.',
    ],
];
