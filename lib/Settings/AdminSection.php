<?php

declare(strict_types=1);

namespace OCA\BoldDocServer\Settings;

use OCA\BoldDocServer\AppInfo\Application;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Server;
use OCP\Settings\IIconSection;

final class AdminSection implements IIconSection {
    public function __construct(
        private IL10N $l10n,
    ) {
    }

    public function getID(): string {
        return Application::APP_ID;
    }

    public function getName(): string {
        return $this->l10n->t('BoldDocServer');
    }

    public function getPriority(): int {
        return 50;
    }

    public function getIcon(): string {
        return Server::get(IURLGenerator::class)->imagePath(
            Application::APP_ID,
            'admin.svg'
        );
    }
}