/*
 * File: script.js
 * Deskripsi: File ini berisi semua logika JavaScript untuk interaktivitas di website utama.
 */

document.addEventListener('DOMContentLoaded', () => {
    // --- Inisialisasi Lucide Icons ---
    lucide.createIcons();

    // --- Logika Menu Mobile ---
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileNav = document.getElementById('mobile-nav');

    if (mobileMenuBtn && mobileNav) {
        mobileMenuBtn.addEventListener('click', () => {
            mobileNav.classList.toggle('hidden');
        });
    }

    // --- Logika Slider ---
    let sliderInterval;
    let currentIndex = 0;

    const showSlide = (index) => {
        const track = document.querySelector('.slider-track');
        const slides = document.querySelectorAll('.hero-slide');
        const dots = document.querySelectorAll('.slider-dot');
        
        if (track && slides.length > 0) {
            track.style.transform = `translateX(-${index * 100}%)`;
            if (dots.length > 0) {
                dots.forEach(dot => dot.classList.remove('active'));
                if(dots[index]) dots[index].classList.add('active');
            }
            currentIndex = index;
        }
    };

    const startSlider = () => {
        clearInterval(sliderInterval);
        const slides = document.querySelectorAll('.hero-slide');
        if (slides.length <= 1) return;

        showSlide(0);

        sliderInterval = setInterval(() => {
            currentIndex = (currentIndex + 1) % slides.length;
            showSlide(currentIndex);
        }, 5000);

        const prevBtn = document.getElementById('prev-slide');
        const nextBtn = document.getElementById('next-slide');

        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                currentIndex = (currentIndex - 1 + slides.length) % slides.length;
                showSlide(currentIndex);
                clearInterval(sliderInterval); // Hentikan auto-slide saat interaksi manual
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                currentIndex = (currentIndex + 1) % slides.length;
                showSlide(currentIndex);
                clearInterval(sliderInterval); // Hentikan auto-slide saat interaksi manual
            });
        }
        
        document.querySelectorAll('.slider-dot').forEach(dot => {
            dot.addEventListener('click', (e) => {
                showSlide(parseInt(e.target.dataset.slideTo));
                clearInterval(sliderInterval); // Hentikan auto-slide saat interaksi manual
            });
        });
    };

    // --- Logika Widget Kontak ---
    const chatWidgetButton = document.getElementById('chat-widget-button');
    const chatWidget = document.getElementById('chat-widget');
    const closeWidgetBtn = document.getElementById('close-widget-btn');

    if (chatWidgetButton && chatWidget && closeWidgetBtn) {
        chatWidgetButton.addEventListener('click', () => {
            const isHidden = chatWidget.classList.contains('hidden');
            if (isHidden) {
                chatWidget.classList.remove('hidden');
                setTimeout(() => {
                    chatWidget.classList.remove('translate-y-4', 'opacity-0');
                }, 10);
            } else {
                chatWidget.classList.add('translate-y-4', 'opacity-0');
                setTimeout(() => {
                    chatWidget.classList.add('hidden');
                }, 300);
            }
        });

        closeWidgetBtn.addEventListener('click', () => {
            chatWidget.classList.add('translate-y-4', 'opacity-0');
            setTimeout(() => {
                chatWidget.classList.add('hidden');
            }, 300);
        });

        const widgetTabs = document.querySelectorAll('.widget-tab');
        const widgetContents = document.querySelectorAll('.widget-content');
        widgetTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                widgetTabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                widgetContents.forEach(c => c.classList.add('hidden'));
                document.getElementById(`content-${tab.dataset.tab}`).classList.remove('hidden');
            });
        });

        const contactForm = document.getElementById('widget-contact-form');
        const successMessage = document.getElementById('widget-success-message');
        if (contactForm) {
            contactForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const ticketId = `PESAN-${Date.now()}`;
                successMessage.innerHTML = `<strong>Pesan Terkirim!</strong> Nomor tiket Anda: <strong>${ticketId}</strong>`;
                successMessage.classList.remove('hidden');
                e.target.reset();
            });
        }
        
        const trackForm = document.getElementById('widget-track-form');
        const trackStatus = document.getElementById('widget-track-status');
        if (trackForm) {
            trackForm.addEventListener('submit', (e) => {
                e.preventDefault();
                trackStatus.textContent = `Status untuk tiket ${document.getElementById('ticket-input').value}: Sedang diproses oleh admin.`;
                trackStatus.classList.remove('hidden');
            });
        }
    }

    // Inisialisasi slider saat halaman dimuat (jika ada)
    if (document.querySelector('.slider-container')) {
        startSlider();
    }
});
