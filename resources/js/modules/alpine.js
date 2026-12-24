/**
 * Alpine stores and components.
 *
 * The bag lives on the server (session) — addToBag / buyNow POST to /cart.
 * The wishlist is kept in this browser (localStorage).
 * Sign-in and register validate in the browser, then POST to Laravel.
 */

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function postJson(url, data) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify(data),
    });
    const body = await response.json().catch(() => ({}));
    return { ok: response.ok, status: response.status, body };
}

// Google reCAPTCHA v3: the script loads once, only on pages with an enquiry form,
// and a fresh token (valid for 2 minutes) is fetched when the form is sent.
let recaptchaScript;
function loadRecaptcha(key) {
    recaptchaScript ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = `https://www.google.com/recaptcha/api.js?render=${encodeURIComponent(key)}`;
        script.async = true;
        script.onload = () => window.grecaptcha.ready(resolve);
        script.onerror = () => {
            recaptchaScript = undefined;
            reject(new Error('reCAPTCHA failed to load'));
        };
        document.head.appendChild(script);
    });
    return recaptchaScript;
}
async function recaptchaToken(key, action) {
    if (!key) return '';
    try {
        await loadRecaptcha(key);
        return await window.grecaptcha.execute(key, { action });
    } catch {
        return ''; // the server then explains it could not confirm the visitor
    }
}

const firstErrors = (body) => Object.fromEntries(Object.entries(body.errors ?? {}).map(([key, messages]) => [key, messages[0]]));

function storedWishlist() {
    try {
        return JSON.parse(localStorage.getItem('artform-wishlist') ?? '[]');
    } catch {
        return [];
    }
}

