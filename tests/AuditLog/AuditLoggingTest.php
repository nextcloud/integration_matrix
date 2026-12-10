<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Matrix\Tests\AuditLog;

use OCA\Matrix\AuditLog\Operation;
use OCA\Matrix\Controller\ConfigController;
use OCA\Matrix\Controller\MatrixAPIController;
use OCA\Matrix\Service\MatrixAPIService;
use OCP\AppFramework\Services\IAppConfig;
use OCP\AppFramework\Services\IInitialState;
use OCP\Config\IUserConfig;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuditLoggingTest extends TestCase {
	/** @var list<CriticalActionPerformedEvent> */
	private array $events = [];
	private IEventDispatcher&MockObject $eventDispatcher;
	private IAppConfig&MockObject $appConfig;
	private MatrixAPIService&MockObject $matrixAPIService;
	private ConfigController $controller;

	protected function setUp(): void {
		parent::setUp();
		$this->events = [];
		$this->eventDispatcher = $this->createMock(IEventDispatcher::class);
		$this->eventDispatcher->method('dispatchTyped')
			->willReturnCallback(function (object $event): void {
				$this->assertInstanceOf(CriticalActionPerformedEvent::class, $event);
				$this->events[] = $event;
			});
		$this->appConfig = $this->createMock(IAppConfig::class);
		$this->matrixAPIService = $this->createMock(MatrixAPIService::class);
		$this->matrixAPIService->method('normalizeMatrixUrl')->willReturnArgument(0);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);
		$this->controller = new ConfigController(
			'integration_matrix',
			$this->createMock(IRequest::class),
			$this->createMock(IUserConfig::class),
			$this->appConfig,
			$this->createMock(IURLGenerator::class),
			$l10n,
			$this->createMock(IInitialState::class),
			$this->matrixAPIService,
			$this->eventDispatcher,
			'alice',
		);
	}

	private function assertSingleEvent(Operation $operation, string $message, array $parameters): void {
		$this->assertCount(1, $this->events);
		$this->assertSame($message, $this->events[0]->getLogMessage());
		$this->assertSame($parameters, $this->events[0]->getParameters());
		OperationTest::assertOperation($operation, $this->events[0]);
	}

	public function testAccountConnectedWithPersonalToken(): void {
		$this->matrixAPIService->method('request')->willReturnCallback(
			static fn (string $userId, string $endPoint): array => $endPoint === 'account/whoami'
				? ['user_id' => '@alice:example.org']
				: ['displayname' => 'Alice'],
		);

		$this->controller->setConfig(['token' => 'secret-token']);

		$this->assertSingleEvent(Operation::AccountConnected, 'User %s connected the Matrix account %s', [
			'userId' => 'alice',
			'externalUserName' => '@alice:example.org',
		]);
	}

	public function testInvalidPersonalTokenIsNotLogged(): void {
		$this->matrixAPIService->method('request')->willReturn(['error' => 'Unauthorized']);

		$this->controller->setConfig(['token' => 'secret-token']);

		$this->assertSame([], $this->events);
	}

	public function testAccountDisconnected(): void {
		$this->controller->setConfig(['token' => '']);

		$this->assertSingleEvent(Operation::AccountDisconnected, 'User %s disconnected their Matrix account', ['userId' => 'alice']);
	}

	public function testAdminConfigUpdated(): void {
		$this->controller->setAdminConfig(['use_popup' => '1', 'client_id' => 'abc', 'client_secret' => 'ignored']);

		$this->assertSingleEvent(Operation::AdminConfigUpdated, 'Matrix integration admin settings were changed: %s', [
			'changedKeys' => 'use_popup, client_id',
		]);
	}

	public function testSensitiveAdminConfigUpdatedLogsKeyOnly(): void {
		$this->controller->setSensitiveAdminConfig(['client_secret' => 'secret-value']);

		$this->assertSingleEvent(Operation::AdminConfigUpdated, 'Matrix integration admin settings were changed: %s', [
			'changedKeys' => 'client_secret',
		]);
	}

	public function testOauthClientRegistered(): void {
		$this->appConfig->method('getAppValueString')->willReturn('https://matrix.example.org');
		$this->matrixAPIService->method('getAuthMetadata')->willReturn(['registration_endpoint' => 'https://matrix.example.org/register']);
		$this->matrixAPIService->method('registerOAuthClient')->willReturn(['client_id' => 'client-1', 'client_secret' => 'secret-value']);

		$this->controller->registerAdminOauthClient('https://matrix.example.org');

		$this->assertSingleEvent(Operation::OauthClientRegistered, 'Matrix OAuth client %s was registered at %s', [
			'clientId' => 'client-1',
			'oauthInstanceUrl' => 'https://matrix.example.org',
		]);
	}

	public function testFailedOauthClientRegistrationIsNotLogged(): void {
		$this->appConfig->method('getAppValueString')->willReturn('https://matrix.example.org');
		$this->matrixAPIService->method('getAuthMetadata')->willReturn(['error' => 'unreachable']);

		$this->controller->registerAdminOauthClient('https://matrix.example.org');

		$this->assertSame([], $this->events);
	}

	public function testFileSent(): void {
		$this->matrixAPIService->method('sendFile')->willReturn(['event_id' => '$1']);
		$controller = new MatrixAPIController('integration_matrix', $this->createMock(IRequest::class), $this->matrixAPIService, $this->eventDispatcher, 'alice');

		$controller->sendFile(42, '!room:example.org');

		$this->assertSingleEvent(Operation::FileSent, 'User %s sent file %d to Matrix room %s', [
			'userId' => 'alice',
			'fileId' => 42,
			'roomId' => '!room:example.org',
		]);
	}

	public function testFailedFileSendIsNotLogged(): void {
		$this->matrixAPIService->method('sendFile')->willReturn(['error' => 'failed']);
		$controller = new MatrixAPIController('integration_matrix', $this->createMock(IRequest::class), $this->matrixAPIService, $this->eventDispatcher, 'alice');

		$controller->sendFile(42, '!room:example.org');

		$this->assertSame([], $this->events);
	}
}
