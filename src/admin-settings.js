import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

const root = document.getElementById('bolddocserver-admin')

if (root) {
    const serverAddressInput = root.querySelector(
        '#wopi-server-url',
    )
    const status = root.querySelector('#wopi-status')
    const saveButton = root.querySelector('#wopi-save')

    const show = (message, error = false) => {
        if (!status) {
            return
        }

        status.textContent = message
        status.classList.toggle('error', error)
    }

    const setBusy = (button, busy) => {
        if (!button) {
            return
        }

        button.disabled = busy
        button.setAttribute(
            'aria-busy',
            busy ? 'true' : 'false',
        )
    }

    const getSettings = () => ({
        wopiServerUrl:
            serverAddressInput?.value.trim() || '',
    })

    const validateSettings = () => {
        const settings = getSettings()

        if (!settings.wopiServerUrl) {
            show('Enter the BoldDocServer address.', true)
            serverAddressInput?.focus()
            return null
        }

        try {
            const serverAddress = new URL(
                settings.wopiServerUrl,
            )

            if (serverAddress.protocol !== 'https:') {
                show(
                    'The BoldDocServer address must use HTTPS.',
                    true,
                )

                serverAddressInput?.focus()
                return null
            }
        } catch (error) {
            show(
                'Enter a valid absolute BoldDocServer address.',
                true,
            )

            serverAddressInput?.focus()
            return null
        }

        return settings
    }

    const getErrorMessage = (
        error,
        fallbackMessage,
    ) => {
        return error?.response?.data?.message
            || error?.response?.data?.error
            || fallbackMessage
    }

    saveButton?.addEventListener(
        'click',
        async (event) => {
            event.preventDefault()

            const settings = validateSettings()

            if (!settings) {
                return
            }

            setBusy(saveButton, true)
            show('Saving settings...')

            try {
                const { data } = await axios.post(
                    generateUrl(
                        '/apps/bolddocserver/settings',
                    ),
                    settings,
                )

                show(
                    data?.message
                    || 'Settings saved successfully.',
                )
            } catch (error) {
                show(
                    getErrorMessage(
                        error,
                        'Unable to save settings.',
                    ),
                    true,
                )
            } finally {
                setBusy(saveButton, false)
            }
        },
    )
}