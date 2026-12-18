<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Matrix\AuditLog;

/**
 * Operations of this app that are written to the admin audit log
 */
enum Operation: string {
	case AccountConnected = 'integration_matrix.account.connected';
	case AccountDisconnected = 'integration_matrix.account.disconnected';
	case AdminConfigUpdated = 'integration_matrix.admin_config.updated';
	case OauthClientRegistered = 'integration_matrix.oauth_client.registered';
	case FileSent = 'integration_matrix.file.sent';
}
