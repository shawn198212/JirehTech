(() => {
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

        if (document.querySelector('.screen-greeter')) return;

        const greeter = document.createElement('div');
        greeter.className = 'screen-greeter';
        greeter.setAttribute('role', 'status');
        greeter.setAttribute('aria-label', 'Hi! Welcome to Jireh-Tech.');
        greeter.innerHTML = `
            <div class="hi-bubble">
                <strong>Hi! 👋</strong>
                <span>Welcome to Jireh-Tech</span>
            </div>
            <div class="screen-knock" aria-hidden="true">✊</div>
        `;
        document.body.appendChild(greeter);

        window.setTimeout(() => greeter.remove(), 8200);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeVisualEffects, { once: true });
    } else {
        initializeVisualEffects();
    }
})();
