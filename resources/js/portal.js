// Alpine.js for the customer dashboard, bundled (previously loaded from a CDN as alpinejs@3.x.x).
// Module scripts run after the document is parsed, so inline `alpine:init` listeners in the
// Blade views are registered before Alpine starts, exactly as with the deferred CDN script.
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();
