import './bootstrap';
import Alpine from 'alpinejs';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

window.formatRupiah = (value) => rupiah.format(value).replace(/\u00a0/g, ' ');

const pad = (n) => String(n).padStart(2, '0');

/**
 * Interactive time-slot picker pada halaman detail lapangan.
 * Aturan tarif: jam mulai < 18:00 = harga siang, >= 18:00 = harga malam.
 *
 * Catatan prototipe: data slot terisi & kode promo masih dummy dari server
 * (App\Support\DemoData). Validasi final tetap dilakukan di BookingService (Fase 3).
 */
Alpine.data('slotPicker', (config) => ({
    days: config.days,
    booked: config.booked,
    promos: config.promos,
    hargaSiang: config.hargaSiang,
    hargaMalam: config.hargaMalam,
    currentHour: config.currentHour,
    openHour: 7,
    closeHour: 23,
    nightFrom: 18,

    date: config.initialDate && config.days.some((d) => d.date === config.initialDate)
        ? config.initialDate
        : config.days[0].date,
    selected: [],
    promoInput: '',
    promo: null,
    promoError: '',

    get activeDay() {
        return this.days.find((d) => d.date === this.date);
    },

    get hours() {
        const list = [];
        for (let h = this.openHour; h < this.closeHour; h++) list.push(h);
        return list;
    },

    get availableCount() {
        return this.hours.filter((h) => this.stateOf(h) === 'tersedia' || this.stateOf(h) === 'dipilih').length;
    },

    label(h) {
        return `${pad(h)}:00`;
    },

    isNight(h) {
        return h >= this.nightFrom;
    },

    priceOf(h) {
        return this.isNight(h) ? this.hargaMalam : this.hargaSiang;
    },

    stateOf(h) {
        if (this.activeDay?.isToday && h <= this.currentHour) return 'lewat';
        if ((this.booked[this.date] || []).includes(h)) return 'terisi';
        if (this.selected.includes(h)) return 'dipilih';
        return 'tersedia';
    },

    toggle(h) {
        const state = this.stateOf(h);
        if (state === 'lewat' || state === 'terisi') return;

        this.selected = state === 'dipilih'
            ? this.selected.filter((x) => x !== h)
            : [...this.selected, h].sort((a, b) => a - b);
    },

    pickDate(date) {
        if (date === this.date) return;
        this.date = date;
        this.selected = [];
    },

    get subtotal() {
        return this.selected.reduce((sum, h) => sum + this.priceOf(h), 0);
    },

    get promoEligible() {
        return this.promo !== null && this.subtotal >= this.promo.min;
    },

    get discount() {
        return this.promoEligible ? Math.round(this.subtotal * this.promo.persen / 100) : 0;
    },

    get total() {
        return this.subtotal - this.discount;
    },

    applyPromo() {
        const code = this.promoInput.trim().toUpperCase();
        this.promoError = '';

        if (!code) {
            this.promo = null;
            return;
        }

        const found = this.promos[code];
        if (!found) {
            this.promo = null;
            this.promoError = 'Kode promo tidak ditemukan.';
            return;
        }

        this.promo = { code, ...found };
        this.promoInput = code;
    },

    removePromo() {
        this.promo = null;
        this.promoInput = '';
        this.promoError = '';
    },
}));

/**
 * Filter katalog lapangan di sisi klien (kategori, kata kunci, urutan).
 */
Alpine.data('catalogFilter', (items) => ({
    items,
    kategori: 'semua',
    q: '',
    sort: 'rekomendasi',

    matches(slug) {
        const item = this.items.find((i) => i.slug === slug);
        if (!item) return false;
        const byKategori = this.kategori === 'semua' || item.kategori === this.kategori;
        const byQuery = item.text.includes(this.q.trim().toLowerCase());
        return byKategori && byQuery;
    },

    get visibleCount() {
        return this.items.filter((i) => this.matches(i.slug)).length;
    },

    orderOf(slug) {
        const sorted = [...this.items];
        if (this.sort === 'termurah') sorted.sort((a, b) => a.harga - b.harga);
        if (this.sort === 'termahal') sorted.sort((a, b) => b.harga - a.harga);
        return sorted.findIndex((i) => i.slug === slug);
    },

    reset() {
        this.kategori = 'semua';
        this.q = '';
        this.sort = 'rekomendasi';
    },
}));

window.Alpine = Alpine;
Alpine.start();
