import assert from 'node:assert/strict';
import test from 'node:test';
import { runRecorder } from '../../resources/js/run-recorder.js';

function fixture(t) {
    let time = 1800000000000;
    t.mock.method(Date, 'now', () => time);
    const watches = [];
    const events = {};
    const browser = {
        navigator: { geolocation: {
            watchPosition(fix, fail) {
                watches.push({ fix, fail });
                return watches.length - 1;
            },
            clearWatch(id) { watches[id].cleared = true; },
        } },
        document: { hidden: false },
        setInterval(fn) { this.tick = fn; },
        clearInterval() { this.tick = null; },
        addEventListener(name, fn) { events[name] = fn; },
        removeEventListener(name) { delete events[name]; },
    };
    const r = runRecorder(browser);
    r.init();
    return {
        r, browser, events, watches,
        advance(ms) { time += ms; },
        fix(longitude, accuracy = 5, age = 0, watch = watches.at(-1)) {
            watch.fix({ coords: { longitude, latitude: 0, accuracy }, timestamp: time - age });
        },
    };
}

test('no automatic watch, distance along equator, elapsed time and no coordinates in state', t => {
    const { r, watches, fix, advance } = fixture(t);
    assert.equal(watches.length, 0);
    r.start();
    r.start();
    assert.equal(watches.length, 1);
    fix(0);
    advance(10000);
    fix(0.0005);
    advance(10000);
    fix(0.001);
    assert.ok(Math.abs(r.metres - 111.195) < 0.01);
    assert.equal(r.duration, '00:00:20');
    assert.doesNotMatch(JSON.stringify(r), /longitude|latitude|coords/);
    r.finish();
    assert.ok(watches[0].cleared);
    r.discard();
    assert.equal(r.metres + r.seconds, 0);
    assert.equal(r.date, '');
});

test('rejects stale, low quality, jitter and impossible movement without connecting gaps', t => {
    const { r, fix, advance } = fixture(t);
    r.start();
    fix(0);
    advance(1000);
    fix(0.00001);
    advance(10000);
    fix(0.0004, 5, 6000);
    fix(0.0005, 60);
    advance(1000);
    fix(1);
    advance(1000);
    fix(2);
    advance(1000);
    fix(1);
    assert.equal(r.metres, 0);
    assert.ok(r.interrupted);
});

test('background, stale callbacks, pause, resume, timeouts and page exits split segments', t => {
    const { r, fix, advance, watches, events, browser } = fixture(t);
    r.start();
    fix(0);
    browser.document.hidden = true;
    browser.tick();
    assert.equal(r.state, 'paused');
    assert.ok(watches[0].cleared);
    browser.document.hidden = false;
    r.start();
    advance(5000);
    fix(0.0002, 5, 0, watches[0]);
    watches[0].fail({ code: 1 });
    fix(2);
    assert.equal(r.state, 'running');
    r.pause();
    assert.ok(watches[1].cleared);
    r.start();
    fix(3);
    advance(16000);
    fix(3.0003);
    assert.equal(r.metres, 0);
    assert.equal(r.state, 'paused');
    r.start();
    events.pagehide();
    assert.ok(watches[3].cleared);
    r.destroy();
    assert.equal(events.pagehide, undefined);
});

test('denied, revoked or unavailable GPS stops the watch, discard ignores late samples', t => {
    const { r, fix, watches, browser } = fixture(t);
    for (const code of [1, 2, 3]) {
        r.start();
        fix(0);
        watches.at(-1).fail({ code });
        assert.ok(watches.at(-1).cleared);
        assert.equal(r.state, 'paused');
    }
    r.start();
    r.discard();
    fix(0.0005);
    assert.equal(r.state, 'idle');
    assert.ok(watches.at(-1).cleared);
    delete browser.navigator.geolocation;
    r.start();
    assert.match(r.signal, /unavailable/);
});
