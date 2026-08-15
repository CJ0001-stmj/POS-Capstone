// Clickable cards/panels — click or Enter/Space jumps to data-href page
document.querySelectorAll('.clickable-card').forEach((card) => {
    const go = () => {
        const href = card.dataset.href;
        if (href) window.location.href = href;
    };
    card.addEventListener('click', go);
    card.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            go();
        }
    });
});

// Restock batch card collapsible toggle — "Your restock requests" panel.
document.querySelectorAll('.restock-batch-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
        const items = btn.nextElementSibling;
        if (items) items.classList.toggle('collapsed');
        btn.classList.toggle('collapsed');
    });
});

// Notification bell — now owned by the shared notif-bell.js (loaded
// alongside notif-bell.php's include), so this page's copy is gone.

// Update current date and time
function updateDateTime() {
    const now = new Date();
    const options = {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    
    document.getElementById('current-date').textContent = now.toLocaleDateString('en-PH', options);
}

// Calculate profit margin
function calculateMargin(sales, profit) {
    if (!sales || sales === 0) return '0%';
    const margin = (profit / sales) * 100;
    return margin.toFixed(1) + '%';
}

// Render the sales & profit line chart using the data the PHP page
// embeds on window.SALES_CHART_DATA (see dashboard.php)
function renderSalesChart() {
    const canvas = document.getElementById('salesChart');
    const data = window.SALES_CHART_DATA;
    if (!canvas) return;
    if (!data) {
        console.error('Sales chart: window.SALES_CHART_DATA is missing.');
        return;
    }
    if (typeof Chart === 'undefined') {
        console.error('Sales chart: Chart.js did not load (check the CDN <script> tag/URL and your network connection).');
        const wrap = canvas.closest('.chart-wrap');
        if (wrap) {
            wrap.innerHTML = '<p style="color:var(--ram-muted); font-size:0.85rem; margin:0;">Chart library failed to load — check your internet connection or the Chart.js script tag.</p>';
        }
        return;
    }

    const styles = getComputedStyle(document.documentElement);
    const red = styles.getPropertyValue('--ram-red').trim() || '#750b1d';
    const yellow = styles.getPropertyValue('--ram-yellow').trim() || '#f9e076';
    const muted = styles.getPropertyValue('--ram-muted').trim() || '#8a7a5c';

    new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Sales',
                    data: data.sales,
                    borderColor: red,
                    backgroundColor: red + '22',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointBackgroundColor: red,
                },
                {
                    label: 'Profit',
                    data: data.profit,
                    borderColor: '#b8790b',
                    backgroundColor: yellow + '33',
                    borderDash: [6, 3],
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointStyle: 'rectRot',
                    pointBackgroundColor: '#b8790b',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ₱${ctx.parsed.y.toLocaleString()}`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: muted,
                        callback: (value) => '₱' + value.toLocaleString()
                    },
                    grid: { color: 'rgba(117,11,29,0.08)' }
                },
                x: {
                    ticks: { color: muted },
                    grid: { display: false }
                }
            }
        }
    });
}

// Cashier active status — refresh every 30s so the panel reflects who's
// really active right now (see cashier-status-lib.php), not just a
// snapshot from when the page first loaded.
function escapeHtmlDash(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

async function refreshCashierStatus() {
    const list = document.getElementById('cashierStatusList');
    const card = document.getElementById('cashierStatusCard');
    if (!card) return; // panel not on this page (or cashier viewing dashboard-cashier.php)

    try {
        const res = await fetch('cashier-status.php', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (!data.ok) return;

        if (data.cashiers.length === 0) {
            card.querySelector('.cashier-list')?.remove();
            if (!card.querySelector('.empty-note')) {
                card.insertAdjacentHTML('beforeend', '<p class="empty-note" id="cashierStatusEmpty">No staff logins recorded yet.</p>');
            }
            return;
        }

        const html = data.cashiers.map(c => `
            <li>
                <span class="cashier-avatar">${escapeHtmlDash(c.name.charAt(0).toUpperCase())}</span>
                <div class="cashier-info">
                    <strong>${escapeHtmlDash(c.name)}</strong>
                    <span>${escapeHtmlDash(c.role)}</span>
                </div>
                <div class="cashier-status">
                    <span class="status-dot status-${c.status}"></span>
                    <span class="status-text">${escapeHtmlDash(c.status.charAt(0).toUpperCase() + c.status.slice(1))}</span>
                    <small>${escapeHtmlDash(c.note)}</small>
                </div>
            </li>
        `).join('');

        if (list) {
            list.innerHTML = html;
        } else {
            document.getElementById('cashierStatusEmpty')?.remove();
            card.insertAdjacentHTML('beforeend', `<ul class="cashier-list" id="cashierStatusList">${html}</ul>`);
        }
    } catch (err) {
        console.error('Cashier status refresh failed:', err);
    }
}
setInterval(refreshCashierStatus, 30000);

// Update profit margins on load
document.addEventListener('DOMContentLoaded', () => {
    updateDateTime();
    renderSalesChart();
    
    // Update margin for today
    const todaySales = parseFloat(
        document.querySelector('.today-card .stat-value').textContent.replace(/[₱,]/g, '')
    );
    const todayProfit = parseFloat(
        document.querySelector('.profit-card .stat-value').textContent.replace(/[₱,]/g, '')
    );
    document.getElementById('profit-margin').textContent = calculateMargin(todaySales, todayProfit) + ' margin';
    
    // Update margin for month
    const monthSales = parseFloat(
        document.querySelector('.month-card .stat-value').textContent.replace(/[₱,]/g, '')
    );
    const monthProfit = parseFloat(
        document.querySelector('.month-profit-card .stat-value').textContent.replace(/[₱,]/g, '')
    );
    document.getElementById('month-margin').textContent = calculateMargin(monthSales, monthProfit) + ' margin';
    
    // Update time every minute
    setInterval(updateDateTime, 60000);
});

// Quick action handlers
document.querySelectorAll('.action-btn').forEach((btn, index) => {
    btn.addEventListener('click', () => {
        switch(index) {
            case 0: // Export
                exportToCSV();
                break;
            case 1: // Print
                window.print();
                break;
            case 2: // Settings
                alert('Settings coming soon!');
                break;
        }
    });
});

// Export sales data to CSV
function exportToCSV() {
    const table = document.querySelector('.transactions-table');
    if (!table) return;
    let csv = 'Transaction ID,Date & Time,Items,Total Amount,Profit\n';
    
    table.querySelectorAll('tbody tr:not(.empty-row)').forEach(row => {
        const cells = row.querySelectorAll('td');
        const transId = cells[0].textContent.trim();
        const date = cells[1].textContent.trim();
        const items = cells[2].textContent.trim();
        const amount = cells[3].textContent.trim();
        const profit = cells[4].textContent.trim();
        
        csv += `"${transId}","${date}","${items}","${amount}","${profit}"\n`;
    });
    
    const element = document.createElement('a');
    element.setAttribute('href', 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv));
    element.setAttribute('download', `sales_export_${new Date().toISOString().split('T')[0]}.csv`);
    element.style.display = 'none';
    document.body.appendChild(element);
    element.click();
    document.body.removeChild(element);
}

// Early out requests — show popup notification if admin/manager viewing dashboard
async function checkEarlyOutRequests() {
    try {
        const res = await fetch('/early-out-requests-check.php', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (!data.ok || data.count === 0) return;

        showEarlyOutNotification(data.count, data.requests);
    } catch (err) {
        console.error('Early out check failed:', err);
    }
}

function showEarlyOutNotification(count, requests) {
    const notif = document.createElement('div');
    notif.className = 'early-out-notif-popup';
    notif.innerHTML = `
        <div class="notif-content">
            <div class="notif-header">
                <i class="fa-solid fa-clock" style="color:#f39c12;"></i>
                <strong>${count} Early Out Request${count !== 1 ? 's' : ''}</strong>
                <button class="notif-close" onclick="this.closest('.early-out-notif-popup').remove()">&times;</button>
            </div>
            <ul class="notif-list">
                ${requests.slice(0, 3).map(r => `
                    <li>
                        <strong>${escapeHtmlDash(r.full_name || r.email.split('@')[0])}</strong> — 
                        Shift ends ${escapeHtmlDash(r.scheduled_end)} 
                        <small>(${escapeHtmlDash(r.reason.substring(0, 40))}${r.reason.length > 40 ? '...' : ''})</small>
                    </li>
                `).join('')}
            </ul>
            ${count > 3 ? `<p style="margin:8px 0 0 0; font-size:0.85rem; color:#7f8c8d;">+${count - 3} more</p>` : ''}
            <a href="/early-out-requests.php" class="notif-action-btn">Review Requests →</a>
        </div>
    `;
    document.body.appendChild(notif);
    setTimeout(() => {
        notif.classList.add('show');
    }, 100);
    setTimeout(() => {
        notif.classList.remove('show');
        setTimeout(() => notif.remove(), 300);
    }, 6000);
}

// Add some animation to stat cards on load
document.addEventListener('DOMContentLoaded', () => {
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Check for early out requests (admin/manager only)
    checkEarlyOutRequests();
});