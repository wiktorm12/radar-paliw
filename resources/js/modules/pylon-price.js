const DURATION = 1300;
const STAGGER = 150;
const SAFETY_MARGIN = 300;

class PylonPrice {
    priceElement = null;
    finalText = '';
    startValue = 0;
    endValue = 0;
    delay = 0;
    finished = false;

    constructor(priceElement, delay) {
        this.priceElement = priceElement;
        this.finalText = priceElement.textContent;
        this.startValue = parseFloat(priceElement.dataset.pylonFrom);
        this.endValue = parseFloat(priceElement.dataset.pylonTo);
        this.delay = delay;

        if (!Number.isFinite(this.startValue) || !Number.isFinite(this.endValue) || this.startValue <= this.endValue) {
            return;
        }

        this.initEvents();
    }

    initEvents() {
        const observer = new IntersectionObserver((entries) => {
            if (!entries.some((entry) => entry.isIntersecting)) {
                return;
            }

            observer.disconnect();
            setTimeout(() => this.animate(), this.delay);
        });

        observer.observe(this.priceElement);
    }

    animate() {
        const startTime = performance.now();

        setTimeout(() => this.finish(), DURATION + SAFETY_MARGIN);

        const step = (now) => {
            if (this.finished) {
                return;
            }

            const progress = Math.max(Math.min((now - startTime) / DURATION, 1), 0);

            if (progress >= 1) {
                this.finish();
                return;
            }

            const eased = 1 - Math.pow(1 - progress, 3);

            this.priceElement.textContent = this.format(this.startValue + (this.endValue - this.startValue) * eased);
            requestAnimationFrame(step);
        };

        requestAnimationFrame(step);
    }

    finish() {
        this.finished = true;
        this.priceElement.textContent = this.finalText;
    }

    format(value) {
        return value.toFixed(2).replace('.', ',');
    }
}

class PylonPriceModule {
    init() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
            return;
        }

        document.querySelectorAll('[data-pylon-price]').forEach((priceElement, index) => {
            new PylonPrice(priceElement, index * STAGGER);
        });
    }
}

export default new PylonPriceModule();
