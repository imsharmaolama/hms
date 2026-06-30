/* MediCare HMS — front-end behaviour */
(function () {
    'use strict';

    // ---- AOS scroll animations -------------------------------------------
    if (window.AOS) {
        AOS.init({ duration: 700, once: true, offset: 60, easing: 'ease-out-cubic' });
    }

    // ---- Mobile sidebar --------------------------------------------------
    const sidebar   = document.getElementById('sidebar');
    const backdrop  = document.getElementById('sidebarBackdrop');
    const openBtn   = document.getElementById('sidebarToggle');
    const closeBtn  = document.getElementById('sidebarClose');

    function openSidebar()  { sidebar?.classList.add('open');  backdrop?.classList.add('show'); }
    function closeSidebar() { sidebar?.classList.remove('open'); backdrop?.classList.remove('show'); }

    openBtn  && openBtn.addEventListener('click', openSidebar);
    closeBtn && closeBtn.addEventListener('click', closeSidebar);
    backdrop && backdrop.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });

    // ---- Animated number counters ----------------------------------------
    const counters = document.querySelectorAll('[data-count]');
    if (counters.length) {
        const obs = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = parseFloat(el.dataset.count);
                const dur = 1100;
                const start = performance.now();
                const prefix = el.dataset.prefix || '';
                const suffix = el.dataset.suffix || '';
                function tick(now) {
                    const p = Math.min((now - start) / dur, 1);
                    const eased = 1 - Math.pow(1 - p, 3);
                    const val = target * eased;
                    el.textContent = prefix + (Number.isInteger(target) ? Math.round(val).toLocaleString() : val.toFixed(1)) + suffix;
                    if (p < 1) requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
                obs.unobserve(el);
            });
        }, { threshold: 0.4 });
        counters.forEach(c => obs.observe(c));
    }

    // ---- Click-to-fill demo credentials ----------------------------------
    document.querySelectorAll('[data-fill-email]').forEach(el => {
        el.addEventListener('click', () => {
            const email = el.getAttribute('data-fill-email');
            const pwd   = el.getAttribute('data-fill-pass') || 'Passw0rd!';
            const ef = document.querySelector('input[name="email"]');
            const pf = document.querySelector('input[name="password"]');
            if (ef) ef.value = email;
            if (pf) pf.value = pwd;
            ef && ef.focus();
        });
    });

    // ---- Confirm dangerous actions ---------------------------------------
    document.querySelectorAll('[data-confirm]').forEach(form => {
        form.addEventListener('submit', e => {
            if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });

    // ---- Navbar shadow on scroll (landing) -------------------------------
    const nav = document.querySelector('.landing-nav');
    if (nav) {
        const onScroll = () => nav.style.boxShadow = window.scrollY > 12 ? '0 10px 30px -18px rgba(0,0,0,.8)' : 'none';
        window.addEventListener('scroll', onScroll); onScroll();
    }
})();
