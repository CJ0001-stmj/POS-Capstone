<?php
/**
 * AI Chatbot widget — floating button + panel, backed by ai-chatbot.php.
 * Include this once, right before </body>, on any admin/manager page:
 *
 *     <?php include __DIR__ . '/ai-chatbot-widget.php'; ?>
 *
 * (adjust the relative path from subfolders, e.g. '/../ai-chatbot-widget.php')
 *
 * Expects $userRole to already be in scope (every page here sets it the
 * same way: $_SESSION['user_role'] ?? 'cashier'). Cashiers never get the
 * markup at all — matches ai-chatbot.php's own admin/manager-only guard,
 * so this isn't just cosmetic, it's the same access boundary duplicated
 * on the front end for free.
 */
$__aiChatRole = $userRole ?? ($_SESSION['user_role'] ?? 'cashier');
if (in_array($__aiChatRole, ['admin', 'manager'], true)):
?>
<button type="button" class="ai-chat-toggle" id="aiChatToggle" title="Ask the AI assistant">
    <i class="fa-solid fa-comment-dots"></i>
</button>
<div class="ai-chat-panel" id="aiChatPanel">
    <div class="ai-chat-head">
        <strong><i class="fa-solid fa-wand-magic-sparkles"></i> Ask about your store</strong>
        <button type="button" class="ai-chat-close" id="aiChatClose"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="ai-chat-messages" id="aiChatMessages"></div>
    <form class="ai-chat-form" id="aiChatForm">
        <input type="text" id="aiChatInput" placeholder="e.g. how's today's sales?" autocomplete="off">
        <button type="submit" id="aiChatSend"><i class="fa-solid fa-paper-plane"></i></button>
    </form>
</div>
<script src="/ai-chatbot.js"></script>
<?php endif; ?>
