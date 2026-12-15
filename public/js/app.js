document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Mobile Sidebar Drawer Toggle
    const sidebar = document.getElementById('eduSidebar');
    const backdrop = document.getElementById('eduSidebarBackdrop');
    const toggleBtn = document.getElementById('eduSidebarToggle');
    const closeBtn = document.getElementById('eduSidebarClose');

    const closeSidebar = () => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.remove('open');
        backdrop.classList.remove('show');
    };

    if (toggleBtn && sidebar && backdrop) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.add('open');
            backdrop.classList.add('show');
        });
        backdrop.addEventListener('click', closeSidebar);
        if (closeBtn) {
            closeBtn.addEventListener('click', closeSidebar);
        }
    }

    // 2. Count-Up Numerical Statistics Animation
    const counters = document.querySelectorAll('[data-countup]');
    counters.forEach((el) => {
        const target = parseInt(el.getAttribute('data-countup') || '0', 10);
        if (Number.isNaN(target) || target <= 0 || prefersReducedMotion) {
            el.textContent = String(target);
            return;
        }

        const duration = 650;
        const start = performance.now();
        const step = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = String(Math.round(target * eased));
            if (progress < 1) {
                requestAnimationFrame(step);
            }
        };
        requestAnimationFrame(step);
    });

    // 3. Auto-show Bootstrap Toast Notifications
    document.querySelectorAll('.toast.edu-auto-toast').forEach((toastEl) => {
        if (window.bootstrap && window.bootstrap.Toast) {
            const toast = new window.bootstrap.Toast(toastEl, { delay: 5000 });
            toast.show();
        }
    });

    // 4. Interactive 3D Mouse Tilt on Login Stage
    const stage = document.getElementById('edu3dStage');
    const cluster = document.getElementById('edu3dCluster');
    if (stage && cluster && !prefersReducedMotion) {
        stage.addEventListener('mousemove', (e) => {
            const rect = stage.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width - 0.5;
            const y = (e.clientY - rect.top) / rect.height - 0.5;
            cluster.style.transform = `rotateY(${x * 16}deg) rotateX(${-y * 16}deg)`;
        });
        stage.addEventListener('mouseleave', () => {
            cluster.style.transform = 'rotateY(0deg) rotateX(0deg)';
        });
    }

    // 5. Submit Loading State Guard (prevents accidental double-submission)
    document.querySelectorAll('form[data-loading-submit]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (!btn || btn.dataset.submitted === 'true') {
                return;
            }
            btn.dataset.submitted = 'true';
            const loadingText = btn.getAttribute('data-loading-text') || 'Processing...';
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>${loadingText}`;
        });
    });

    // 6. Demo Credential Quick-Fill Buttons on Login Page
    document.querySelectorAll('[data-demo-email]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            if (emailInput && passwordInput) {
                emailInput.value = btn.getAttribute('data-demo-email') || '';
                passwordInput.value = btn.getAttribute('data-demo-password') || '';
                emailInput.focus();
            }
        });
    });

    // 7. Password Visibility Toggle
    const togglePasswordBtn = document.getElementById('togglePasswordVisibility');
    const passwordInput = document.getElementById('password');
    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            togglePasswordBtn.innerHTML = isHidden
                ? '<i class="bi bi-eye-slash"></i>'
                : '<i class="bi bi-eye"></i>';
        });
    }
});
