
window.addEventListener('load', () => {
    // Shifting from 'Initializing Experience' to brand-specific terminology
    setTimeout(() => {
        const loader = document.getElementById('loadingScreen');
        if (loader) loader.classList.add('hidden');
    }, 1200); // 1.2 seconds feels premium and deliberate
});


// active link 

// --- ACTIVE LINK DETECTION ---
document.addEventListener('DOMContentLoaded', () => {
    const currentPath = window.location.pathname.split("/").pop();
    const navLinksList = document.querySelectorAll('.nav-links a');

    navLinksList.forEach(link => {
        const linkPath = link.getAttribute('href');

        // If current path matches href, or if path is empty (homepage)
        if (currentPath === linkPath || (currentPath === "" && linkPath === "index.html")) {
            link.classList.add('active');
        }
    });
});


// --- 1. PARTICLE NETWORK BACKGROUND ---
const canvas = document.getElementById('canvas1');
const ctx = canvas.getContext('2d');
canvas.width = window.innerWidth;
canvas.height = window.innerHeight;

let particlesArray;

// Handle Mouse Interaction
let mouse = {
    x: null,
    y: null,
    radius: (canvas.height / 80) * (canvas.width / 80)
}

window.addEventListener('mousemove', (event) => {
    mouse.x = event.x;
    mouse.y = event.y;
});

// Create Particle Class
class Particle {
    constructor(x, y, directionX, directionY, size, color) {
        this.x = x;
        this.y = y;
        this.directionX = directionX;
        this.directionY = directionY;
        this.size = size;
        this.color = color;
    }
    // Draw individual particle
    draw() {
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2, false);
        ctx.fillStyle = '#ef4444'; // Brand Red
        ctx.fill();
    }
    // Update particle position
    update() {
        if (this.x > canvas.width || this.x < 0) {
            this.directionX = -this.directionX;
        }
        if (this.y > canvas.height || this.y < 0) {
            this.directionY = -this.directionY;
        }

        // Mouse collision detection
        let dx = mouse.x - this.x;
        let dy = mouse.y - this.y;
        let distance = Math.sqrt(dx * dx + dy * dy);
        if (distance < mouse.radius + this.size) {
            if (mouse.x < this.x && this.x < canvas.width - this.size * 10) {
                this.x += 10;
            }
            if (mouse.x > this.x && this.x > this.size * 10) {
                this.x -= 10;
            }
            if (mouse.y < this.y && this.y < canvas.height - this.size * 10) {
                this.y += 10;
            }
            if (mouse.y > this.y && this.y > this.size * 10) {
                this.y -= 10;
            }
        }
        this.x += this.directionX;
        this.y += this.directionY;
        this.draw();
    }
}

// Initialize Particles
function init() {
    particlesArray = [];
    let numberOfParticles = (canvas.height * canvas.width) / 9000; // Density
    for (let i = 0; i < numberOfParticles; i++) {
        let size = (Math.random() * 3) + 1;
        let x = (Math.random() * ((innerWidth - size * 2) - (size * 2)) + size * 2);
        let y = (Math.random() * ((innerHeight - size * 2) - (size * 2)) + size * 2);
        let directionX = (Math.random() * 2) - 1; // Speed
        let directionY = (Math.random() * 2) - 1;
        let color = '#ef4444';

        particlesArray.push(new Particle(x, y, directionX, directionY, size, color));
    }
}




// About Us Slider Logic

// About Us Slider Logic
{
    const aboutSlides = document.querySelectorAll('.about-image-block .image-frame');
    const aboutNextBtn = document.querySelector('.about-image-block .next');
    const aboutPrevBtn = document.querySelector('.about-image-block .prev');
    let aboutCurrentIndex = 0;

    function updateAboutSlider(index) {
        aboutSlides.forEach(slide => slide.classList.remove('active'));
        if (aboutSlides[index]) {
            aboutSlides[index].classList.add('active');
        }
    }
// Auto-swap every 1 second
setInterval(() => {
    aboutCurrentIndex = (aboutCurrentIndex + 1) % aboutSlides.length;
    updateAboutSlider(aboutCurrentIndex);
}, 4000); // 1000ms = 1 second

    if (aboutNextBtn && aboutPrevBtn) {
        aboutNextBtn.addEventListener('click', () => {
            aboutCurrentIndex = (aboutCurrentIndex + 1) % aboutSlides.length;
            updateAboutSlider(aboutCurrentIndex);
        });

        aboutPrevBtn.addEventListener('click', () => {
            aboutCurrentIndex = (aboutCurrentIndex - 1 + aboutSlides.length) % aboutSlides.length;
            updateAboutSlider(aboutCurrentIndex);
        });
    }
}




