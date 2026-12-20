import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

// Global toast dispatch helper
window.showToast = function (message, type = 'success') {
    window.dispatchEvent(new CustomEvent('toast-message', {
        detail: { message, type }
    }));
};

Alpine.start();
