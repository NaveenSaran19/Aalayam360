<!-- Storefront Database Chatbot Widget -->
<div id="aalayamChatbotRoot" class="aalayam-chatbot-root">
    <button type="button" id="aalayamChatToggle" class="aalayam-chat-fab" aria-label="Chat with AI" title="Chat with AI" style="position:relative;">
        <i class="fa-solid fa-robot"></i>
        <span style="position:absolute;top:-4px;right:-4px;background:#0f172a;color:#fff;font-size:9px;font-weight:800;padding:2px 5px;border-radius:999px;border:1.5px solid #fff;line-height:1;">AI</span>
    </button>

    <div id="aalayamChatBox" class="aalayam-chat-window" aria-hidden="true">
        <div class="aalayam-chat-header">
            <div style="display:flex;align-items:center;gap:10px;">
                <span class="aalayam-chat-avatar"><i class="fa-solid fa-robot"></i></span>
                <div>
                    <div style="font-weight:700;font-size:14px;line-height:1.2;">Aalayam360 Assistant</div>
                    <div style="font-size:11px;opacity:0.9;">Live Catalog &amp; Order Support</div>
                </div>
            </div>
            <button type="button" id="aalayamChatClose" class="aalayam-chat-close" aria-label="Close Chat">&times;</button>
        </div>

        <div id="aalayamChatMessages" class="aalayam-chat-messages">
            <div class="chat-msg bot">
                <div class="chat-bubble">
                    Vanakkam! Ask me about any saree, price, shipping charges, or enter your Order Number (e.g. ST-...) to track your order.
                </div>
                <div class="chat-suggestions">
                    <button type="button" class="chat-chip" onclick="sendAalayamChat('Silk Sarees')">Silk Sarees</button>
                    <button type="button" class="chat-chip" onclick="sendAalayamChat('Cotton Sarees')">Cotton Sarees</button>
                    <button type="button" class="chat-chip" onclick="sendAalayamChat('Shipping Charges')">Shipping Charges</button>
                    <button type="button" class="chat-chip" onclick="sendAalayamChat('Track Order')">Track Order</button>
                </div>
            </div>
        </div>

        <form id="aalayamChatForm" class="aalayam-chat-input-row" onsubmit="handleAalayamChatSubmit(event)">
            <input type="text" id="aalayamChatInput" class="aalayam-chat-input" placeholder="Ask about sarees, prices, order #..." autocomplete="off">
            <button type="submit" class="aalayam-chat-send" aria-label="Send message">
                <i class="fa-solid fa-paper-plane"></i>
            </button>
        </form>
    </div>
</div>

