// One foreground segment at a time. Coordinates never enter Alpine or Livewire state.
const gapMs = 15000;
const maxAccuracy = 25;
const maxSpeed = 12; // metres per second

function metresBetween(a, b) {
    const rad = Math.PI / 180;
    const h = Math.sin((b.latitude - a.latitude) * rad / 2) ** 2
        + Math.cos(a.latitude * rad) * Math.cos(b.latitude * rad)
        * Math.sin((b.longitude - a.longitude) * rad / 2) ** 2;

    return 12742000 * Math.asin(Math.sqrt(Math.min(1, h)));
}

export function runRecorder(browser = window) {
    let anchor, watch, timer, onHidden;
    let generation = 0;
    let started, lastFix, lastTick;

    function stop() {
        generation++;
        anchor = null;
        lastFix = null;
        browser.clearInterval(timer);
        if (watch != null) browser.navigator.geolocation.clearWatch(watch);
        watch = null;
    }

    function accountTime(recorder, now) {
        if (lastFix && now >= lastTick && now - lastTick <= gapMs && now - lastFix <= gapMs) {
            recorder.seconds += (now - lastTick) / 1000;
        }
        lastTick = now;
    }

    return {
        state: 'idle',
        metres: 0,
        seconds: 0,
        date: '',
        signal: '',
        interrupted: false,

        get duration() {
            const seconds = Math.floor(this.seconds);
            return [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60]
                .map(n => String(n).padStart(2, '0')).join(':');
        },

        init() {
            onHidden = () => this.pause('Recording interrupted. Resume when the page is visible.');
            browser.addEventListener('pagehide', onHidden);
        },

        destroy() {
            stop();
            browser.removeEventListener('pagehide', onHidden);
        },

        start() {
            if (!['idle', 'paused'].includes(this.state) || browser.document.hidden) return;

            const geo = browser.navigator.geolocation;
            if (!geo) {
                this.signal = 'GPS unavailable. Enter your distance manually.';
                return;
            }

            const id = ++generation;
            started = lastTick = Date.now();
            this.state = 'running';
            this.signal = 'Waiting for a reliable GPS fix…';
            const tick = () => {
                if (id !== generation) return;
                const now = Date.now();
                if (browser.document.hidden || now - lastTick > gapMs || now < lastTick || (lastFix && now - lastFix > gapMs)) {
                    this.pause('GPS interrupted. Resume to start a new segment.');
                    return;
                }
                accountTime(this, now);
            };
            timer = browser.setInterval(tick, 1000);

            const sample = ({ coords, timestamp }) => {
                tick();
                if (id !== generation || !Number.isFinite(timestamp) || timestamp < started ||
                    timestamp <= lastFix || timestamp > Date.now() || Date.now() - timestamp > 5000) return;

                const { latitude, longitude, accuracy } = coords;
                if (![latitude, longitude, accuracy].every(Number.isFinite) || Math.abs(latitude) > 90 ||
                    Math.abs(longitude) > 180 || accuracy <= 0 || accuracy > maxAccuracy) {
                    this.signal = 'Weak GPS. Waiting for a better fix.';
                    if (anchor) this.interrupted = true;
                    anchor = null;
                    return;
                }

                this.signal = 'GPS accuracy ±' + Math.ceil(accuracy) + ' m';
                const point = { latitude, longitude, accuracy, timestamp };
                if (!lastFix && !this.date) {
                    const local = new Date(timestamp);
                    this.date = new Date(timestamp - local.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
                }
                lastFix = timestamp;
                if (anchor) {
                    const distance = metresBetween(anchor, point);
                    // Ignore jitter without losing the baseline for small, continuous steps.
                    if (distance < Math.max(4, accuracy, anchor.accuracy)) return;
                    if (distance > maxSpeed * (timestamp - anchor.timestamp) / 1000) {
                        this.signal = 'GPS jump ignored. Waiting for a new fix.';
                        this.interrupted = true;
                        anchor = null;
                        return;
                    }
                    this.metres += distance;
                }
                anchor = point;
            };

            const fail = error => {
                if (id !== generation) return;
                this.pause(error.code === 1 ? 'Location permission denied. Use manual entry or allow location and resume.'
                    : 'GPS unavailable. Resume to retry or use manual entry.');
            };
            try {
                watch = geo.watchPosition(sample, fail, { enableHighAccuracy: true, maximumAge: 0, timeout: gapMs });
            } catch (error) {
                fail(error);
            }
        },

        pause(reason = '') {
            if (this.state !== 'running') return;
            accountTime(this, Date.now());
            stop();
            this.state = 'paused';
            this.signal = reason || 'Paused';
            if (reason) this.interrupted = true;
        },

        finish() {
            if (!['running', 'paused'].includes(this.state)) return;
            if (this.state === 'running') accountTime(this, Date.now());
            stop();
            this.state = 'finished';
            this.signal = 'Finished. Review your distance before logging.';
        },

        discard() {
            stop();
            this.state = 'idle';
            this.metres = this.seconds = 0;
            this.date = this.signal = '';
            this.interrupted = false;
        },
    };
}
