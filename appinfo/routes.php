<?php

declare(strict_types=1);

return [
    'routes' => [
        [
            'name' => 'wopi#open',
            'url' => '/open/{fileId}',
            'verb' => 'GET',
        ],
        [
            'name' => 'wopi#checkFileInfo',
            'url' => '/wopi/files/{fileId}',
            'verb' => 'GET',
        ],
        [
            'name' => 'wopi#getFile',
            'url' => '/wopi/files/{fileId}/contents',
            'verb' => 'GET',
        ],
        [
            'name' => 'wopi#putFile',
            'url' => '/wopi/files/{fileId}/contents',
            'verb' => 'POST',
        ],
        [
            'name' => 'settings#save',
            'url' => '/settings',
            'verb' => 'POST',
        ],
        [
            'name' => 'wopi#postFile',
            'url' => '/wopi/files/{fileId}',
            'verb' => 'POST',
        ],
    ],
];