<?php

declare(strict_types=1);

namespace OCA\BoldDocServer\Controller;

use OCA\BoldDocServer\AppInfo\Application;
use OCA\BoldDocServer\Service\ConfigurationService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\Lock\ILock;
use OCP\Files\Lock\ILockManager;
use OCP\Files\Lock\LockContext;
use OCP\Http\Client\IClientService;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\ICacheFactory;
use OCP\Constants;

use Psr\Log\LoggerInterface;
use RuntimeException;
use SimpleXMLElement;
use Throwable;

class WopiController extends Controller {
    private const WOPI_SESSION_TIMEOUT_SECONDS = 36000;
    private const TOKEN_CACHE_PREFIX = 'token:';
    private const LOCK_CACHE_PREFIX = 'lock:';

    private const LOCK_LIFETIME_SECONDS = 1800;
    public function __construct(
        IRequest $request,
        private IRootFolder $rootFolder,
        private IUserSession $userSession,
        private IURLGenerator $urlGenerator,
        private IClientService $clientService,
        private ICacheFactory $cacheFactory,
        private LoggerInterface $logger,
        private ConfigurationService $configuration,
        private ILockManager $lockManager,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /**
     * Open a Nextcloud document in Bold Docs Server.
     *
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function open(string $fileId): TemplateResponse|JSONResponse {
        try {
            $user = $this->userSession->getUser();

            if ($user === null) {
                return new JSONResponse(
                    ['error' => 'User is not authenticated'],
                    Http::STATUS_UNAUTHORIZED
                );
            }

            $userId = $user->getUID();
            $userFolder = $this->rootFolder->getUserFolder($userId);
            $fileNode = $this->getFileById($fileId, $userFolder);

            if (!$fileNode instanceof File) {
                return new JSONResponse(
                    ['error' => 'File not found'],
                    Http::STATUS_NOT_FOUND
                );
            }

            $extension = strtolower($fileNode->getExtension());

            if (!$this->isSupportedExtension($extension)) {
                return new JSONResponse(
                    ['error' => 'Unsupported file type'],
                    Http::STATUS_BAD_REQUEST
                );
            }

            $canWrite = ($fileNode->getPermissions() & Constants::PERMISSION_UPDATE) !== 0;
            $accessToken = $this->generateWopiToken(
                $fileId,
                $userId,
                $fileNode,
                $canWrite
            );

            $wopiSrc = $this->getWopiSrc($fileId);
            $editorUrl = $this->getWopiEditorUrl(
                $extension,
                $canWrite,
                $wopiSrc
            );

            $accessTokenTtl = (time() + self::WOPI_SESSION_TIMEOUT_SECONDS) * 1000;

            $response = new TemplateResponse(
                Application::APP_ID,
                'editor',
                [
                    'editorUrl' => $editorUrl,
                    'accessToken' => $accessToken,
                    'accessTokenTtl' => $accessTokenTtl,
                    'fileName' => $fileNode->getName(),
                    'fileId' => $fileId,
                    'userId' => $userId,
                ]
            );

            $wopiServerUrl = $this->configuration->getWopiServerUrl();

            $contentSecurityPolicy = new ContentSecurityPolicy();
            $contentSecurityPolicy->addAllowedFrameDomain($wopiServerUrl);
            $contentSecurityPolicy->addAllowedFormActionDomain($wopiServerUrl);
            $response->setContentSecurityPolicy($contentSecurityPolicy);

            return $response;
        } catch (Throwable $exception) {
            $this->logger->error(
                'WOPI open error: ' . $exception->getMessage(),
                [
                    'app' => Application::APP_ID,
                    'exception' => $exception,
                    'fileId' => $fileId,
                ]
            );

            return new JSONResponse(
                ['error' => 'Unable to open the document'],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * WOPI CheckFileInfo endpoint.
     *
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function checkFileInfo(string $fileId): JSONResponse {
        try {
            $tokenData = $this->getValidatedTokenData($fileId);

            if ($tokenData === null) {
                return new JSONResponse(
                    ['error' => 'Invalid token'],
                    Http::STATUS_UNAUTHORIZED
                );
            }

            $fileNode = $this->getFileForToken($fileId, $tokenData);

            if (!$fileNode instanceof File) {
                return new JSONResponse(
                    ['error' => 'File not found'],
                    Http::STATUS_NOT_FOUND
                );
            }

            $canWrite = (bool)($tokenData['canWrite'] ?? false)
                && (($fileNode->getPermissions() & Constants::PERMISSION_UPDATE) !== 0);

            $lastModifiedUtc = gmdate(
                'Y-m-d\TH:i:s.000\Z',
                $fileNode->getMtime()
            );

            return new JSONResponse([
                'BaseFileName' => $fileNode->getName(),
                'Size' => $fileNode->getSize(),
                'Version' => $this->getFileVersion($fileNode),
                'LastModifiedTime' => $lastModifiedUtc,
                'OwnerId' => (string)$tokenData['userId'],
                'UserId' => (string)$tokenData['userId'],
                'UserFriendlyName' => (string)$tokenData['userId'],
                'UserCanWrite' => $canWrite,
                'ReadOnly' => !$canWrite,
                'RestrictedWebViewOnly' => false,
                'SupportsUpdate' => $canWrite,
                'SupportsLocks' => true,
                'SupportsGetLock' => true,
                'SupportsExtendedLockLength' => true,
                'SupportsRename' => false,
                'SupportsDelete' => false,
                'SupportsFolders' => false,
                'SupportsSharePoint' => false,
                'IsAnonymousUser' => false,
                'LicenseCheckForEditIsEnabled' => false,
            ]);
        } catch (Throwable $exception) {
            $this->logger->error(
                'WOPI CheckFileInfo error: ' . $exception->getMessage(),
                [
                    'app' => Application::APP_ID,
                    'exception' => $exception,
                    'fileId' => $fileId,
                ]
            );

            return new JSONResponse(
                ['error' => 'Server error'],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * WOPI GetFile endpoint.
     *
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function getFile(string $fileId): DataDisplayResponse|JSONResponse {
        try {
            $tokenData = $this->getValidatedTokenData($fileId);

            if ($tokenData === null) {
                return new JSONResponse(
                    ['error' => 'Invalid token'],
                    Http::STATUS_UNAUTHORIZED
                );
            }

            $fileNode = $this->getFileForToken($fileId, $tokenData);

            if (!$fileNode instanceof File) {
                return new JSONResponse(
                    ['error' => 'File not found'],
                    Http::STATUS_NOT_FOUND
                );
            }

            $response = new DataDisplayResponse(
                $fileNode->getContent(),
                Http::STATUS_OK,
                [
                    'Content-Type' => 'application/octet-stream',
                    'Content-Length' => (string)$fileNode->getSize(),
                    'X-WOPI-ItemVersion' => $this->getFileVersion($fileNode),
                ]
            );

            return $response;
        } catch (Throwable $exception) {
            $this->logger->error(
                'WOPI GetFile error: ' . $exception->getMessage(),
                [
                    'app' => Application::APP_ID,
                    'exception' => $exception,
                    'fileId' => $fileId,
                ]
            );

            return new JSONResponse(
                ['error' => 'Server error'],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * WOPI PutFile endpoint.
     *
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function putFile(string $fileId): JSONResponse {
        try {
            $tokenData = $this->getValidatedTokenData($fileId);

            if ($tokenData === null) {
                return new JSONResponse(
                    ['error' => 'Invalid token'],
                    Http::STATUS_UNAUTHORIZED
                );
            }

            if (!(bool)($tokenData['canWrite'] ?? false)) {
                return new JSONResponse(
                    ['error' => 'Token is read-only'],
                    Http::STATUS_FORBIDDEN
                );
            }

            $fileNode = $this->getFileForToken($fileId, $tokenData);

            if (!$fileNode instanceof File) {
                return new JSONResponse(
                    ['error' => 'File not found'],
                    Http::STATUS_NOT_FOUND
                );
            }

            if (($fileNode->getPermissions() & Constants::PERMISSION_UPDATE) === 0) {
                return new JSONResponse(
                    ['error' => 'File is not updateable'],
                    Http::STATUS_FORBIDDEN
                );
            }

            $currentLock = $this->getCurrentLock($fileId);
            $requestLock = $this->getRequestHeader('X-WOPI-Lock');
            if (
                $currentLock !== null &&
                $currentLock !== $requestLock
            ) {
                return $this->lockMismatch(
                    $currentLock,
                    'File is locked by another session'
                );
            }

            $content = file_get_contents('php://input');

            if ($content === false) {
                return new JSONResponse(
                    ['error' => 'Unable to read request content'],
                    Http::STATUS_BAD_REQUEST
                );
            }

            /*
             * IMPORTANT:
             *
             * Execute PutFile inside BoldDocServer's native
             * application lock scope.
             *
             * This allows the WOPI host to save while the
             * collaborative lock remains active.
             */

            $lockContext = $this->createLockContext($fileNode);

            $this->lockManager->runInScope(
                $lockContext,
                function () use ($fileNode, $content): void {
                    $fileNode->putContent($content);
                }
            );

            $this->logger->info(
                'BoldDocServer WOPI PutFile completed',
                [
                    'app' => Application::APP_ID,
                    'fileId' => $fileId,
                ]
            );

            return new JSONResponse([
                'ItemVersion' => $this->getFileVersion($fileNode),
                'LastModifiedTime' => gmdate(
                    'Y-m-d\TH:i:s.000\Z',
                    $fileNode->getMtime()
                ),
            ]);
        } catch (Throwable $exception) {

            $this->logError('WOPI PutFile error', $exception, $fileId);

            return new JSONResponse(
                ['error' => 'Server error'],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * WOPI lock operations.
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function postFile(string $fileId): JSONResponse {

        try {

            $tokenData = $this->getValidatedTokenData($fileId);

            if ($tokenData === null) {
                return new JSONResponse(
                    ['error' => 'Invalid token'],
                    Http::STATUS_UNAUTHORIZED
                );
            }

            $fileNode = $this->getFileForToken($fileId, $tokenData);

            if (!$fileNode instanceof File) {
                return new JSONResponse(
                    ['error' => 'File not found'],
                    Http::STATUS_NOT_FOUND
                );
            }

            $override = strtoupper(
                $this->getRequestHeader('X-WOPI-Override')
            );

            $requestLock = $this->getRequestHeader('X-WOPI-Lock');
            $oldLock = $this->getRequestHeader('X-WOPI-OldLock');

            $currentLock = $this->getCurrentLock($fileId);

            if ($override === 'GET_LOCK') {
                return $this->lockResponse($currentLock ?? '');
            }

            if (
                !(bool)($tokenData['canWrite'] ?? false) ||
                ($fileNode->getPermissions() & Constants::PERMISSION_UPDATE) === 0
            ) {
                return new JSONResponse(
                    ['error' => 'File is not updateable'],
                    Http::STATUS_FORBIDDEN
                );
            }

            switch ($override) {

                case 'LOCK':
                    if (
                        $requestLock === '' ||
                        strlen($requestLock) > 1024
                    ) {
                        return new JSONResponse(
                            ['error' => 'Invalid WOPI lock'],
                            Http::STATUS_BAD_REQUEST
                        );
                    }

                    if ($oldLock !== '') {

                        if ($currentLock !== $oldLock) {
                            return $this->lockMismatch(
                                $currentLock ?? '',
                                'Old lock does not match'
                            );
                        }

                    } elseif (
                        $currentLock !== null &&
                        $currentLock !== $requestLock
                    ) {
                        return $this->lockMismatch(
                            $currentLock,
                            'File is locked by another session'
                        );
                    }

                    /*
                     * First editor:
                     * Acquire Nextcloud native app-owned lock.
                     */
                    if ($currentLock === null) {
                        $this->acquireNextcloudLock($fileNode);
                    }

                    /*
                     * Store or replace WOPI lock ID.
                     */
                    $this->storeLock($fileId, $requestLock);
                    $this->logger->info(
                        'BoldDocServer WOPI LOCK acquired',
                        [
                            'app' => Application::APP_ID,
                            'fileId' => $fileId,
                        ]
                    );
                    return $this->lockResponse($requestLock);

                case 'REFRESH_LOCK':
                    if (
                        $currentLock === null ||
                        $currentLock !== $requestLock
                    ) {
                        return $this->lockMismatch(
                            $currentLock ?? '',
                            'Lock does not match'
                        );
                    }

                    $this->storeLock($fileId, $requestLock);

                    return $this->lockResponse($requestLock);

                case 'UNLOCK':
                    if (
                        $currentLock === null ||
                        $currentLock !== $requestLock
                    ) {
                        return $this->lockMismatch(
                            $currentLock ?? '',
                            'Lock does not match'
                        );
                    }

                    /*
                     * BoldDocServer must complete its final
                     * PutFile before calling UNLOCK.
                     */

                    $this->releaseNextcloudLock($fileNode);

                    $this->getCache()->remove(
                        self::LOCK_CACHE_PREFIX . $fileId
                    );

                    $this->logger->info(
                        'BoldDocServer WOPI UNLOCK completed',
                        [
                            'app' => Application::APP_ID,
                            'fileId' => $fileId,
                        ]
                    );
                    return new JSONResponse();
                default:
                    return new JSONResponse(
                        ['error' => 'Unsupported WOPI operation'],
                        Http::STATUS_NOT_IMPLEMENTED
                    );
            }
        } catch (Throwable $exception) {
            $this->logError(
                'WOPI lock operation failed',
                $exception,
                $fileId
            );

            return new JSONResponse(
                ['error' => 'WOPI lock operation failed'],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Create Nextcloud app-owned lock context.
     */
    private function createLockContext(File $fileNode): LockContext {
        return new LockContext(
            $fileNode,
            ILock::TYPE_APP,
            Application::APP_ID
        );
    }

    /**
     * Acquire native Nextcloud collaborative lock.
     */
    private function acquireNextcloudLock(File $fileNode): void {

        $context = $this->createLockContext($fileNode);

        $this->lockManager->lock($context);
    }

    /**
     * Release native Nextcloud collaborative lock.
     */
    private function releaseNextcloudLock(File $fileNode): void {

        $context = $this->createLockContext($fileNode);

        $this->lockManager->unlock($context);
    }

    /**
     * Get current WOPI lock.
     */
    private function getCurrentLock(string $fileId): ?string {

        $value = $this->getCache()->get(
            self::LOCK_CACHE_PREFIX . $fileId
        );

        return is_string($value) && $value !== ''
            ? $value
            : null;
    }

    /**
     * Store WOPI lock.
     */
    private function storeLock(string $fileId, string $lock): void {

        $this->getCache()->set(
            self::LOCK_CACHE_PREFIX . $fileId,
            $lock,
            self::LOCK_LIFETIME_SECONDS
        );
    }

    /**
     * Successful WOPI lock response.
     */
    private function lockResponse(string $lock): JSONResponse {

        $response = new JSONResponse();

        $response->addHeader('X-WOPI-Lock', $lock);

        return $response;
    }

    /**
     * WOPI lock conflict response.
     */
    private function lockMismatch(
        string $currentLock,
        string $reason
    ): JSONResponse {

        $response = new JSONResponse(
            [],
            Http::STATUS_CONFLICT
        );

        $response->addHeader(
            'X-WOPI-Lock',
            $currentLock
        );

        $response->addHeader(
            'X-WOPI-LockFailureReason',
            $reason
        );

        return $response;
    }

    /**
     * Find file using Nextcloud file ID.
     */
    private function getFileById(
        string $fileId,
        Folder $userFolder
    ): ?File {

        $nodes = $userFolder->getById((int)$fileId);

        foreach ($nodes as $node) {
            if ($node instanceof File) {
                return $node;
            }
        }

        return null;
    }

    private function getFileForToken(
        string $fileId,
        array $tokenData
    ): ?File {
        $userId = (string)($tokenData['userId'] ?? '');

        if ($userId === '') {
            return null;
        }

        $userFolder = $this->rootFolder->getUserFolder($userId);

        return $this->getFileById($fileId, $userFolder);
    }

    private function isSupportedExtension(string $extension): bool {
        return in_array(
            $extension,
            [
                'docx',
                'doc',
                'dotx',
                'docm',
                'dotm',
                'dot',
                'rtf',
                'html',
                'htm',
                'xml',
                'txt',

                'xlsx',
                'xls',
                'csv',
                'xlsm',
                'xlsb',

                'pptx',
                'pptm',
                'potx',
                'potm',

                'pdf',

                'jpg',
                'jpeg',
                'png',
                'svg',
                'webp',
                'bmp',
            ],
            true
        );
    }

    private function generateWopiToken(
        string $fileId,
        string $userId,
        File $file,
        bool $canWrite
    ): string {
        $token = rtrim(
            strtr(base64_encode(random_bytes(32)), '+/', '-_'),
            '='
        );

        $tokenHash = hash('sha256', $token);

        $tokenData = [
            'fileId' => (string)$fileId,
            'userId' => $userId,
            'fileName' => $file->getName(),
            'mimeType' => $file->getMimeType(),
            'canWrite' => $canWrite,
            'issuedAt' => time(),
            'expiresAt' => time() + self::WOPI_SESSION_TIMEOUT_SECONDS,
        ];

        $this->getCache()->set(
            self::TOKEN_CACHE_PREFIX . $tokenHash,
            json_encode($tokenData, JSON_THROW_ON_ERROR),
            self::WOPI_SESSION_TIMEOUT_SECONDS
        );

        return $token;
    }

    private function getValidatedTokenData(string $fileId): ?array {
        $token = $this->getAccessToken();

        if ($token === '') {
            return null;
        }

        $tokenHash = hash('sha256', $token);
        $cacheKey = self::TOKEN_CACHE_PREFIX . $tokenHash;
        $cache = $this->getCache();

        if (!$cache->hasKey($cacheKey)) {
            return null;
        }

        $cachedValue = $cache->get($cacheKey);

        if (!is_string($cachedValue) || $cachedValue === '') {
            return null;
        }

        $data = json_decode($cachedValue, true);

        if (!is_array($data)) {
            return null;
        }

        if ((string)($data['fileId'] ?? '') !== (string)$fileId) {
            return null;
        }

        if ((int)($data['expiresAt'] ?? 0) <= time()) {
            $cache->remove($cacheKey);
            return null;
        }

        return $data;
    }

    private function getAccessToken(): string {
        $queryToken = (string)$this->request->getParam(
            'access_token',
            ''
        );

        if ($queryToken !== '') {
            return $queryToken;
        }

        $authorization = $this->getRequestHeader('Authorization');

        if (str_starts_with($authorization, 'Bearer ')) {
            return trim(substr($authorization, 7));
        }

        return '';
    }

    private function getWopiEditorUrl(
        string $extension,
        bool $canWrite,
        string $wopiSrc
    ): string {
        $client = $this->clientService->newClient();

        $wopiServerUrl = $this->configuration->getWopiServerUrl();

        $response = $client->get(
            $wopiServerUrl . '/hosting/discovery',
            [
                'timeout' => 15,
            ]
        );

        $xmlContent = (string)$response->getBody();
        $xml = simplexml_load_string($xmlContent);

        if (!$xml instanceof SimpleXMLElement) {
            throw new RuntimeException(
                'Bold Docs Server discovery XML is invalid'
            );
        }

        $preferredAction = $canWrite ? 'edit' : 'view';

        $editorUrl = $this->findDiscoveryActionUrl(
            $xml,
            $extension,
            $preferredAction
        );

        if ($editorUrl === null && $preferredAction === 'edit') {
            $editorUrl = $this->findDiscoveryActionUrl(
                $xml,
                $extension,
                'view'
            );
        }

        if ($editorUrl === null) {
            throw new RuntimeException(
                sprintf(
                    'No WOPI discovery action found for extension %s',
                    $extension
                )
            );
        }

        $encodedWopiSrc = rawurlencode($wopiSrc);

        if (str_contains($editorUrl, 'WOPI_SOURCE')) {
            return str_replace(
                'WOPI_SOURCE',
                $encodedWopiSrc,
                $editorUrl
            );
        }

        if (str_contains($editorUrl, '{WopiSrc}')) {
            return str_replace(
                '{WopiSrc}',
                $encodedWopiSrc,
                $editorUrl
            );
        }

        if (str_contains($editorUrl, '<WOPI_SOURCE>')) {
            return str_replace(
                '<WOPI_SOURCE>',
                $encodedWopiSrc,
                $editorUrl
            );
        }

        throw new RuntimeException(
            'WOPI discovery action does not contain a WOPISrc placeholder'
        );
    }

    private function findDiscoveryActionUrl(
        SimpleXMLElement $xml,
        string $extension,
        string $actionName
    ): ?string {
        $xpath = sprintf(
            '//net-zone/app/action[@ext="%s" and @name="%s"]',
            $this->escapeXPathValue($extension),
            $this->escapeXPathValue($actionName)
        );

        $actions = $xml->xpath($xpath);

        if (!is_array($actions) || count($actions) === 0) {
            return null;
        }

        $urlSource = (string)$actions[0]['urlsrc'];

        return $urlSource !== '' ? $urlSource : null;
    }

    private function escapeXPathValue(string $value): string {
        return str_replace(
            ['&', '"', '<', '>'],
            ['&amp;', '&quot;', '&lt;', '&gt;'],
            $value
        );
    }

    private function getWopiSrc(string $fileId): string {
        return $this->urlGenerator->linkToRouteAbsolute(
            'bolddocserver.wopi.checkFileInfo',
            ['fileId' => $fileId]
        );
    }

    private function getFileVersion(File $file): string {
        return sprintf(
            '%d-%d',
            $file->getMtime(),
            $file->getSize()
        );
    }

    private function getRequestHeader(string $name): string {
        return trim((string)$this->request->getHeader($name));
    }

    private function getCache() {
        return $this->cacheFactory->createDistributed();
    }

    private function logError(
    string $message,
    Throwable $exception,
    string $fileId): void {
    $this->logger->error(
        $message . ': ' . $exception->getMessage(),
        [
            'app' => Application::APP_ID,
            'fileId' => $fileId,
            'exception' => $exception,
        ]
    );
}
}