import Alpine from 'alpinejs';
import bookingWizard from './booking';

window.Alpine = Alpine;
Alpine.data('bookingWizard', bookingWizard);
Alpine.start();

// Load Chart.js only on pages that have charts (keeps the public site light).
if (document.querySelector('canvas[data-chart]')) {
    import('./charts').then(({ initCharts }) => initCharts());
}
