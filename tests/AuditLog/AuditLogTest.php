<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Matrix\Tests\Unit\AuditLog;

use OCA\Matrix\AuditLog\AuditLogger;
use OCA\Matrix\AuditLog\Operation;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class AuditLogTest extends TestCase {
	private IEventDispatcher&MockObject $eventDispatcher;
	/** @var list<CriticalActionPerformedEvent> */

	protected function setUp(): void {
		parent::setUp();
		parent::setUp();
		$this->eventDispatcher = $this->createMock(IEventDispatcher::class);
		$this->auditLogger = new AuditLogger($this->eventDispatcher);
	}

	private static function hasOperation(CriticalActionPerformedEvent $event, string $operation): bool {
		return !method_exists($event, 'getOperation') || $event->getOperation() === $operation;
	}

	private function expectAuditEvent(string $operation, string $message, array $parameters): void {
		$this->eventDispatcher->expects($this->once())
			->method('dispatchTyped')
			->with($this->callback(function (CriticalActionPerformedEvent $event) use ($operation, $message, $parameters): bool {
				$this->assertTrue($this->hasOperation($event, $operation));
				$this->assertSame($message, $event->getLogMessage());
				$this->assertSame($parameters, $event->getParameters());
				$this->assertFalse($event->getObfuscateParameters());
				return true;
			}));
	}

	public function testLog(): void {
		$this->expectAuditEvent('integration_matrix.account.connected', 'User %s connected the Matrix account %s', ['userId' => 'alice',
			'externalUserName' => 'aliceaccount',
		]);

		$this->auditLogger->log(Operation::AccountConnected, 'User %s connected the Matrix account %s', [
			'userId' => 'alice',
			'externalUserName' => 'aliceaccount',
		]);
	}

	public function testNullParameterBecomesEmptyString(): void {
		$this->expectAuditEvent('integration_matrix.file.sent', 'User %s sent file %d to Matrix room %s', ['userId' => 'alice', 'fileId' => 42, 'roomId' => '']);

		$this->auditLogger->log(Operation::FileSent, 'User %s sent file %d to Matrix room %s',
			['userId' => 'alice', 'fileId' => 42, 'roomId' => null]);
	}
}
