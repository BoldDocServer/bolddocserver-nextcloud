<?php

declare(strict_types=1);

namespace OCA\BoldDocServer\Service;

use InvalidArgumentException;
use OCA\BoldDocServer\AppInfo\Application;
use OCP\IConfig;

final class ConfigurationService {
	public function __construct(
		private IConfig $config,
	) {
	}

	public function getWopiServerUrl(): string {
		$configuredUrl = $this->config->getAppValue(
			Application::APP_ID,
			'wopi_server_url',
			''
		);

		if ($configuredUrl === '') {
			return '';
		}

		return $this->normalizeUrl($configuredUrl);
	}

	public function save(string $wopiServerUrl): void {
		$this->config->setAppValue(
			Application::APP_ID,
			'wopi_server_url',
			$this->normalizeUrl($wopiServerUrl)
		);
	}

	public function normalizeWopiServerUrl(
		string $value
	): string {
		return $this->normalizeUrl($value);
	}

	private function normalizeUrl(string $value): string {
		$value = rtrim(trim($value), '/');
		$parts = parse_url($value);

		if (
			$value === ''
			|| !is_array($parts)
			|| strtolower(
				(string)($parts['scheme'] ?? '')
			) !== 'https'
			|| empty($parts['host'])
			|| isset($parts['user'])
			|| isset($parts['pass'])
			|| isset($parts['fragment'])
			|| isset($parts['query'])
		) {
			throw new InvalidArgumentException(
				'Enter a valid HTTPS address without credentials, '
				. 'query parameters or fragments.'
			);
		}

		return $value;
	}
}