import {
	DefaultType,
	Permission,
	registerFileAction,
} from '@nextcloud/files'

import { generateUrl } from '@nextcloud/router'

const supportedExtensions = [
	// Word-processing formats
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

	// Spreadsheet formats
	'xlsx',
	'xls',
	'csv',
	'xlsm',
	'xlsb',

	// Presentation formats
	'pptx',
	'pptm',
	'potx',
	'potm',

	// PDF
	'pdf',

	// Image formats
	'jpg',
	'jpeg',
	'png',
	'svg',
	'webp',
	'bmp',
]

const iconSvg = `
	<svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M22.4963 7.17949C22.4963 4.10256 21.4715 1.02564 19.4219 0C26.661 0.811719 31.7188 5.39943 31.7188 11.98V16.4103H25.196C23.705 16.4103 22.4963 15.2016 22.4963 13.7105V7.17949Z" fill="#FF4600"/>
<path d="M2 33.2507V6.74929C2 3.02176 5.02176 0 8.74929 0H18.397C20.3563 1.68545 21.5474 3.86621 21.4714 7.17949H12.5483C10.6846 7.17949 9.17369 8.69037 9.17369 10.5541V29.4459C9.17369 31.3096 10.6846 32.8205 12.5483 32.8205H25.6452C29 32.8205 31.7196 30.1009 31.7196 26.7462V16.4103C44.1957 22.512 38.9225 39.322 27.6266 40H8.74929C5.02176 40 2 36.9782 2 33.2507Z" fill="#FF4600"/>
</svg>
`

function getExtension(node) {
	const fileName = node.basename
		|| node.displayname
		|| node.name
		|| ''

	const dotIndex = fileName.lastIndexOf('.')

	return dotIndex >= 0
		? fileName.substring(dotIndex + 1).toLowerCase()
		: ''
}

function isSupportedNode(node) {
	if (!node) {
		return false
	}

	const extension = getExtension(node)

	if (!supportedExtensions.includes(extension)) {
		return false
	}

	const hasReadPermission = typeof node.permissions !== 'number'
		|| (node.permissions & Permission.READ) !== 0

	return hasReadPermission
}

registerFileAction({
	id: 'bolddocserver-open',

	displayName: () => 'Open in BoldDocServer',

	iconSvgInline: () => iconSvg,

	/*
	 * Use a highly prominent order so BoldDocServer is selected
	 * before competing default actions for supported files.
	 */
	order: -1000,

	/*
	 * Makes BoldDocServer the direct-click action for supported files.
	 */
	default: DefaultType.DEFAULT,

	enabled: ({ nodes }) => {
		return Array.isArray(nodes)
			&& nodes.length === 1
			&& isSupportedNode(nodes[0])
	},

	exec: async ({ nodes }) => {
		if (!Array.isArray(nodes) || nodes.length !== 1) {
			return false
		}

		const node = nodes[0]

		if (!isSupportedNode(node)) {
			return false
		}

		const fileId = node.id

		if (
			fileId === undefined
			|| fileId === null
			|| fileId === ''
		) {
			return false
		}

		const editorUrl = generateUrl(
			'/apps/bolddocserver/open/{fileId}',
			{ fileId },
		)

		const editorWindow = window.open(
			editorUrl,
			'_blank',
			'noopener,noreferrer',
		)

		if (!editorWindow) {

			return false
		}

		return true
	},
})