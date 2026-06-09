document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('qa-chat');
    if (!root) {
        return;
    }

    const askUrl = root.dataset.askUrl;
    const startUrl = root.dataset.startUrl;
    const analyzeUrl = root.dataset.analyzeUrl;
    const sessionId = root.dataset.sessionId;

    const form = document.getElementById('qa-form');
    const analyzeBtn = document.getElementById('qa-analyze-intent');
    const intentResultEl = document.getElementById('qa-intent-result');
    const input = document.getElementById('qa-input');
    const submitBtn = document.getElementById('qa-submit');
    const messagesEl = document.getElementById('qa-messages');
    const errorEl = document.getElementById('qa-error');
    const emptyEl = document.getElementById('qa-empty');

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    const appendMessage = (role, text) => {
        if (emptyEl) {
            emptyEl.remove();
        }

        const div = document.createElement('div');
        div.className =
            role === 'user'
                ? 'ml-auto max-w-[85%] rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white'
                : 'mr-auto max-w-[85%] rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-800';
        div.textContent = text;
        messagesEl.appendChild(div);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    };

    const showError = (message) => {
        errorEl.textContent = message;
        errorEl.classList.remove('hidden');
    };

    const hideError = () => {
        errorEl.classList.add('hidden');
        errorEl.textContent = '';
    };

    const postJson = async (url, body = {}) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(body),
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(data.message || 'Request failed.');
        }

        return data;
    };

    const startConversation = async () => {
        if (!startUrl || !emptyEl) {
            return;
        }

        appendMessage('agent', 'Thinking...');

        try {
            const data = await postJson(startUrl);

            const lastBubble = messagesEl.lastElementChild;
            if (lastBubble) {
                lastBubble.remove();
            }

            if (data.started && data.message) {
                appendMessage('agent', data.message);
            }
        } catch {
            if (emptyEl) {
                emptyEl.textContent = 'Could not start the conversation. Type a message and try again.';
            } else {
                showError('Could not start the conversation. Type a message and try again.');
            }
        }
    };

    if (analyzeBtn && analyzeUrl && sessionId) {
        analyzeBtn.addEventListener('click', async () => {
            hideError();
            analyzeBtn.disabled = true;
            if (intentResultEl) {
                intentResultEl.classList.remove('hidden');
                intentResultEl.textContent = 'Analyzing intent with Gemini...';
            }

            try {
                const data = await postJson(analyzeUrl, { session_id: sessionId });

                if (intentResultEl) {
                    const summary = (data.overall_summary || '').trim();
                    const purpose = (data.visit_purpose || '').trim();
                    intentResultEl.textContent = summary || purpose || 'Intent analysis completed.';
                    intentResultEl.title = JSON.stringify(data, null, 2);
                }
            } catch (err) {
                if (intentResultEl) {
                    intentResultEl.classList.add('hidden');
                    intentResultEl.textContent = '';
                }
                showError(err.message || 'Intent analysis failed.');
            } finally {
                analyzeBtn.disabled = false;
            }
        });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideError();

        const question = input.value.trim();
        if (!question) {
            return;
        }

        appendMessage('user', question);
        input.value = '';
        input.disabled = true;
        submitBtn.disabled = true;

        try {
            const data = await postJson(askUrl, { question });

            const reply = (data.answer || '').trim();
            if (reply) {
                appendMessage('agent', reply);
            } else {
                showError('No answer received. Please try again.');
            }
        } catch (err) {
            showError(err.message || 'Network error. Please try again.');
        } finally {
            input.disabled = false;
            submitBtn.disabled = false;
            input.focus();
        }
    });

    startConversation();
});