<style>
.aalayam-chatbot-root {
    position: fixed;
    right: 20px;
    bottom: 144px;
    z-index: 99990;
    font-family: 'Outfit', 'Inter', -apple-system, sans-serif;
}
.aalayam-chat-fab {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    border: none;
    background: linear-gradient(135deg, #ec4899 0%, #be185d 100%);
    color: #fff;
    font-size: 22px;
    cursor: pointer;
    box-shadow: 0 8px 24px rgba(236, 72, 153, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.aalayam-chat-fab:hover {
    transform: translateY(-2px) scale(1.04);
    box-shadow: 0 12px 28px rgba(236, 72, 153, 0.5);
}
.aalayam-chat-window {
    display: none;
    position: fixed;
    right: 20px;
    bottom: 208px;
    width: 350px;
    max-width: calc(100vw - 24px);
    height: 440px;
    max-height: calc(100vh - 230px);
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #fbcfe8;
    box-shadow: 0 18px 45px rgba(15, 23, 42, 0.22);
    flex-direction: column;
    overflow: hidden;
    z-index: 99991;
}
.aalayam-chat-window.open {
    display: flex;
}
.aalayam-chat-header {
    background: linear-gradient(135deg, #ec4899 0%, #be185d 100%);
    color: #fff;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.aalayam-chat-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
}
.aalayam-chat-close {
    background: transparent;
    border: none;
    color: #fff;
    font-size: 24px;
    line-height: 1;
    cursor: pointer;
    padding: 0 4px;
}
.aalayam-chat-messages {
    flex: 1;
    padding: 14px;
    overflow-y: auto;
    background: #fff9fc;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.chat-msg {
    display: flex;
    flex-direction: column;
    gap: 6px;
    max-width: 88%;
}
.chat-msg.user {
    align-self: flex-end;
    align-items: flex-end;
}
.chat-msg.bot {
    align-self: flex-start;
    align-items: flex-start;
}
.chat-bubble {
    padding: 10px 13px;
    border-radius: 14px;
    font-size: 13px;
    line-height: 1.45;
    word-break: break-word;
}
.chat-msg.user .chat-bubble {
    background: #ec4899;
    color: #fff;
    border-bottom-right-radius: 4px;
}
.chat-msg.bot .chat-bubble {
    background: #ffffff;
    color: #1e293b;
    border: 1px solid #f1f5f9;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    border-bottom-left-radius: 4px;
}
.chat-products-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
    width: 100%;
}
.chat-product-card {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px;
    background: #fff;
    border: 1px solid #fbcfe8;
    border-radius: 10px;
    text-decoration: none;
    color: #0f172a;
    transition: transform 0.15s ease, border-color 0.15s ease;
}
.chat-product-card:hover {
    transform: translateY(-1px);
    border-color: #ec4899;
}
.chat-product-card img {
    width: 46px;
    height: 46px;
    border-radius: 6px;
    object-fit: cover;
    flex-shrink: 0;
}
.chat-suggestions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.chat-chip {
    background: #fdf2f8;
    color: #be185d;
    border: 1px solid #fbcfe8;
    border-radius: 999px;
    padding: 5px 10px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
}
.chat-chip:hover {
    background: #ec4899;
    color: #fff;
    border-color: #ec4899;
}
.aalayam-chat-input-row {
    display: flex;
    gap: 8px;
    padding: 10px 12px;
    border-top: 1px solid #f1f5f9;
    background: #fff;
}
.aalayam-chat-input {
    flex: 1;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    padding: 8px 14px;
    font-size: 13px;
    outline: none;
}
.aalayam-chat-input:focus {
    border-color: #ec4899;
}
.aalayam-chat-send {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: none;
    background: #ec4899;
    color: #fff;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
@media (max-width: 768px) {
    .aalayam-chatbot-root {
        right: 12px;
        bottom: 124px;
    }
    .aalayam-chat-fab {
        width: 44px;
        height: 44px;
        font-size: 18px;
    }
    .aalayam-chat-window {
        right: 12px;
        bottom: 178px;
        width: calc(100vw - 24px);
        max-height: calc(100vh - 195px);
    }
}
</style>

<script>
(function() {
    var toggleBtn = document.getElementById('aalayamChatToggle');
    var closeBtn = document.getElementById('aalayamChatClose');
    var chatBox = document.getElementById('aalayamChatBox');
    var msgBox = document.getElementById('aalayamChatMessages');
    var inputEl = document.getElementById('aalayamChatInput');

    if (toggleBtn && chatBox) {
        toggleBtn.addEventListener('click', function() {
            var open = chatBox.classList.toggle('open');
            chatBox.setAttribute('aria-hidden', open ? 'false' : 'true');
            if (open && inputEl) inputEl.focus();
        });
    }
    if (closeBtn && chatBox) {
        closeBtn.addEventListener('click', function() {
            chatBox.classList.remove('open');
            chatBox.setAttribute('aria-hidden', 'true');
        });
    }

    function escHtml(s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function formatReplyText(s) {
        return escHtml(s).replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    }

    function appendMessage(role, htmlContent) {
        if (!msgBox) return null;
        var wrap = document.createElement('div');
        wrap.className = 'chat-msg ' + role;
        wrap.innerHTML = htmlContent;
        msgBox.appendChild(wrap);
        msgBox.scrollTop = msgBox.scrollHeight;
        return wrap;
    }

    window.sendAalayamChat = function(text) {
        var msg = String(text || '').trim();
        if (!msg) return;
        appendMessage('user', '<div class="chat-bubble">' + escHtml(msg) + '</div>');
        var typing = appendMessage('bot', '<div class="chat-bubble" style="color:#64748b;">Checking live store data...</div>');

        fetch('<?= base_url('api/chatbot') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: msg })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (typing) typing.remove();
            var html = '<div class="chat-bubble">' + formatReplyText(data.reply || 'Here is what I found:') + '</div>';

            if (Array.isArray(data.products) && data.products.length > 0) {
                html += '<div class="chat-products-list">';
                data.products.forEach(function(p) {
                    html += '<a href="' + escHtml(p.url) + '" class="chat-product-card">' +
                        '<img src="' + escHtml(p.image) + '" onerror="this.src=\'<?= base_url('assets/images/placeholder.jpg') ?>\';" alt="">' +
                        '<div style="min-width:0;flex:1;">' +
                            '<div style="font-weight:700;font-size:12.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + escHtml(p.name) + '</div>' +
                            '<div style="font-size:12px;color:#ec4899;font-weight:700;">₹' + Number(p.price).toFixed(2) +
                            (p.stock > 0 ? ' <span style="color:#16a34a;font-weight:600;">• In Stock</span>' : ' <span style="color:#dc2626;">• Out of Stock</span>') +
                            '</div>' +
                        '</div>' +
                    '</a>';
                });
                html += '</div>';
            }

            if ((Array.isArray(data.links) && data.links.length > 0) || (Array.isArray(data.suggestions) && data.suggestions.length > 0)) {
                html += '<div class="chat-suggestions">';
                (data.links || []).forEach(function(lk) {
                    var target = /^https?:\/\//i.test(lk.url) ? ' target="_blank"' : '';
                    html += '<a href="' + escHtml(lk.url) + '"' + target + ' class="chat-chip">' + escHtml(lk.label) + ' &rarr;</a>';
                });
                (data.suggestions || []).forEach(function(sg) {
                    html += '<button type="button" class="chat-chip" onclick="sendAalayamChat(\'' + escHtml(sg).replace(/'/g, "\\'") + '\')">' + escHtml(sg) + '</button>';
                });
                html += '</div>';
            }

            appendMessage('bot', html);
        })
        .catch(function() {
            if (typing) typing.remove();
            appendMessage('bot', '<div class="chat-bubble">Unable to reach assistant right now. Please try again.</div>');
        });
    };

    window.handleAalayamChatSubmit = function(e) {
        e.preventDefault();
        if (!inputEl) return;
        var val = inputEl.value.trim();
        if (!val) return;
        inputEl.value = '';
        window.sendAalayamChat(val);
    };
})();
</script>
