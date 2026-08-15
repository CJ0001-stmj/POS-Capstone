// Per-user activity cards on Audit & Access > Overview. Data for every
// card is already server-rendered into window.RAMYUM_USER_ACTIVITY (same
// 25-event merged feed the cards are built from) — the modal just
// re-displays one user's slice of it, no fetch needed.

function escapeHtmlActivity(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

// Mask emails shown in admin-only panels — j***@gmail.com instead of full address.
function maskEmail(email) {
    if (!email || email === 'unknown') return email;
    const [user, domain] = email.split('@');
    if (!domain) return email;
    return user[0] + '***@' + domain;
}

const ACTIVITY_ICONS = {
    login_success: 'fa-right-to-bracket',
    login_failed: 'fa-triangle-exclamation',
    sale: 'fa-cash-register',
    concern: 'fa-inbox',
    order_completed: 'fa-list-check',
    order_cancelled: 'fa-ban',
    reservation_fulfilled: 'fa-clock',
    reservation_cancelled: 'fa-ban',
    restock_requested: 'fa-dolly',
    restock_reviewed: 'fa-magnifying-glass',
    restock_sent_to_supplier: 'fa-truck',
    restock_delivered: 'fa-box-open',
    restock_declined: 'fa-ban',
};

// Generic modal helpers (same convention as user.js): toggle .open on
// the overlay by id. Defined here since user.js isn't loaded on this page.
function openModal(id) { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

function openUserActivityModal(email) {
    const data = window.RAMYUM_USER_ACTIVITY?.[email];
    const title = document.getElementById('userActivityModalTitle');
    const body = document.getElementById('userActivityModalBody');
    if (!title || !body) return;

    title.textContent = email === 'unknown' ? 'Unknown user' : (data?.name || maskEmail(email));

    if (!data || !data.events || !data.events.length) {
        body.innerHTML = '<p class="empty-note">No activity recorded for this user.</p>';
    } else {
        body.innerHTML = `
            <ul style="list-style:none; margin:0; padding:0;">
                ${data.events.map(ev => `
                    <li class="feed-item feed-${ev.type}">
                        <i class="fa-solid ${ACTIVITY_ICONS[ev.type] || 'fa-circle-info'}"></i>
                        <span>${escapeHtmlActivity(ev.label)}</span>
                        <time>${escapeHtmlActivity(ev.time)}</time>
                    </li>
                `).join('')}
            </ul>
        `;
    }
    openModal('userActivityModal');
}

// Close on overlay click (not the inner box) — same pattern as
// .modal-overlay usage elsewhere (see user.js).
document.querySelectorAll('.modal-overlay').forEach(ov => {
    ov.addEventListener('click', e => { if (e.target === ov) ov.classList.remove('open'); });
});

// ---------------------------------------------------------------
// AI threat read panel (#aiThreatCard). Nothing was fetching
// audit-insights.php before — panel just sat on "Scanning login
// activity…" forever. Loads once on page ready, then again on the
// Refresh button (force-bypasses the 5-min server cache).
// ---------------------------------------------------------------
const RISK_CLASS = { low: 'ai-risk-low', medium: 'ai-risk-medium', high: 'ai-risk-high', critical: 'ai-risk-critical' };
const RISK_ICON  = { low: 'fa-circle-check', medium: 'fa-triangle-exclamation', high: 'fa-triangle-exclamation', critical: 'fa-skull-crossbones' };

function renderAiThreat(data) {
    const body = document.getElementById('aiThreatBody');
    const updated = document.getElementById('aiThreatUpdated');
    if (!body) return;

    if (!data || !data.ok) {
        body.innerHTML = `<p class="empty-note">${escapeHtmlActivity(data?.error || 'Could not load the AI threat read.')}</p>`;
        return;
    }

    const ins = data.insights || {};
    const riskClass = RISK_CLASS[ins.overall_risk] || 'ai-risk-low';
    const riskIcon = RISK_ICON[ins.overall_risk] || 'fa-circle-check';
    const staleNote = data.stale ? '<span class="ai-stale-badge"><i class="fa-solid fa-clock-rotate-left"></i> Showing last known read — live scan unavailable</span>' : '';

    let html = `<div class="ai-threat-summary ${riskClass}"><span class="ai-risk-badge ${riskClass}"><i class="fa-solid ${riskIcon}"></i> ${escapeHtmlActivity(ins.overall_risk || 'low')}</span><p>${escapeHtmlActivity(ins.summary || '')}</p></div>${staleNote}`;

    if (ins.flagged_ips?.length) {
        html += '<div class="ai-threat-block"><h4><i class="fa-solid fa-network-wired"></i> Flagged IPs</h4><ul class="ai-threat-list">';
        html += ins.flagged_ips.map(f => `<li><span class="ai-risk-badge ${RISK_CLASS[f.risk] || 'ai-risk-low'}"><i class="fa-solid ${RISK_ICON[f.risk] || 'fa-circle-check'}"></i> ${escapeHtmlActivity(f.risk)}</span> <strong>${escapeHtmlActivity(f.ip)}</strong> — ${escapeHtmlActivity(f.reason)}</li>`).join('');
        html += '</ul></div>';
    }
    if (ins.flagged_accounts?.length) {
        html += '<div class="ai-threat-block"><h4><i class="fa-solid fa-user-shield"></i> Flagged accounts</h4><ul class="ai-threat-list">';
        html += ins.flagged_accounts.map(f => `<li><span class="ai-risk-badge ${RISK_CLASS[f.risk] || 'ai-risk-low'}"><i class="fa-solid ${RISK_ICON[f.risk] || 'fa-circle-check'}"></i> ${escapeHtmlActivity(f.risk)}</span> <strong>${escapeHtmlActivity(maskEmail(f.email))}</strong> — ${escapeHtmlActivity(f.reason)}</li>`).join('');
        html += '</ul></div>';
    }
    if (ins.recommendations?.length) {
        html += '<div class="ai-threat-block"><h4><i class="fa-solid fa-list-check"></i> Recommendations</h4><ul class="ai-recommend-list">';
        html += ins.recommendations.map(r => `<li><i class="fa-solid fa-arrow-right"></i> ${escapeHtmlActivity(r)}</li>`).join('');
        html += '</ul></div>';
    }

    body.innerHTML = html;
    if (updated) updated.textContent = data.generated_at ? `Updated ${data.generated_at}` : '';
}

function loadAiThreat(force = false) {
    const url = 'audit-insights.php' + (force ? '?refresh=1' : '');
    fetch(url)
        .then(res => res.json())
        .then(renderAiThreat)
        .catch(() => renderAiThreat({ ok: false, error: "Couldn't reach the server." }));
}

document.getElementById('aiThreatRefresh')?.addEventListener('click', () => loadAiThreat(true));
if (document.getElementById('aiThreatBody')) {
    loadAiThreat(false);
}