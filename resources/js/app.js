import Alpine from 'alpinejs';
import bookingWizard from './booking';

window.Alpine = Alpine;
Alpine.data('bookingWizard', bookingWizard);
Alpine.start();
