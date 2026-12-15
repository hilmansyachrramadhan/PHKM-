(function () {
    'use strict';

    const STORAGE_KEY = 'govbot_chat_history_v1';
    const DRAG_THRESHOLD_PX = 5;
    const VIEWPORT_PADDING = 12;

    /**
     * Communicate with the Laravel chatbot JSON endpoint.
     */
    async function sendGovbotMessage(endpoint, csrfToken, message) {
        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                body: JSON.stringify({ message }),
            });

            let data = null;
            try {
                data = await response.json();
            } catch (_) {
                data = null;
            }

            if (response.ok && data && data.status === 'success' && typeof data.reply === 'string') {
                return { ok: true, reply: data.reply };
            }

            if (response.status === 401 || response.status === 419) {
                return { ok: false, error: 'Sesi Anda telah berakhir. Silakan muat ulang halaman dan login kembali.' };
            }

            if (response.status === 422 && data && data.errors && data.errors.message && data.errors.message[0]) {
                return { ok: false, error: data.errors.message[0] };
            }

            if (response.status === 429) {
                return { ok: false, error: 'Terlalu banyak permintaan. Tunggu sebentar sebelum mengirim pesan lagi.' };
            }

            return {
                ok: false,
                error: (data && data.message) ? data.message : 'Layanan AI sedang tidak tersedia. Silakan coba lagi nanti.',
            };
        } catch (_) {
            return { ok: false, error: 'Gagal menghubungi server. Periksa koneksi Anda dan coba lagi.' };
        }
    }

    function formatTime(dateInput) {
        const d = dateInput ? new Date(dateInput) : new Date();
        if (Number.isNaN(d.getTime())) return '';
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function loadHistory() {
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (_) {
            return [];
        }
    }

    function saveHistory(messages) {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(messages.slice(-40)));
        } catch (_) {}
    }

    function createBotAvatar() {
        const avatar = document.createElement('div');
        avatar.className = 'govbot-msg-avatar';
        avatar.setAttribute('aria-hidden', 'true');
        avatar.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z" /></svg>';
        return avatar;
    }

    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('govbot-root');
        if (!root) return;

        const endpoint = root.dataset.endpoint || '';
        const aiReady = root.dataset.aiReady === '1';
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

        const trigger = document.getElementById('govbot-trigger');
        const panel = document.getElementById('govbot-panel');
        const minimizeBtn = document.getElementById('govbot-minimize');
        const closeBtn = document.getElementById('govbot-close');
        const bodyEl = document.getElementById('govbot-body');
        const welcomeEl = document.getElementById('govbot-welcome');
        const messagesEl = document.getElementById('govbot-messages');
        const typingEl = document.getElementById('govbot-typing');
        const inputEl = document.getElementById('govbot-input');
        const sendBtn = document.getElementById('govbot-send');
        const promptCards = root.querySelectorAll('[data-govbot-prompt]');

        let isOpen = false;
        let isSending = false;
        let hasCustomPosition = false;
        let suppressNextClick = false;
        let messages = loadHistory();

        function clamp(val, min, max) {
            return Math.min(Math.max(val, min), Math.max(min, max));
        }

        function scrollToBottom() {
            if (!bodyEl) return;
            bodyEl.scrollTop = bodyEl.scrollHeight;
        }

        function syncPanelPosition() {
            if (!hasCustomPosition || window.innerWidth <= 640) {
                panel.style.left = '';
                panel.style.top = '';
                panel.style.right = '';
                panel.style.bottom = '';
                return;
            }

            const tRect = trigger.getBoundingClientRect();
            const pWidth = panel.offsetWidth || 420;
            const pHeight = panel.offsetHeight || 600;

            const left = clamp(
                tRect.right - pWidth,
                VIEWPORT_PADDING,
                window.innerWidth - pWidth - VIEWPORT_PADDING
            );

            let top = tRect.top - pHeight - 12;
            if (top < VIEWPORT_PADDING) {
                top = clamp(tRect.bottom + 12, VIEWPORT_PADDING, window.innerHeight - pHeight - VIEWPORT_PADDING);
            }

            panel.style.right = 'auto';
            panel.style.bottom = 'auto';
            panel.style.left = left + 'px';
            panel.style.top = top + 'px';
        }

        function clampTriggerToViewport() {
            if (!hasCustomPosition) return;
            const rect = trigger.getBoundingClientRect();
            const left = clamp(rect.left, VIEWPORT_PADDING, window.innerWidth - rect.width - VIEWPORT_PADDING);
            const top = clamp(rect.top, VIEWPORT_PADDING, window.innerHeight - rect.height - VIEWPORT_PADDING);
            trigger.style.right = 'auto';
            trigger.style.bottom = 'auto';
            trigger.style.left = left + 'px';
            trigger.style.top = top + 'px';
        }

        function setOpen(open) {
            isOpen = open;
            trigger.classList.toggle('is-open', open);
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            trigger.setAttribute('aria-label', open ? 'Minimize GovBOT AI Assistant' : 'Open GovBOT AI Assistant');

            if (open) {
                panel.hidden = false;
                panel.setAttribute('aria-hidden', 'false');
                syncPanelPosition();
                requestAnimationFrame(function () {
                    panel.classList.add('is-visible');
                    scrollToBottom();
                });
                if (window.innerWidth > 640) {
                    inputEl.focus();
                }
            } else {
                panel.classList.remove('is-visible');
                panel.setAttribute('aria-hidden', 'true');
                panel.hidden = true;
            }

            if (hasCustomPosition) {
                clampTriggerToViewport();
            }
        }

        function updateSendState() {
            const hasText = inputEl.value.trim().length > 0;
            sendBtn.disabled = !hasText || isSending;
            sendBtn.classList.toggle('is-loading', isSending);
            inputEl.disabled = isSending;
        }

        function autoResizeTextarea() {
            inputEl.style.height = 'auto';
            inputEl.style.height = Math.min(inputEl.scrollHeight, 120) + 'px';
        }

        function appendMessageElement(entry) {
            const row = document.createElement('div');
            row.className = 'govbot-msg ' + (entry.role === 'user' ? 'is-user' : 'is-bot') + (entry.isError ? ' is-error' : '');

            if (entry.role !== 'user') {
                row.appendChild(createBotAvatar());
            }

            const content = document.createElement('div');
            content.className = 'govbot-msg-content';

            const bubble = document.createElement('div');
            bubble.className = 'govbot-bubble';
            bubble.textContent = entry.text;

            const time = document.createElement('span');
            time.className = 'govbot-msg-time';
            time.textContent = entry.time || formatTime();

            content.appendChild(bubble);
            content.appendChild(time);
            row.appendChild(content);
            messagesEl.appendChild(row);
        }

        function renderConversation() {
            messagesEl.innerHTML = '';
            const hasMessages = messages.length > 0;
            welcomeEl.hidden = hasMessages;
            messagesEl.hidden = !hasMessages;

            messages.forEach(appendMessageElement);
            scrollToBottom();
        }

        function pushMessage(role, text, isError) {
            const entry = {
                role,
                text,
                time: formatTime(),
                isError: Boolean(isError),
            };
            messages.push(entry);
            saveHistory(messages);
            welcomeEl.hidden = true;
            messagesEl.hidden = false;
            appendMessageElement(entry);
            scrollToBottom();
        }

        async function submitMessage(rawText) {
            const text = (rawText || '').trim();
            if (!text || isSending) return;

            pushMessage('user', text, false);
            inputEl.value = '';
            autoResizeTextarea();

            isSending = true;
            typingEl.hidden = false;
            updateSendState();
            scrollToBottom();

            let result;
            if (!aiReady) {
                result = {
                    ok: false,
                    error: 'Koneksi AI belum aktif. Pastikan konfigurasi AI provider sudah tersedia.',
                };
            } else {
                result = await sendGovbotMessage(endpoint, csrfToken, text);
            }

            typingEl.hidden = true;
            isSending = false;

            if (result.ok) {
                pushMessage('bot', result.reply, false);
            } else {
                pushMessage('bot', result.error, true);
            }

            updateSendState();
            if (isOpen && window.innerWidth > 640) {
                inputEl.focus();
            }
        }

        function initDraggableTrigger() {
            let pointerId = null;
            let startX = 0;
            let startY = 0;
            let originLeft = 0;
            let originTop = 0;
            let moved = false;

            trigger.addEventListener('pointerdown', function (e) {
                if (e.button !== 0 && e.pointerType === 'mouse') return;
                pointerId = e.pointerId;
                const rect = trigger.getBoundingClientRect();
                startX = e.clientX;
                startY = e.clientY;
                originLeft = rect.left;
                originTop = rect.top;
                moved = false;
                trigger.setPointerCapture(pointerId);
            });

            trigger.addEventListener('pointermove', function (e) {
                if (pointerId !== e.pointerId) return;
                const dx = e.clientX - startX;
                const dy = e.clientY - startY;

                if (!moved && Math.hypot(dx, dy) > DRAG_THRESHOLD_PX) {
                    moved = true;
                    hasCustomPosition = true;
                    trigger.classList.add('is-dragging');
                }

                if (!moved) return;

                const rect = trigger.getBoundingClientRect();
                const nextLeft = clamp(originLeft + dx, VIEWPORT_PADDING, window.innerWidth - rect.width - VIEWPORT_PADDING);
                const nextTop = clamp(originTop + dy, VIEWPORT_PADDING, window.innerHeight - rect.height - VIEWPORT_PADDING);

                trigger.style.right = 'auto';
                trigger.style.bottom = 'auto';
                trigger.style.left = nextLeft + 'px';
                trigger.style.top = nextTop + 'px';

                if (isOpen) {
                    syncPanelPosition();
                }
            });

            function endDrag(e) {
                if (pointerId !== e.pointerId) return;
                if (trigger.hasPointerCapture(pointerId)) {
                    trigger.releasePointerCapture(pointerId);
                }
                trigger.classList.remove('is-dragging');
                if (moved) {
                    suppressNextClick = true;
                }
                pointerId = null;
            }

            trigger.addEventListener('pointerup', endDrag);
            trigger.addEventListener('pointercancel', endDrag);
        }

        trigger.addEventListener('click', function () {
            if (suppressNextClick) {
                suppressNextClick = false;
                return;
            }
            setOpen(!isOpen);
        });

        minimizeBtn.addEventListener('click', function () {
            setOpen(false);
        });

        closeBtn.addEventListener('click', function () {
            setOpen(false);
        });

        promptCards.forEach(function (card) {
            card.addEventListener('click', function () {
                const prompt = card.getAttribute('data-govbot-prompt') || '';
                if (!prompt) return;
                submitMessage(prompt);
            });
        });

        inputEl.addEventListener('input', function () {
            autoResizeTextarea();
            updateSendState();
        });

        inputEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                submitMessage(inputEl.value);
            }
        });

        sendBtn.addEventListener('click', function () {
            submitMessage(inputEl.value);
        });

        window.addEventListener('resize', function () {
            clampTriggerToViewport();
            if (isOpen) {
                syncPanelPosition();
            }
        });

        initDraggableTrigger();
        renderConversation();
        updateSendState();
        setOpen(false);
    });
})();
