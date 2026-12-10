<?php

declare(strict_types=1);

namespace OCA\BoldDocServer\Controller;

use OCA\BoldDocServer\AppInfo\Application;
use OCA\BoldDocServer\Service\ConfigurationService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;
use Throwable;

final class SettingsController extends Controller {
	public function __construct(
		IRequest $request,
		private ConfigurationService $configuration,
		private LoggerInterface $logger,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[AdminRequired]
	public function save(
		string $wopiServerUrl
	): JSONResponse {
		try {
			$this->configuration->save($wopiServerUrl);

			return new JSONResponse([
				'status' => 'ok',
				'message' => 'Settings saved.',
			]);
		} catch (Throwable $exception) {
			$this->logger->error(
				'Unable to save BoldDocServer settings: {message}',
				[
					'app' => Application::APP_ID,
					'message' => $exception->getMessage(),
					'exception' => $exception,
				]
			);

			return new JSONResponse(
				[
					'status' => 'error',
					'message' => $exception->getMessage(),
				],
				Http::STATUS_BAD_REQUEST
			);
		}
	}
}