// Connect Particles with Lines
function connect() {
    let opacityValue = 1;
    for (let a = 0; a < particlesArray.length; a++) {
        for (let b = a; b < particlesArray.length; b++) {
            let distance = ((particlesArray[a].x - particlesArray[b].x) * (particlesArray[a].x - particlesArray[b].x)) +
                ((particlesArray[a].y - particlesArray[b].y) * (particlesArray[a].y - particlesArray[b].y));

            if (distance < (canvas.width / 7) * (canvas.height / 7)) {
                opacityValue = 1 - (distance / 20000);
                ctx.strokeStyle = 'rgba(59, 130, 246, ' + opacityValue + ')'; // Blue lines
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(particlesArray[a].x, particlesArray[a].y);
                ctx.lineTo(particlesArray[b].x, particlesArray[b].y);
                ctx.stroke();
            }
        }
    }
}

// Animation Loop
function animate() {
    requestAnimationFrame(animate);
    ctx.clearRect(0, 0, innerWidth, innerHeight);

    for (let i = 0; i < particlesArray.length; i++) {
        particlesArray[i].update();
    }
    connect();
}

// Handle Resize
window.addEventListener('resize', () => {
    canvas.width = innerWidth;
    canvas.height = innerHeight;
    mouse.radius = ((canvas.height / 80) * (canvas.height / 80));
    init();
});

// Start Animation
init();
animate();


// --- 2. EXISTING SLIDER LOGIC ---
const slides = document.querySelectorAll('.slide');
const dotsContainer = document.getElementById('dotsContainer');
const sliderContainer = document.querySelector('.slider-container');
const totalSlides = slides.length;
let currentSlide = 0;
let autoSlideInterval;

function createDots() {
    dotsContainer.innerHTML = '';
    slides.forEach((_, index) => {
        const dot = document.createElement('div');
        dot.classList.add('dot');
        if (index === 0) dot.classList.add('active');
        dot.addEventListener('click', () => {
            currentSlide = index;
            updateSlider();
            resetTimer();
        });
        dotsContainer.appendChild(dot);
    });
}

function updateSlider() {
    slides.forEach(slide => {
        slide.classList.remove('active');
        // This ensures the zoom restarts on every transition
        if (!slide.classList.contains('active')) {
            slide.style.transition = 'none';
            slide.offsetHeight; // trigger reflow
            slide.style.transition = '';
        }
    });

    slides[currentSlide].classList.add('active');

    const dots = document.querySelectorAll('.dot');
    dots.forEach(dot => dot.classList.remove('active'));
    if (dots[currentSlide]) dots[currentSlide].classList.add('active');
}
function nextSlide() {
    currentSlide++;
    if (currentSlide >= totalSlides) currentSlide = 0;
    updateSlider();
}

function prevSlide() {
    currentSlide--;
    if (currentSlide < 0) currentSlide = totalSlides - 1;
    updateSlider();
}

// Swipe Logic
let touchStartX = 0;
let touchEndX = 0;
if (sliderContainer) {
    sliderContainer.addEventListener('touchstart', e => { touchStartX = e.changedTouches[0].screenX; });
    sliderContainer.addEventListener('touchend', e => {
        touchEndX = e.changedTouches[0].screenX;
        handleSwipe();
        resetTimer();
    });
}

function handleSwipe() {
    const threshold = 50;
    if (touchEndX < touchStartX - threshold) nextSlide();
    if (touchEndX > touchStartX + threshold) prevSlide();
}

function startTimer() { autoSlideInterval = setInterval(nextSlide, 5000); }
function resetTimer() { clearInterval(autoSlideInterval); startTimer(); }





// --- 3. MOBILE MENU & CLICK OUTSIDE ---
const burger = document.querySelector('.burger');
const nav = document.querySelector('.nav-links');
const navLinks = document.querySelectorAll('.nav-links li');

if (burger) {
    burger.addEventListener('click', (e) => {
        e.stopPropagation();
        nav.classList.toggle('nav-active');
        burger.classList.toggle('toggle');
    });

    document.addEventListener('click', (e) => {
        if (nav.classList.contains('nav-active')) {
            if (!nav.contains(e.target) && !burger.contains(e.target)) {
                nav.classList.remove('nav-active');
                burger.classList.remove('toggle');
            }
        }
    });

    navLinks.forEach((link) => {
        link.addEventListener('click', () => {
            nav.classList.remove('nav-active');
            burger.classList.remove('toggle');
        });
    });
}

// --- 4. SCROLL TO TOP LOGIC ---
const scrollToTopBtn = document.getElementById('scrollToTop');

window.addEventListener('scroll', () => {
    // Show button if scrolled more than 300px
    if (window.scrollY > 300) {
        scrollToTopBtn.classList.add('show');
    } else {
        scrollToTopBtn.classList.remove('show');
    }
});

scrollToTopBtn.addEventListener('click', () => {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});



// Start Everything
createDots();
updateSlider();
startTimer();

// --- 5. SHARED ANGEL LOGO + FRIENDLY SCREEN GREETING ---
document.addEventListener('DOMContentLoaded', () => {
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

    if (!document.querySelector('.screen-greeter')) {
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
});
