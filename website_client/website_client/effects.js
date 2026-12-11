(() => {
    let audioContext;
    let greetingSoundPlayed = false;

    function getAudioContext() {
        if (!audioContext) {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return null;
            audioContext = new AudioContext();
        }
        return audioContext;
    }

    function playKnock(context, startTime) {
        const oscillator = context.createOscillator();
        const gain = context.createGain();
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(135, startTime);
        oscillator.frequency.exponentialRampToValueAtTime(72, startTime + 0.12);
        gain.gain.setValueAtTime(0.0001, startTime);
        gain.gain.exponentialRampToValueAtTime(0.5, startTime + 0.012);
        gain.gain.exponentialRampToValueAtTime(0.0001, startTime + 0.17);
        oscillator.connect(gain).connect(context.destination);
        oscillator.start(startTime);
        oscillator.stop(startTime + 0.18);
    }

    function playChime(context, startTime) {
        [659.25, 783.99].forEach((frequency, index) => {
            const oscillator = context.createOscillator();
            const gain = context.createGain();
            const noteStart = startTime + (index * 0.13);
            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(frequency, noteStart);
            gain.gain.setValueAtTime(0.0001, noteStart);
            gain.gain.exponentialRampToValueAtTime(0.18, noteStart + 0.025);
            gain.gain.exponentialRampToValueAtTime(0.0001, noteStart + 0.55);
            oscillator.connect(gain).connect(context.destination);
            oscillator.start(noteStart);
            oscillator.stop(noteStart + 0.58);
        });
    }

    async function playGreetingSound() {
        if (greetingSoundPlayed) return;
        const context = getAudioContext();
        if (!context) return;

        try {
            if (context.state === 'suspended') await context.resume();
            greetingSoundPlayed = true;
            const start = context.currentTime + 0.04;
            playKnock(context, start);
            playKnock(context, start + 0.28);
            playKnock(context, start + 0.56);
            playChime(context, start + 1.02);

            const toggle = document.querySelector('.greeter-sound-toggle');
            if (toggle) {
                toggle.textContent = '🔊 Sound on';
                toggle.setAttribute('aria-pressed', 'true');
            }
        } catch {
            greetingSoundPlayed = false;
        }
    }

    function initializeVisualEffects() {
        document.querySelectorAll('.logo').forEach((logo) => {
            const image = logo.querySelector('.logo-img');
            if (!image || image.closest('.brand-logo-orbit')) return;

            const orbit = document.createElement('span');
            orbit.className = 'brand-logo-orbit';
            image.parentNode.insertBefore(orbit, image);
            orbit.appendChild(image);

            const track = document.createElement('span');
            track.className = 'brand-orbit-track';
            track.setAttribute('aria-hidden', 'true');
            track.innerHTML = '<span class="orbit-angel">👼</span>';
            orbit.appendChild(track);
        });

        if (document.body.dataset.greeting === 'off' || document.querySelector('.screen-greeter')) return;

        const greeter = document.createElement('div');
        greeter.className = 'screen-greeter';
        greeter.setAttribute('role', 'status');
        greeter.setAttribute('aria-label', 'Hi! Welcome to Jireh-Tech.');
        greeter.innerHTML = `
            <div class="screen-knock" aria-hidden="true">✊</div>
            <div class="hi-bubble">
                <strong>Hi! 👋</strong>
                <span>Welcome to Jireh-Tech</span>
                <button class="greeter-sound-toggle" type="button" aria-pressed="false">🔈 Play sound</button>
            </div>
        `;
        document.body.appendChild(greeter);

        const soundToggle = greeter.querySelector('.greeter-sound-toggle');
        soundToggle?.addEventListener('click', (event) => {
            event.stopPropagation();
            playGreetingSound();
        });

        const unlockSound = () => playGreetingSound();
        document.addEventListener('pointerdown', unlockSound, { once: true });
        document.addEventListener('keydown', unlockSound, { once: true });

        window.setTimeout(() => {
            document.removeEventListener('pointerdown', unlockSound);
            document.removeEventListener('keydown', unlockSound);
            greeter.remove();
        }, 9200);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeVisualEffects, { once: true });
    } else {
        initializeVisualEffects();
    }
})();
