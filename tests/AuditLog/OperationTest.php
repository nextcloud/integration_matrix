<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Matrix\Tests\AuditLog;

use OCA\Matrix\AuditLog\Operation;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\TestCase;

class OperationTest extends TestCase {
	public static function assertOperation(Operation $operation, CriticalActionPerformedEvent $event): void {
		if (method_exists($event, 'getOperation')) {
			self::assertSame($operation->value, $event->getOperation());
		}
	}

	public function testOperationIdsMatchTheServerFormat(): void {
		foreach (Operation::cases() as $operation) {
			$this->assertMatchesRegularExpression('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/', $operation->value);
			$this->assertStringStartsWith('integration_matrix.', $operation->value);
		}
	}

	public function testEventCarriesMessageParametersAndOperation(): void {
		$event = Operation::AccountDisconnected->event('User %s disconnected their Matrix account', ['userId' => 'alice']);

		$this->assertSame('User %s disconnected their Matrix account', $event->getLogMessage());
		$this->assertSame(['userId' => 'alice'], $event->getParameters());
		$this->assertFalse($event->getObfuscateParameters());
		self::assertOperation(Operation::AccountDisconnected, $event);
	}

	public function testNullParameterBecomesEmptyString(): void {
		$event = Operation::FileSent->event('%s %d %s', ['userId' => 'alice', 'fileId' => 42, 'roomId' => null]);

		$this->assertSame(['userId' => 'alice', 'fileId' => 42, 'roomId' => ''], $event->getParameters());
	}
}
