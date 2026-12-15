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

        const duration = 220;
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


// ==========================================================================
// EduTrack AI Chat & Voice Copilot (Web Speech API + Scoped Backend)
// ==========================================================================
document.addEventListener('DOMContentLoaded', () => {
    const aiFab = document.getElementById('eduAiFab');
    const aiPanel = document.getElementById('eduAiPanel');
    const aiClose = document.getElementById('eduAiClose');
    const aiForm = document.getElementById('eduAiForm');
    const aiInput = document.getElementById('eduAiInput');
    const aiMessages = document.getElementById('eduAiMessages');
    const aiMicBtn = document.getElementById('eduAiMicBtn');
    const aiSpeakToggle = document.getElementById('eduAiSpeakToggle');

    if (!aiPanel || !aiForm || !aiMessages) {
        return;
    }

    const queryUrl = aiPanel.getAttribute('data-query-url');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let voiceReadoutEnabled = true;

    const speakText = (text) => {
        if (!voiceReadoutEnabled || !('speechSynthesis' in window) || !text) return;
        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.rate = 1.03;
        window.speechSynthesis.speak(utterance);
    };

    if (aiFab) {
        aiFab.addEventListener('click', () => {
            aiPanel.classList.toggle('d-none');
            if (!aiPanel.classList.contains('d-none') && aiInput) {
                aiInput.focus();
            }
        });
    }

    if (aiClose) {
        aiClose.addEventListener('click', () => aiPanel.classList.add('d-none'));
    }

    if (aiSpeakToggle) {
        aiSpeakToggle.addEventListener('click', () => {
            voiceReadoutEnabled = !voiceReadoutEnabled;
            aiSpeakToggle.innerHTML = voiceReadoutEnabled
                ? '<i class="bi bi-volume-up-fill"></i>'
                : '<i class="bi bi-volume-mute-fill"></i>';
            if (!voiceReadoutEnabled && 'speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        });
    }

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    const renderStudentCards = (cards) => {
        if (!Array.isArray(cards) || cards.length === 0) return '';
        return cards.map((c) => {
            const marksHtml = (c.marks || []).map((m) =>
                `<span class="badge text-bg-light border me-1 mb-1">${escapeHtml(m.subject)}: <strong>${escapeHtml(m.score)}</strong></span>`
            ).join('');

            const outreachHtml = c.last_outreach
                ? `<div class="mt-2 p-2 rounded bg-light border" style="font-size:0.74rem;"><strong>Last AI ${escapeHtml(c.last_outreach.channel)}:</strong> ${escapeHtml(c.last_outreach.outcome)} — ${escapeHtml(c.last_outreach.response || '')}</div>`
                : '';

            const pendingHtml = c.pending_request
                ? `<div class="mt-1 small text-warning fw-semibold"><i class="bi bi-hourglass-split me-1"></i>Pending: ${escapeHtml(c.pending_request)}</div>`
                : '';

            return `
                <div class="p-2 mt-2 rounded-3 border bg-light">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-dark">${escapeHtml(c.name)}</div>
                            <div class="text-muted" style="font-size:0.73rem;">${escapeHtml(c.class)} · ${escapeHtml(c.admission_number)}</div>
                        </div>
                        <span class="badge text-bg-primary">${escapeHtml(c.latest_status)}</span>
                    </div>
                    <div class="mt-2 d-flex flex-wrap gap-2" style="font-size:0.75rem;">
                        <span><strong>Att:</strong> ${escapeHtml(c.attendance_rate)}% (${escapeHtml(c.present_count)}P/${escapeHtml(c.absent_count)}A/${escapeHtml(c.late_count)}L)</span>
                        <span><strong>Marks Avg:</strong> ${escapeHtml(c.marks_average)}%</span>
                    </div>
                    <div class="mt-1">${marksHtml}</div>
                    <div class="text-muted mt-1" style="font-size:0.73rem;">
                        <i class="bi bi-telephone me-1"></i>${escapeHtml(c.parent_name)} (${escapeHtml(c.parent_phone)})
                    </div>
                    ${pendingHtml}
                    ${outreachHtml}
                </div>
            `;
        }).join('');
    };

    const appendMessage = (html, isUser = false, targetContainer = aiMessages) => {
        const bubble = document.createElement('div');
        bubble.className = `edu-ai-bubble ${isUser ? 'edu-ai-bubble-user' : 'edu-ai-bubble-bot'}`;
        bubble.innerHTML = html;
        targetContainer.appendChild(bubble);
        targetContainer.scrollTop = targetContainer.scrollHeight;
    };

    window.eduRunAiQuery = async (text, targetContainer = aiMessages, shouldSpeak = true) => {
        const clean = (text || '').trim();
        if (!clean || !queryUrl) return;

        appendMessage(escapeHtml(clean), true, targetContainer);

        const loadingId = 'ai-loading-' + Date.now();
        appendMessage(`<div id="${loadingId}" class="small text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Checking school records...</div>`, false, targetContainer);

        try {
            const res = await fetch(queryUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ query: clean }),
            });
            const data = await res.json();
            const loader = document.getElementById(loadingId);
            if (loader && loader.parentElement) {
                loader.parentElement.remove();
            }

            const cardsMarkup = renderStudentCards(data.cards);
            appendMessage(`<div class="fw-medium">${escapeHtml(data.reply || 'Done.')}</div>${cardsMarkup}`, false, targetContainer);

            if (shouldSpeak && data.speak_text) {
                speakText(data.speak_text);
            }
        } catch (err) {
            const loader = document.getElementById(loadingId);
            if (loader && loader.parentElement) {
                loader.parentElement.innerHTML = '<span class="text-danger small">Could not reach AI assistant. Please try again.</span>';
            }
        }
    };

    aiForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = aiInput.value;
        aiInput.value = '';
        window.eduRunAiQuery(text, aiMessages, false);
    });

    document.querySelectorAll('.js-ai-quick').forEach((btn) => {
        btn.addEventListener('click', () => {
            window.eduRunAiQuery(btn.getAttribute('data-query') || '', aiMessages, false);
        });
    });

    // Attach Speech Recognition to any mic button (.edu-ai-mic-btn or #aiPageMicBtn)
    window.eduAttachVoiceMic = (micButton, inputEl, targetContainer) => {
        if (!micButton || !inputEl) return;
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

        micButton.addEventListener('click', () => {
            if (!SpeechRecognition) {
                appendMessage('<span class="text-warning small"><i class="bi bi-mic-mute me-1"></i>Browser voice recognition is not supported here. Please type your query instead (e.g., "Give me Ravi Kumar details").</span>', false, targetContainer);
                return;
            }

            const recognition = new SpeechRecognition();
            recognition.lang = 'en-IN';
            recognition.interimResults = false;
            recognition.maxAlternatives = 1;

            micButton.classList.add('listening');

            recognition.onresult = (event) => {
                const transcript = event.results[0][0].transcript;
                inputEl.value = transcript;
                window.eduRunAiQuery(transcript, targetContainer, true);
            };

            recognition.onerror = () => {
                micButton.classList.remove('listening');
                appendMessage('<span class="text-muted small">Could not hear audio clearly. Please allow microphone permission or type your question.</span>', false, targetContainer);
            };

            recognition.onend = () => {
                micButton.classList.remove('listening');
            };

            recognition.start();
        });
    };

    window.eduAttachVoiceMic(aiMicBtn, aiInput, aiMessages);
});
