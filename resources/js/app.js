import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

if ('serviceWorker' in navigator && window.KofibossServiceWorkerUrl) {
    window.addEventListener('load', async () => {
        try {
            const registrations = await navigator.serviceWorker.getRegistrations();
            const serviceWorkerUrl = new URL(window.KofibossServiceWorkerUrl, window.location.href).href;
            const legacyRegistrations = registrations.filter((registration) =>
                [registration.active, registration.waiting, registration.installing]
                    .some((worker) => worker?.scriptURL === serviceWorkerUrl)
            );
            await Promise.all(legacyRegistrations.map((registration) => registration.update()));
        } catch (error) {
            console.error('Kofiboss could not remove its previous offline worker.', error);
        }
    });
}

let deferredInstallPrompt = null;
const installButton = document.querySelector('#install-app');

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;

    if (installButton) {
        installButton.hidden = false;
    }
});

installButton?.addEventListener('click', async () => {
    if (!deferredInstallPrompt) {
        return;
    }

    try {
        await deferredInstallPrompt.prompt();
        await deferredInstallPrompt.userChoice;
    } catch (error) {
        console.error('Kofiboss installation prompt failed.', error);
    } finally {
        deferredInstallPrompt = null;
        installButton.hidden = true;
    }
});

window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;

    if (installButton) {
        installButton.hidden = true;
    }
});
