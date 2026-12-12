document.addEventListener('DOMContentLoaded', () => {
    // Footer newsletter form (no back end yet: just thank the visitor)
    document.querySelectorAll('.newsletter-form').forEach(f => {
        f.addEventListener('submit', (e) => {
            e.preventDefault();
            alert(f.dataset.thanks || 'Thank you for subscribing!');
            f.reset();
        });
    });

    const toggle = document.getElementById('assistantToggle');
    const panel = document.getElementById('assistantPanel');
    const closeBtn = document.getElementById('assistantClose');
    const form = document.getElementById('assistantForm');
    const input = document.getElementById('assistantInput');
    const messages = document.getElementById('assistantMessages');
    const chips = document.querySelectorAll('.chip-btn');

    if (!toggle || !panel) return;

    toggle.addEventListener('click', () => {
        panel.hidden = !panel.hidden;
        if (!panel.hidden) input.focus();
    });

    closeBtn.addEventListener('click', () => {
        panel.hidden = true;
    });

    async function sendChatMessage(text) {
        if (!text) return;

        const userBubble = document.createElement('div');
        userBubble.className = 'msg-user';
        userBubble.textContent = text;
        messages.appendChild(userBubble);
        messages.scrollTop = messages.scrollHeight;

        const botBubble = document.createElement('div');
        botBubble.className = 'msg-bot';
        botBubble.textContent = 'Typing...';
        messages.appendChild(botBubble);
        messages.scrollTop = messages.scrollHeight;

        try {
            const res = await fetch('/chatbot.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: text })
            });
            const data = await res.json();
            botBubble.textContent = data.reply;

            if (Array.isArray(data.products) && data.products.length > 0) {
                const strip = document.createElement('div');
                strip.className = 'chat-product-strip';
                data.products.forEach(p => {
                    const card = document.createElement('a');
                    card.className = 'chat-mini-card';
                    card.href = `/product.php?slug=${encodeURIComponent(p.slug)}`;
                    // Built with textContent, so product text can never inject HTML
                    const img = document.createElement('img');
                    img.src = p.image_url;
                    img.alt = '';
                    const label = document.createElement('div');
                    label.append(String(p.name), document.createElement('br'), '₹' + String(p.price));
                    card.append(img, label);
                    strip.appendChild(card);
                });
                botBubble.appendChild(strip);
            }
            messages.scrollTop = messages.scrollHeight;
        } catch (err) {
            botBubble.textContent = 'Our concierge is temporarily offline. Please visit our Contact page.';
        }
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = input.value.trim();
        input.value = '';
        sendChatMessage(text);
    });

    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            sendChatMessage(chip.dataset.prompt);
        });
    });
});
