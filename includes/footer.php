</main>

<!-- Floating Art & Craft AI Assistant Widget -->
<div class="assistant-widget" id="assistantWidget">
    <button class="assistant-launcher" id="assistantToggle">
        🎨 Artisan Assistant
    </button>

    <div class="assistant-window" id="assistantPanel" hidden>
        <div class="assistant-header">
            <div class="assistant-title-wrap">
                <span class="assistant-avatar">🎨</span>
                <div>
                    <div class="assistant-title">Artisan &amp; Co. Assistant</div>
                    <div class="assistant-status"><span class="online-dot"></span> Online</div>
                </div>
            </div>
            <button type="button" id="assistantClose" class="assistant-close">&times;</button>
        </div>

        <div class="assistant-body" id="assistantMessages">
            <div class="msg-bot">Hello! Welcome to Artisan &amp; Co.! How can I help you today?</div>
        </div>

        <div class="assistant-chips">
            <button type="button" class="chip-btn" data-prompt="What offers or coupon codes do you have?">Offers</button>
            <button type="button" class="chip-btn" data-prompt="How can I track my order?">Track Order</button>
            <button type="button" class="chip-btn" data-prompt="Show me popular handmade gifts">Handmade Gifts</button>
        </div>

        <form class="assistant-input-bar" id="assistantForm">
            <input type="text" id="assistantInput" placeholder="Type your message..." required autocomplete="off">
            <button type="submit" aria-label="Send">➤</button>
        </form>
    </div>
</div>

<!-- Dark Forest-Green Footer -->
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <div class="brand-lockup footer-brand">
                <span class="brand-palette">🎨</span>
                <div>
                    <div class="brand-name" style="color:#fff;">Artisan <span>&amp;</span> Co.</div>
                    <div class="brand-tagline" style="color:#D6C4A8;">Create • Decorate • Inspire</div>
                </div>
            </div>
            <p class="footer-desc">Curated handmade décor, botanical resin lamps, crochet keepsakes, and DIY craft kits created with love by independent artisans.</p>
        </div>

        <div>
            <h4>Quick Links</h4>
            <ul>
                <li><a href="/index.php">Home</a></li>
                <li><a href="/shop.php">Shop</a></li>
                <li><a href="/about.php">About Us</a></li>
                <li><a href="/contact.php">Contact</a></li>
            </ul>
        </div>

        <div>
            <h4>Customer Care</h4>
            <ul>
                <li><a href="/account.php">Shipping Policy</a></li>
                <li><a href="/contact.php">Returns &amp; Refunds</a></li>
                <li><a href="/shop.php">FAQs</a></li>
                <li><a href="/account.php">Track Order</a></li>
            </ul>
        </div>

        <div>
            <h4>Subscribe to Our Newsletter</h4>
            <p class="footer-desc" style="margin-bottom:12px;">Get 10% off your first handcrafted order and early access to new studio drops.</p>
            <form class="newsletter-form" onsubmit="event.preventDefault(); alert('Thank you for subscribing! Use code ART10 at checkout.'); this.reset();">
                <input type="email" placeholder="Your email address" required>
                <button type="submit">Subscribe</button>
            </form>
        </div>
    </div>
    <div class="container footer-bottom">
        &copy; <?= date('Y') ?> Artisan &amp; Co. All rights reserved.
    </div>
</footer>

<script src="/assets/js/app.js"></script>
</body>
</html>