export default function registerAlpine(Alpine) {
    Alpine.store('ui', {
        menuOpen: false,
        searchOpen: false,
        accountOpen: false,
        quickView: null,
        toast: null,
        bagCount: Number(document.querySelector('meta[name="cart-count"]')?.content ?? 0),
        bagBusy: false,
        headerHidden: false,
        wishlist: storedWishlist(),
        toastTimer: null,

        get locked() {
            return this.menuOpen || this.searchOpen || this.accountOpen || this.quickView !== null;
        },

        notify(message) {
            this.toast = message;
            clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => (this.toast = null), 3800);
        },

        async addToBag(slug, quantity = 1, options = {}) {
            if (this.bagBusy) return false;
            this.bagBusy = true;
            try {
                const { ok, body } = await postJson('/cart', { slug, quantity, options });
                if (!ok) {
                    this.notify(Object.values(firstErrors(body))[0] ?? 'Sorry, that could not be added. Please try again.');
                    return false;
                }
                this.bagCount = body.count;
                this.notify(body.message);
                return true;
            } catch {
                this.notify('Sorry, that could not be added. Please check your connection and try again.');
                return false;
            } finally {
                this.bagBusy = false;
            }
        },

        async buyNow(slug, quantity = 1, options = {}) {
            if (await this.addToBag(slug, quantity, options)) window.location.href = '/checkout';
        },

        account() {
            this.menuOpen = false;
            this.accountOpen = true;
        },

        isWished(slug) {
            return this.wishlist.includes(slug);
        },

        toggleWish(slug) {
            const index = this.wishlist.indexOf(slug);
            index > -1 ? this.wishlist.splice(index, 1) : this.wishlist.push(slug);
            try {
                localStorage.setItem('artform-wishlist', JSON.stringify(this.wishlist));
            } catch {
                // Private browsing: the wishlist still works for this visit.
            }
            this.notify(index > -1 ? 'Removed from your wishlist.' : 'Saved to your wishlist.');
        },

        openSearch() {
            this.menuOpen = false;
            this.searchOpen = true;
        },

        closeAll() {
            this.menuOpen = false;
            this.searchOpen = false;
            this.accountOpen = false;
            this.quickView = null;
        },
    });

    Alpine.data('siteHeader', () => ({
        scrolled: false,
        hidden: false,
        lastY: 0,

        init() {
            const onScroll = () => {
                const y = window.scrollY;
                const delta = y - this.lastY;
                this.scrolled = y > 24;
                if (Math.abs(delta) > 6) {
                    this.hidden = y > 360 && delta > 0 && !this.$store.ui.menuOpen;
                    this.$store.ui.headerHidden = this.hidden;
                    this.lastY = y;
                }
            };
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        },
    }));

    Alpine.data('shop', (config) => ({
        products: config.products.map((p, index) => ({ ...p, index })),
        categories: config.categories,
        category: 'all',
        query: '',
        sort: 'featured',
        priceCeiling: config.priceCeiling,
        maxPrice: config.priceCeiling,
        filtersOpen: false,
        fixedCategory: null,

        init() {
            const params = new URLSearchParams(window.location.search);
            this.query = params.get('q') ?? '';
            // Collection pages (/shop/collection/{slug}) open on their category; /shop?category= still works.
            this.fixedCategory = config.initialCategory ?? null;
            const category = this.fixedCategory ?? params.get('category');
            if (category && this.categories[category]) this.category = category;

            this.$watch('results', () => {
                this.syncUrl();
                this.$nextTick(() => window.dispatchEvent(new Event('layout:changed')));
            });
        },

        get results() {
            const q = this.query.trim().toLowerCase();
            const sorters = {
                featured: (a, b) => a.index - b.index,
                'price-asc': (a, b) => a.price - b.price,
                'price-desc': (a, b) => b.price - a.price,
                name: (a, b) => a.name.localeCompare(b.name),
            };

            return this.products
                .filter((p) => this.category === 'all' || p.category === this.category)
                .filter((p) => p.price <= this.maxPrice)
                .filter((p) => !q || `${p.name} ${p.category_name} ${p.material}`.toLowerCase().includes(q))
                .sort(sorters[this.sort]);
        },

        isVisible(slug) {
            return this.results.some((p) => p.slug === slug);
        },

        position(slug) {
            return this.results.findIndex((p) => p.slug === slug);
        },

        get activeFilters() {
            return (this.category !== 'all') + (this.query.trim() !== '') + (this.maxPrice < this.priceCeiling);
        },

        selectCategory(category) {
            this.category = category;
            document.getElementById('catalogue')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },

        reset() {
            this.category = 'all';
            this.query = '';
            this.sort = 'featured';
            this.maxPrice = this.priceCeiling;
        },

        formatPrice(value) {
            return '₹' + Number(value).toLocaleString('en-IN');
        },

        syncUrl() {
            const params = new URLSearchParams(window.location.search);
            if (this.fixedCategory) {
                params.delete('category');
            } else {
                this.category !== 'all' ? params.set('category', this.category) : params.delete('category');
            }
            this.query.trim() ? params.set('q', this.query.trim()) : params.delete('q');
            const qs = params.toString();
            window.history.replaceState({}, '', window.location.pathname + (qs ? `?${qs}` : ''));
        },
    }));

    // Shared by the sign-in drawer and the login, register, forgot and reset password pages.
    Alpine.data('authForm', (type, options = {}) => ({
        type,
        form: { name: '', email: options.email ?? '', phone: '', password: '', password_confirmation: '', remember: true, terms: false, token: options.token ?? '' },
        errors: options.errors ?? {},
        showPassword: false,
        sending: false,
        done: false,

        get strength() {
            const p = this.form.password;
            if (!p) return 0;
            return [p.length >= 8, /[a-z]/.test(p) && /[A-Z]/.test(p), /\d/.test(p), /[^A-Za-z0-9]/.test(p)].filter(Boolean).length;
        },

        get strengthLabel() {
            return ['', 'Weak', 'Fair', 'Good', 'Strong'][this.strength];
        },

        validate() {
            const f = this.form;
            const e = {};
            const needsEmail = ['login', 'register', 'forgot', 'reset'].includes(this.type);
            const newPassword = ['register', 'reset'].includes(this.type);

            if (this.type === 'register' && !f.name.trim()) e.name = 'Please enter your full name.';
            if (needsEmail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email)) e.email = 'Please enter a valid email address.';
            if (this.type === 'register' && f.phone && !/^[+\d\s()-]{7,}$/.test(f.phone)) e.phone = 'Please enter a valid phone number.';
            if (this.type === 'login' && !f.password) e.password = 'Please enter your password.';
            if (newPassword) {
                if (f.password.length < 8 || !/[A-Za-z]/.test(f.password) || !/\d/.test(f.password)) {
                    e.password = 'Use at least 8 characters with letters and numbers.';
                }
                if (f.password_confirmation !== f.password) e.password_confirmation = 'Passwords do not match.';
            }
            if (this.type === 'register' && !f.terms) e.terms = 'Please accept the terms to continue.';

            this.errors = e;
            return Object.keys(e).length === 0;
        },

        async submit() {
            if (!this.validate()) {
                this.$nextTick(() => this.$root.querySelector('[aria-invalid="true"]')?.focus());
                return;
            }

            // Every form posts to Laravel; sign in / register answer with where to go next,
            // forgot / reset show their confirmation.
            if (['login', 'register', 'forgot', 'reset'].includes(this.type)) {
                this.sending = true;
                try {
                    const { ok, status, body } = await postJson(this.$root.getAttribute('action') ?? this.$root.querySelector('form')?.getAttribute('action'), this.form);
                    if (ok && body.redirect && ['login', 'register'].includes(this.type)) {
                        window.location.href = body.redirect;
                        return;
                    }
                    if (ok) {
                        this.done = true;
                        this.sending = false;
                        return;
                    }
                    this.errors = status === 422 ? firstErrors(body) : { email: 'Something went wrong. Please refresh the page and try again.' };
                    this.$nextTick(() => this.$root.querySelector('[aria-invalid="true"]')?.focus());
                } catch {
                    this.errors = { email: 'Could not connect. Please check your connection and try again.' };
                }
                this.sending = false;
                return;
            }

            this.sending = true;
            setTimeout(() => {
                this.sending = false;
                if (options.redirect) {
                    window.location.href = options.redirect;
                    return;
                }
                this.done = true;
            }, 900);
        },
    }));

    // Quote / enquiry form (components/enquiry-form): validates in the browser, then POSTs
    // multipart data (with any attached files) to /enquiries → Admin → Enquiries + email.
    Alpine.data('contactForm', (defaults = {}) => {
        const blank = () => ({
            name: '', company: '', email: '', phone: '', subject: '', message: '', quantity: '', dimensions: '',
            material: '', timeline: '', product: '', website: '', ...defaults,
        });

        return {
            form: blank(),
            files: [],
            errors: {},
            sending: false,
            submitted: false,
            failed: false,

            init() {
                const key = this.$root.dataset.recaptcha;
                if (key) {
                    // Load once the visitor starts on the form, so other pages stay light.
                    this.$root.addEventListener('focusin', () => loadRecaptcha(key).catch(() => {}), { once: true });
                }
            },

            validate() {
                const errors = {};
                if (!this.form.name.trim()) errors.name = 'Please tell us your name.';
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.form.email)) errors.email = 'Please enter a valid email address.';
                if (this.form.phone && !/^[+\d\s()-]{7,}$/.test(this.form.phone)) errors.phone = 'Please enter a valid phone number.';
                if (!this.form.subject) errors.subject = 'Please choose an enquiry type.';
                if (this.form.message.trim().length < 10) errors.message = 'Please describe your project and how the part will be used.';
                if (this.files.some((f) => f.size > 20 * 1024 * 1024)) errors.files = 'Each file must be 20 MB or smaller.';
                this.errors = errors;

                return Object.keys(errors).length === 0;
            },

            async submit() {
                if (!this.validate()) {
                    this.$nextTick(() => this.$root.querySelector('[aria-invalid="true"]')?.focus());
                    return;
                }
                this.sending = true;
                this.failed = false;
                try {
                    const data = new FormData();
                    Object.entries(this.form).forEach(([key, value]) => data.append(key, value ?? ''));
                    this.files.forEach((file) => data.append('files[]', file));
                    data.append('recaptcha_token', await recaptchaToken(this.$root.dataset.recaptcha, 'enquiry'));
                    const response = await fetch('/enquiries', {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                        body: data,
                    });
                    const body = await response.json().catch(() => ({}));
                    if (response.status === 422) {
                        const errors = firstErrors(body);
                        // files.0, files.1 … → one message on the upload field.
                        const fileError = Object.entries(errors).find(([key]) => key.startsWith('files'));
                        if (fileError) errors.files = fileError[1];
                        this.errors = errors;
                        this.$nextTick(() => this.$root.querySelector('[aria-invalid="true"]')?.focus());
                        return;
                    }
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    this.submitted = true;
                } catch {
                    this.failed = true;
                } finally {
                    this.sending = false;
                }
            },

            restart() {
                this.form = blank();
                this.files = [];
                this.submitted = false;
                this.failed = false;
            },
        };
    });

    // Product page: chosen variants and quantity, then Add to Cart / Buy Now.
    Alpine.data('productPurchase', (config) => ({
        qty: 1,
        selected: Object.fromEntries(config.variants.map((group) => [group.name, group.values[0]?.label ?? ''])),

        get extra() {
            return config.variants.reduce((sum, group) => sum + (group.values.find((v) => v.label === this.selected[group.name])?.price ?? 0), 0);
        },

        get price() {
            return '₹' + Number(config.price + this.extra).toLocaleString('en-IN');
        },

        add() {
            return this.$store.ui.addToBag(config.slug, this.qty, this.selected);
        },

        buy() {
            return this.$store.ui.buyNow(config.slug, this.qty, this.selected);
        },
    }));

    // Razorpay Checkout on the payment page; opens automatically once the script has loaded.
    Alpine.data('razorpayCheckout', (options) => ({
        busy: false,

        init() {
            let tries = 0;
            const wait = setInterval(() => {
                if (window.Razorpay || ++tries > 50) {
                    clearInterval(wait);
                    if (window.Razorpay) this.open();
                }
            }, 100);
        },

        open() {
            if (!window.Razorpay) {
                this.$store.ui.notify('The payment window could not load. Please check your connection and try again.');
                return;
            }
            this.busy = true;
            const checkout = new window.Razorpay({
                ...options,
                handler: (response) => {
                    this.$refs.paymentId.value = response.razorpay_payment_id;
                    this.$refs.orderId.value = response.razorpay_order_id;
                    this.$refs.signature.value = response.razorpay_signature;
                    this.$refs.success.submit();
                },
                modal: { ondismiss: () => (this.busy = false) },
            });
            // Razorpay explains the failure (e.g. "International cards are not supported"): send it so the customer sees why.
            checkout.on('payment.failed', (response) => {
                this.$refs.reason.value = response?.error?.description ?? '';
                this.$refs.failedPaymentId.value = response?.error?.metadata?.payment_id ?? '';
                this.$refs.failure.submit();
            });
            checkout.open();
        },
    }));
}
