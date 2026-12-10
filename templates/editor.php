<?php

declare(strict_types=1);

script('bolddocserver', 'launch');
style('bolddocserver', 'bolddocserver');
?>

<div id="bolddocserver-editor-container">
    <form
        id="bolddocserver-launch-form"
        method="post"
        action="<?php p($_['editorUrl']); ?>"
        target="bolddocserver-editor-frame"
        data-file-name="<?php p($_['fileName'] ?? 'BoldDocServer'); ?>"
        data-icon-url="<?php p(image_path('bolddocserver', 'app.svg')); ?>"
    >
        <input
            type="hidden"
            name="access_token"
            value="<?php p($_['accessToken']); ?>"
        >

        <input
            type="hidden"
            name="access_token_ttl"
            value="<?php p((string)$_['accessTokenTtl']); ?>"
        >
    </form>

    <iframe
        id="bolddocserver-editor-frame"
        name="bolddocserver-editor-frame"
        title="<?php p($_['title']); ?>"
        allow="clipboard-read; clipboard-write"
        scrolling="no"
        frameborder="0"
    ></iframe>
</div>