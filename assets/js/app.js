(function () {
    var passwordButtons = document.querySelectorAll('[data-password-toggle]');
    passwordButtons.forEach(function (button) {
        var input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) {
            return;
        }
        button.addEventListener('click', function () {
            var visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            button.setAttribute('aria-pressed', visible ? 'false' : 'true');
            button.setAttribute('aria-label', visible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
        });
    });

    var toggle = document.querySelector('.menu-toggle');
    var nav = document.getElementById('primary-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            nav.classList.toggle('is-open', !expanded);
        });
    }
    var viewTracker = document.querySelector('[data-news-view-tracker]');
    if (viewTracker) {
        var viewToken = viewTracker.getAttribute('data-view-token');
        var csrfToken = viewTracker.getAttribute('data-csrf-token');
        var viewEndpoint = viewTracker.getAttribute('data-endpoint');
        var remainingMs = 7000;
        var viewTimer = null;
        var timerStartedAt = 0;
        var viewSent = false;

        function recordNewsView() {
            viewTimer = null;
            viewSent = true;
            var body = new URLSearchParams();
            body.append('view_token', viewToken);
            body.append('csrf_token', csrfToken);

            window.fetch(viewEndpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body.toString(),
                keepalive: true
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            }).then(function (result) {
                if (!result.tracked || typeof result.views !== 'number') {
                    return;
                }
                var count = viewTracker.querySelector('[data-news-view-count]');
                if (count) {
                    count.textContent = new Intl.NumberFormat('id-ID').format(result.views);
                }
            }).catch(function (error) {
                console.error('Gagal mencatat kunjungan berita:', error);
            });
        }

        function pauseNewsViewTimer() {
            if (viewTimer !== null) {
                window.clearTimeout(viewTimer);
                viewTimer = null;
                remainingMs = Math.max(0, remainingMs - (Date.now() - timerStartedAt));
            }
        }

        function resumeNewsViewTimer() {
            if (viewSent || viewTimer !== null || document.hidden || !viewToken || !csrfToken || !viewEndpoint) {
                return;
            }
            timerStartedAt = Date.now();
            viewTimer = window.setTimeout(recordNewsView, remainingMs);
        }

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                pauseNewsViewTimer();
            } else {
                resumeNewsViewTimer();
            }
        });
        window.addEventListener('pagehide', pauseNewsViewTimer);
        window.addEventListener('pageshow', resumeNewsViewTimer);
        resumeNewsViewTimer();
    }
    var carousel = document.querySelector('[data-carousel]');
    if (carousel) {
        var slides = Array.prototype.slice.call(carousel.querySelectorAll('.carousel-slide'));
        var dots = Array.prototype.slice.call(carousel.querySelectorAll('.carousel-dot'));
        var previous = carousel.querySelector('[data-carousel-previous]');
        var next = carousel.querySelector('[data-carousel-next]');
        var activeIndex = 0;
        var timer = null;
        var pointerInside = false;
        var focusInside = false;
        var interval = parseInt(carousel.getAttribute('data-interval'), 10) || 3000;
        var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function stopCarousel() {
            if (timer !== null) {
                window.clearInterval(timer);
                timer = null;
            }
        }

        function showSlide(index) {
            activeIndex = (index + slides.length) % slides.length;
            slides.forEach(function (slide, slideIndex) {
                var active = slideIndex === activeIndex;
                slide.classList.toggle('is-active', active);
                slide.setAttribute('aria-hidden', active ? 'false' : 'true');
                slide.setAttribute('tabindex', active ? '0' : '-1');
            });
            dots.forEach(function (dot, dotIndex) {
                var active = dotIndex === activeIndex;
                dot.classList.toggle('is-active', active);
                dot.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        }

        function startCarousel() {
            stopCarousel();
            if (slides.length < 2 || reducedMotion || document.hidden || pointerInside || focusInside) {
                return;
            }
            timer = window.setInterval(function () {
                showSlide(activeIndex + 1);
            }, interval);
        }

        if (slides.length > 1) {
            if (previous) {
                previous.addEventListener('click', function () {
                    showSlide(activeIndex - 1);
                    startCarousel();
                });
            }
            if (next) {
                next.addEventListener('click', function () {
                    showSlide(activeIndex + 1);
                    startCarousel();
                });
            }
            dots.forEach(function (dot) {
                dot.addEventListener('click', function () {
                    showSlide(parseInt(dot.getAttribute('data-carousel-go'), 10));
                    startCarousel();
                });
            });
            carousel.addEventListener('mouseenter', function () {
                pointerInside = true;
                stopCarousel();
            });
            carousel.addEventListener('mouseleave', function () {
                pointerInside = false;
                startCarousel();
            });
            carousel.addEventListener('focusin', function () {
                focusInside = true;
                stopCarousel();
            });
            carousel.addEventListener('focusout', function (event) {
                focusInside = carousel.contains(event.relatedTarget);
                startCarousel();
            });
            document.addEventListener('visibilitychange', startCarousel);
            startCarousel();
        }
    }
    var flash = document.querySelector('[data-dismiss]');
    if (flash) {
        window.setTimeout(function () {
            flash.classList.add('is-hidden');
        }, 5000);
    }
}());
