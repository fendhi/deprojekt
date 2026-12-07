</main>
<footer class="site-footer">
    <div class="footer-top">
        <div><a class="brand brand-footer" href="<?= e(url()) ?>"><img class="brand-logo" src="<?= e(url('assets/images/logo.PNG')) ?>" alt=""><span>DE<span class="brand-light">PROJEKT</span></span></a><p>Dirancang untuk setiap putaran. Perlengkapan pilihan bagi skater yang terus bergerak.</p></div>
        <div><strong>Jelajahi</strong><a href="<?= e(url('shop')) ?>">Katalog</a><a href="<?= e(url('membership')) ?>">Membership</a><a href="<?= e(url('blog')) ?>">Jurnal</a></div>
        <div><strong>Bantuan</strong><a href="<?= e(url('about')) ?>">Tentang kami</a><a href="mailto:halo@deprojekt.com">Hubungi kami</a><span>Senin–Sabtu, 09.00–17.00 WIB</span></div>
        <div><strong>Ikuti perjalanan</strong><span>@deprojekt.skate</span><span>Indonesia</span></div>
    </div>
    <div class="footer-bottom"><span>© <?= format_site_datetime(gmdate('Y-m-d H:i:s'), 'Y') ?> Deprojekt. Dibuat untuk bergerak.</span><span>Privasi &nbsp; · &nbsp; Syarat layanan</span></div>
</footer>
<?php if ($showWebchat): ?>
<div class="webchat-widget">
    <div class="cs-actions" id="cs-actions" aria-hidden="true" inert>
        <button class="cs-action cs-chat-action" type="button" aria-controls="edge-chat" aria-expanded="false" aria-label="Buka Deprojekt Assistant">
            <span class="cs-action-label">Deprojekt Assistant</span>
            <span class="cs-action-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-5.5a8.5 8.5 0 1 1 18.5-5Z"></path><path d="M7.5 10h9M7.5 14h6"></path></svg>
            </span>
        </button>
        <a class="cs-action cs-whatsapp-action" href="https://wa.me/62819807990" target="_blank" rel="noopener noreferrer" aria-label="Hubungi Admin lewat WhatsApp">
            <span class="cs-action-label">Admin WhatsApp</span>
            <span class="cs-action-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.6a8.5 8.5 0 0 1-12.4 7.5L3 20l.9-4.8a8.5 8.5 0 1 1 16.6-3.6Z"></path><path d="M8.1 7.7c.3-.5.6-.5.9-.5h.6c.2 0 .4.1.5.4l.9 2c.1.3.1.5-.1.7l-.7.8c-.2.2-.2.4 0 .7.7 1.2 1.7 2.1 2.9 2.7.3.2.5.2.7-.1l.9-1c.2-.2.4-.2.7-.1l1.8.9c.3.1.4.3.4.5-.1.7-.4 1.3-.9 1.7-.5.4-1.3.7-2.3.4-1.6-.3-3-1.2-4.3-2.3-1.2-1-2.2-2.4-2.7-3.8-.4-1.4-.3-2.4.2-3Z"></path></svg>
            </span>
        </a>
    </div>
    <button class="cs-toggle" type="button" aria-controls="cs-actions edge-chat" aria-expanded="false" aria-label="Buka layanan pelanggan">
        <svg class="cs-toggle-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 0 1 18 0"></path><path d="M3 12h3v7H5a2 2 0 0 1-2-2v-5Z"></path><path d="M18 12h3v5a2 2 0 0 1-2 2h-1v-7Z"></path><path d="M18 19a3 3 0 0 1-3 3h-2"></path></svg>
        <svg class="cs-toggle-close" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"></path></svg>
    </button>
    <div id="edge-chat" class="edge-chat" role="region" aria-label="Chat Deprojekt" aria-hidden="true" inert></div>
</div>
<link rel="stylesheet" href="https://vdk-viber-runtime-prod.bot.botpress.host/edge/webchat.css">
<script src="https://vdk-viber-runtime-prod.bot.botpress.host/edge/webchat.js"></script>
<script>
const webchatWidget = document.querySelector(".webchat-widget");
const supportToggle = document.querySelector(".cs-toggle");
const supportActions = document.querySelector(".cs-actions");
const chatAction = document.querySelector(".cs-chat-action");
const whatsappAction = document.querySelector(".cs-whatsapp-action");
const webchatTarget = document.getElementById("edge-chat");

const setChatOpen = (isOpen) => {
    webchatWidget?.classList.toggle("is-chat-open", isOpen);
    chatAction?.setAttribute("aria-expanded", String(isOpen));
    chatAction?.setAttribute("aria-label", isOpen ? "Tutup Deprojekt Assistant" : "Buka Deprojekt Assistant");
    webchatTarget?.setAttribute("aria-hidden", String(!isOpen));
    webchatTarget?.toggleAttribute("inert", !isOpen);
};

const setActionsOpen = (isOpen) => {
    webchatWidget?.classList.toggle("is-menu-open", isOpen);
    supportActions?.setAttribute("aria-hidden", String(!isOpen));
    supportActions?.toggleAttribute("inert", !isOpen);
};

supportToggle?.addEventListener("click", () => {
    if (webchatWidget?.classList.contains("is-chat-open")) {
        setChatOpen(false);
        setActionsOpen(false);
        supportToggle.setAttribute("aria-expanded", "false");
        supportToggle.setAttribute("aria-label", "Buka layanan pelanggan");
        return;
    }

    const isOpen = !webchatWidget?.classList.contains("is-menu-open");
    setActionsOpen(isOpen);
    supportToggle.setAttribute("aria-expanded", String(isOpen));
    supportToggle.setAttribute("aria-label", isOpen ? "Tutup layanan pelanggan" : "Buka layanan pelanggan");
});

chatAction?.addEventListener("click", () => {
    setChatOpen(true);
    setActionsOpen(false);
    supportToggle?.setAttribute("aria-expanded", "true");
    supportToggle?.setAttribute("aria-label", "Tutup chat Deprojekt");
});

whatsappAction?.addEventListener("click", () => {
    setActionsOpen(false);
    supportToggle?.setAttribute("aria-expanded", "false");
    supportToggle?.setAttribute("aria-label", "Buka layanan pelanggan");
});

fetch("https://vdk-viber-runtime-prod.bot.botpress.host/edge/bots/4d0423c1-87c0-4e63-a4f1-8f15acb7d517/config")
    .then((res) => {
        if (!res.ok) {
            throw new Error(`Botpress configuration request failed (${res.status}).`);
        }
        return res.json();
    })
    .then(({ webchat }) =>
        VdkEdgeWebchat.mount({
            ...webchat,
            mode: "embed",
            baseUrl: "https://vdk-viber-runtime-prod.bot.botpress.host",
            botId: "4d0423c1-87c0-4e63-a4f1-8f15acb7d517",
            target: webchatTarget,
        })
    )
    .catch((error) => console.error("Botpress webchat initialization failed.", error));
</script>
<?php endif; ?>
</body>
</html>
