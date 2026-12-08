/**
 * Booking wizard (Alpine.js component) used on the public site and in the admin panel.
 * Steps: 1 services -> 2 stylist -> 3 date & time -> 4 details
 */
export default function bookingWizard(config) {
    return {
        step: 1,
        services: config.services,          // [{id, name, price, duration, category}]
        selected: config.preselected || [],  // service ids
        staffList: [],
        staffId: null,                       // null = any stylist
        monthStart: null,
        dates: {},
        date: null,
        slots: [],
        time: null,
        loading: false,
        currency: config.currency || '$',
        isAdmin: !!config.isAdmin,

        init() {
            const t = new Date();
            this.monthStart = new Date(t.getFullYear(), t.getMonth(), 1);
        },

        get selectedServices() {
            return this.services.filter(s => this.selected.includes(s.id));
        },
        get total() {
            return this.selectedServices.reduce((sum, s) => sum + Number(s.price), 0);
        },
        get duration() {
            return this.selectedServices.reduce((sum, s) => sum + Number(s.duration), 0);
        },
        get staffName() {
            if (!this.staffId) return 'Any available stylist';
            return this.staffList.find(s => s.id === this.staffId)?.name;
        },
        get dateLabel() {
            if (!this.date) return '';
            return new Date(this.date + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' });
        },
        get timeLabel() {
            return this.slots.find(s => s.time === this.time)?.label || '';
        },

        money(v) {
            return this.currency + Number(v).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        },
        minutes(m) {
            const h = Math.floor(m / 60), r = m % 60;
            return (h ? h + 'h ' : '') + (r ? r + 'm' : '');
        },
        toggle(id) {
            this.selected = this.selected.includes(id) ? this.selected.filter(x => x !== id) : [...this.selected, id];
        },
        query(extra = {}) {
            const p = new URLSearchParams();
            this.selected.forEach(id => p.append('services[]', id));
            if (this.staffId) p.append('staff', this.staffId);
            Object.entries(extra).forEach(([k, v]) => v !== null && p.append(k, v));
            return p.toString();
        },

        async goToStaff() {
            if (!this.selected.length) return;
            this.loading = true;
            this.staffList = await (await fetch(`${config.endpoints.staff}?${this.query()}`)).json();
            if (this.staffId && !this.staffList.some(s => s.id === this.staffId)) this.staffId = null;
            this.loading = false;
            this.step = 2;
        },
        async chooseStaff(id) {
            this.staffId = id;
            this.date = null; this.time = null; this.slots = [];
            this.step = 3;
            await this.loadDates();
        },
        async loadDates() {
            this.loading = true;
            const today = new Date(); today.setHours(0, 0, 0, 0);
            const from = this.monthStart < today ? today : this.monthStart;
            const end = new Date(this.monthStart.getFullYear(), this.monthStart.getMonth() + 1, 0);
            const days = Math.round((end - from) / 86400000) + 1;
            this.dates = days > 0 ? await (await fetch(`${config.endpoints.dates}?${this.query({ from: this.iso(from), days })}`)).json() : {};
            this.loading = false;
        },
        async pickDate(d) {
            if (!this.dates[d]) return;
            this.date = d; this.time = null; this.loading = true;
            this.slots = await (await fetch(`${config.endpoints.slots}?${this.query({ date: d, ignore: config.ignore || null })}`)).json();
            this.loading = false;
        },
        shiftMonth(n) {
            this.monthStart = new Date(this.monthStart.getFullYear(), this.monthStart.getMonth() + n, 1);
            this.loadDates();
        },
        get canGoBack() {
            const t = new Date();
            return this.monthStart > new Date(t.getFullYear(), t.getMonth(), 1);
        },
        get monthLabel() {
            return this.monthStart.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
        },
        get calendarCells() {
            const y = this.monthStart.getFullYear(), m = this.monthStart.getMonth();
            const cells = Array(new Date(y, m, 1).getDay()).fill(null);
            const last = new Date(y, m + 1, 0).getDate();
            for (let d = 1; d <= last; d++) cells.push(this.iso(new Date(y, m, d)));
            return cells;
        },
        iso(d) {
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        },
        slotGroups() {
            const groups = { Morning: [], Afternoon: [], Evening: [] };
            this.slots.forEach(s => {
                const h = parseInt(s.time);
                groups[h < 12 ? 'Morning' : h < 17 ? 'Afternoon' : 'Evening'].push(s);
            });
            return Object.entries(groups).filter(([, v]) => v.length);
        },
    };
}
