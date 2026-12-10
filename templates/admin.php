<?php

declare(strict_types=1);

script('bolddocserver', 'admin-settings');
style('bolddocserver', 'admin');

?>

<div id="bolddocserver-admin" class="section">
	<h3>
		<?php p($l->t('BoldDocServer')); ?>
	</h3>

	<p class="settings-hint">
        <?php p($l->t(
            "Syncfusion's BoldDocServer is a self-hosted document editing server. It lets you edit Word and Excel files, view and annotate PDFs, and collaborate in real time when enabled, all in your browser. You can also edit images and view PowerPoint presentations."
        )); ?>
    </p>

	<div class="bolddocserver-setting">
		<h2>
			<?php p($l->t('BoldDocServer address')); ?>
		</h2>

		<p class="settings-hint">
            <?php p($l->t(
                "Enter the address of your BoldDocServer. It must use HTTPS and be reachable from users' browsers and from this Nextcloud server."
            )); ?>
        </p>

		<input
			id="wopi-server-url"
			type="url"
			class="wopi-url"
			placeholder="<?php p($l->t('https://<bolddocserver>/')); ?>"
			value="<?php p($_['wopiServerUrl'] ?? ''); ?>"
			autocomplete="url"
			inputmode="url"
			spellcheck="false"
			required
		>
	</div>

	<div class="wopi-actions">
		<button
			id="wopi-save"
			type="button"
			class="primary"
		>
			<?php p($l->t('Save')); ?>
		</button>
	</div>

	<p
		id="wopi-status"
		role="status"
		aria-live="polite"
	></p>
</div>