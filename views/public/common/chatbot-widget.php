<?php
$title = html_escape(get_option('archive_chatbot_title') ?: 'Archive Assistant');
$welcome = html_escape(get_option('archive_chatbot_welcome') ?: 'Hello! Ask me anything about the archive.');
$accent = html_escape(get_option('archive_chatbot_accent_color') ?: '#1e3a8a');
$endpoint = html_escape(url('archive-chatbot/index/ask'));
?>
<div id="archive-chatbot-widget" data-endpoint="<?php echo $endpoint; ?>" style="--chatbot-accent: <?php echo $accent; ?>;">
    <button type="button" id="archive-chatbot-toggle" aria-label="<?php echo $title; ?>"><?php echo $title; ?></button>
    <div id="archive-chatbot-panel" hidden>
        <div class="archive-chatbot-header"><?php echo $title; ?></div>
        <div id="archive-chatbot-messages" class="archive-chatbot-messages">
            <div class="archive-chatbot-msg assistant"><?php echo $welcome; ?></div>
        </div>
        <form id="archive-chatbot-form" class="archive-chatbot-form">
            <input type="text" id="archive-chatbot-input" placeholder="Ask a question / بپرسید..." maxlength="600" required />
            <button type="submit">Send</button>
        </form>
    </div>
</div>
<script>
(function () {
    var root = document.getElementById('archive-chatbot-widget');
    if (!root) return;
    var toggle = document.getElementById('archive-chatbot-toggle');
    var panel = document.getElementById('archive-chatbot-panel');
    var form = document.getElementById('archive-chatbot-form');
    var input = document.getElementById('archive-chatbot-input');
    var messages = document.getElementById('archive-chatbot-messages');
    var history = [];

    toggle.addEventListener('click', function () {
        panel.hidden = !panel.hidden;
        if (!panel.hidden) input.focus();
    });

    function appendMsg(role, text, sources) {
        var el = document.createElement('div');
        el.className = 'archive-chatbot-msg ' + role;
        el.textContent = text;
        if (Array.isArray(sources) && sources.length > 0) {
            var list = document.createElement('ul');
            list.className = 'archive-chatbot-sources';
            sources.forEach(function (src) {
                var li = document.createElement('li');
                var a = document.createElement('a');
                a.href = src.url;
                a.textContent = src.title || src.url;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                li.appendChild(a);
                list.appendChild(li);
            });
            el.appendChild(list);
        }
        messages.appendChild(el);
        messages.scrollTop = messages.scrollHeight;
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var q = input.value.trim();
        if (!q) return;
        appendMsg('user', q);
        input.value = '';
        history.push({ role: 'user', content: q });

        fetch(root.getAttribute('data-endpoint'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ question: q, history: history.slice(-6) })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            var ans = data.answer || data.error || 'No response.';
            appendMsg('assistant', ans, data.sources || []);
            history.push({ role: 'assistant', content: ans });
        })
        .catch(function () {
            appendMsg('assistant', 'Network error while contacting the archive assistant.');
        });
    });
})();
</script>
