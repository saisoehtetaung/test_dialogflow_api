// Chat panel initializer: wires up every [data-chat-panel] on the page.
(function () {
    'use strict';

    function init(panel) {
        if (panel.dataset.bound === '1') return;
        panel.dataset.bound = '1';

        const mode = panel.dataset.mode || 'registration';
        const endpoint = panel.dataset.endpoint;
        const explicitSessionId = panel.dataset.sessionId || null;
        const submissionId = panel.dataset.submissionId
            ? Number(panel.dataset.submissionId)
            : null;

        // Scope the per-browser session id by submission when one is bound to
        // the panel (interview mode). Without this every interview in the same
        // browser would reuse the same session id, which leaks the previous
        // submission's transcript into the next submission's chat and bleeds
        // session memory into the Dialogflow agent.
        const storageKey = 'chat_session_id_' + mode
            + (submissionId ? '_' + submissionId : '');
        const list = panel.querySelector('[data-chat-messages]');
        const form = panel.querySelector('[data-chat-form]');
        const input = panel.querySelector('[data-chat-input]');
        const status = panel.querySelector('[data-chat-status]');
        const clearBtn = panel.querySelector('[data-chat-clear]');

        const sessionId = explicitSessionId || (function () {
            let id = localStorage.getItem(storageKey);
            if (!id) {
                id = (crypto.randomUUID && crypto.randomUUID()) || String(Date.now());
                localStorage.setItem(storageKey, id);
            }
            return id;
        })();

        function escape(s) {
            return String(s).replace(/[&<>"']/g, c => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[c]));
        }

        function autoGrow(el) {
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 200) + 'px';
        }

        function avatar() {
            return mode === 'interview' ? 'Q' : 'AI';
        }

        function append(role, content) {
            const wrapper = document.createElement('div');
            wrapper.className = role === 'user' ? 'flex justify-end' : 'flex gap-3';
            const bubble = document.createElement('div');
            if (role === 'user') {
                bubble.className = 'max-w-[85%] rounded-2xl rounded-tr-md bg-indigo-600 px-4 py-2.5 text-sm text-white shadow-sm whitespace-pre-wrap';
            } else {
                bubble.className = 'rounded-2xl rounded-tl-md bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-200 dark:bg-gray-950 dark:text-gray-100 dark:ring-gray-800 whitespace-pre-wrap';
            }
            bubble.innerHTML = escape(content);
            if (role === 'user') {
                wrapper.appendChild(bubble);
            } else {
                const av = document.createElement('div');
                av.className = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-indigo-600 text-xs font-bold text-white shadow-sm';
                av.textContent = avatar();
                wrapper.appendChild(av);
                wrapper.appendChild(bubble);
            }
            list.appendChild(wrapper);
            list.scrollTop = list.scrollHeight;
        }

        async function send(message) {
            append('user', message);
            status.classList.remove('hidden');
            form.querySelector('button[type=submit]').disabled = true;
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]').content;
                const body = { session_id: sessionId, message };
                if (submissionId) body.submission_id = submissionId;

                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify(body),
                });
                const data = await res.json();
                if (!res.ok) {
                    append('assistant', data.message || 'Sorry, something went wrong.');
                } else {
                    append('assistant', data.content || '(no reply)');
                    if (data.session_id && data.session_id !== sessionId) {
                        localStorage.setItem(storageKey, data.session_id);
                    }
                }
            } catch (e) {
                append('assistant', 'Network error. Please try again.');
            } finally {
                status.classList.add('hidden');
                form.querySelector('button[type=submit]').disabled = false;
                input.focus();
                autoGrow(input);
            }
        }

        // Optional: hydrate prior history
        async function loadHistory() {
            try {
                const params = new URLSearchParams();
                if (submissionId) params.set('submission_id', String(submissionId));
                if (mode) params.set('mode', mode);
                const qs = params.toString();
                const res = await fetch('/api/chat/history/' + encodeURIComponent(sessionId)
                    + (qs ? '?' + qs : ''), {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!Array.isArray(data.messages) || data.messages.length === 0) return;
                // Clear default greeting
                list.innerHTML = '';
                for (const m of data.messages) {
                    append(m.role === 'user' ? 'user' : 'assistant', m.content);
                }
            } catch (e) {
                // silent
            }
        }

        input.addEventListener('input', () => autoGrow(input));

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const message = input.value.trim();
            if (!message) return;
            input.value = '';
            autoGrow(input);
            send(message);
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                form.requestSubmit();
            }
        });

        clearBtn.addEventListener('click', () => {
            const id = (crypto.randomUUID && crypto.randomUUID()) || String(Date.now());
            localStorage.setItem(storageKey, id);
            list.innerHTML = '';
            append('assistant', mode === 'interview'
                ? 'New interview session started. Tell me about your experience.'
                : 'New conversation started. How can I help?');
        });

        loadHistory();
    }

    function initAll() {
        document.querySelectorAll('[data-chat-panel]').forEach(init);
    }

    document.addEventListener('DOMContentLoaded', initAll);
    initAll();
})();
