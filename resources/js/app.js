import { Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm.js';
import './bootstrap.js';
import 'flowbite';
import './playlist-studio.js';
import './cms-guide.js';
import './admin-navigation.js';

Livewire.hook('request', ({ fail }) => {
    fail(({ status, content, preventDefault }) => {
        if (status !== 419 && content !== null) return;

        const dialog = document.querySelector('[data-request-error]');
        if (!dialog || typeof dialog.showModal !== 'function') return;

        const reason = status === 419 ? 'session' : 'network';
        dialog.querySelector('h2').textContent = dialog.dataset[reason + 'Title'];
        dialog.querySelector('p').textContent = dialog.dataset[reason + 'Description'];
        dialog.querySelector('[data-reload]').onclick = () => window.location.reload();

        preventDefault();
        if (!dialog.open) dialog.showModal();
    });
});

// Register CMS Alpine components before Livewire initializes any layout.
Livewire.start();
