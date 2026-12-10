<?php

declare(strict_types=1);

namespace OCA\BoldDocServer\Settings;

use OCA\BoldDocServer\AppInfo\Application;
use OCA\BoldDocServer\Service\ConfigurationService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\ISettings;

final class AdminSettings implements ISettings {
    public function __construct(
        private ConfigurationService $configuration
    ) {}

    public function getForm(): TemplateResponse {
        return new TemplateResponse(
            Application::APP_ID,
            'admin',
            [
                'wopiServerUrl' => $this->configuration->getWopiServerUrl(),
            ]
        );
    }

    public function getSection(): string {
        return Application::APP_ID;
    }

    public function getPriority(): int {
        return 10;
    }
}