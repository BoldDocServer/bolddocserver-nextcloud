document.addEventListener('DOMContentLoaded', () => {
	const form = document.getElementById('bolddocserver-launch-form')

	if (!form) {
		return
	}

	const fileName = form.dataset.fileName
	const iconUrl = form.dataset.iconUrl

	/*
	 * Display the actual document filename in the browser tab.
	 */
	if (fileName) {
		document.title = fileName
	}

	/*
	 * Replace the default Nextcloud favicon with the
	 * BoldDocServer application icon.
	 */
	if (iconUrl) {
		document
			.querySelectorAll('link[rel="icon"], link[rel="shortcut icon"]')
			.forEach((icon) => icon.remove())

		const favicon = document.createElement('link')
		favicon.rel = 'icon'
		favicon.type = 'image/svg+xml'
		favicon.href = iconUrl

		document.head.appendChild(favicon)
	}

	/*
	 * Submit the WOPI form after the browser title and icon
	 * have been configured.
	 */
	form.submit()
})