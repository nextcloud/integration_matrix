<!--
SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors

SPDX-License-Identifier: AGPL-3.0-or-later
-->

# Element/Matrix integration into Nextcloud

This integration lets you send files to an Element/Matrix conversation directly from Nextcloud Files.

## 🔧 Configuration

### User settings

The account configuration happens in the "Connected accounts" user settings section.
It requires to get a personal access token in your Element settings.

A link to the "Connected accounts" user settings section will be displayed in the widget
for users who didn't configure an Element/Matrix account.

### Admin settings

There also is a "Connected accounts" **admin** settings section if you want to allow
your Nextcloud users to use OAuth to authenticate to a specific Matrix instance.

## Audit log

When the `admin_audit` app is enabled, these actions are written to the audit log. Tokens and client secrets are never logged, only the names of changed settings.

| Operation | Logged when |
|---|---|
| `integration_matrix.account.connected` | A user connects their Matrix account, with OAuth or a personal access token |
| `integration_matrix.account.disconnected` | A user disconnects their Matrix account |
| `integration_matrix.admin_config.updated` | An admin changes the Matrix integration settings or the OAuth client secret |
| `integration_matrix.oauth_client.registered` | An admin registers an OAuth client at the Matrix server |
| `integration_matrix.file.sent` | A user uploads a file to a Matrix room |
