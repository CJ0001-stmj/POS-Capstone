// AI Dashboard page — pulls product status / sales performance / trend /
// forecast from gemini-insights.php (server calls Gemini 3.5 Flash; the
// API key never touches the browser). Renders tables + charts.
//
// Two kinds of numbers on this page:
// - data.sales_trend / data.category_performance: real DB numbers,
//   charted as-is (no AI in the loop).
// - insights.*: Gemini's read/summary/forecast on top of that data.

let salesTrendChartInstance = null;
let categoryChartInstance = null;
let forecastChartInstance = null;
let lastInsightsData = null;
let categoryPerformanceData = null;
let activeCategoryPeriod = 'month';

function escapeHtmlAi(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

function statusClassAi(status) {
    const s = (status || '').toLowerCase();
    if (s.includes('low stock') || s.includes('risk')) return 'ai-status-warn';
    if (s.includes('best') || s.includes('top') || s.includes('rising')) return 'ai-status-good';
    if (s.includes('slow') || s.includes('down')) return 'ai-status-down';
    return 'ai-status-flat';
}

function productPerformanceTable(rows) {
    if (!rows || !rows.length) {
        return '<p class="empty-note">No product data yet.</p>';
    }
    const body = rows.map(r => `
        <tr>
            <td>${escapeHtmlAi(r.product)}</td>
            <td><span class="ai-status-badge ${statusClassAi(r.status)}">${escapeHtmlAi(r.status)}</span></td>
            <td>${escapeHtmlAi(r.note)}</td>
        </tr>
    `).join('');
    return `
        <table class="ai-table">
            <thead><tr><th>Product</th><th>Status</th><th>Note</th></tr></thead>
            <tbody>${body}</tbody>
        </table>
    `;
}

function metricsTable(metrics) {
    if (!metrics || !metrics.length) return '';
    const rows = metrics.map(m => `
        <tr><td>${escapeHtmlAi(m.label)}</td><td class="ai-metric-value">${escapeHtmlAi(m.value)}</td></tr>
    `).join('');
    return `<table class="ai-table ai-metrics-table"><tbody>${rows}</tbody></table>`;
}

function successRateClassAi(rate) {
    if (rate >= 80) return 'ai-rate-high';
    if (rate >= 60) return 'ai-rate-mid';
    return 'ai-rate-low';
}

function recommendationsList(items) {
    if (!items || !items.length) {
        return '<p class="empty-note">No recommendations yet.</p>';
    }

    // Backward-compatible: a stale 15-min cache file from before this
    // schema change may still hand back plain strings for a bit.
    const cards = items.map(r => {
        if (typeof r === 'string') {
            return `<li class="ai-recommend-card"><p class="ai-recommend-detail">${escapeHtmlAi(r)}</p></li>`;
        }

        const rate = Math.max(0, Math.min(100, Math.round(Number(r.success_rate) || 0)));
        const rateClass = successRateClassAi(rate);

        return `
            <li class="ai-recommend-card">
                <div class="ai-recommend-head">
                    <strong class="ai-recommend-title">${escapeHtmlAi(r.title || 'Recommendation')}</strong>
                    ${r.effort ? `<span class="ai-effort-badge ai-effort-${escapeHtmlAi((r.effort || '').toLowerCase())}">${escapeHtmlAi(r.effort)} effort</span>` : ''}
                </div>
                ${r.detail ? `<p class="ai-recommend-detail">${escapeHtmlAi(r.detail)}</p>` : ''}
                <div class="ai-recommend-foot">
                    ${r.expected_impact ? `<span class="ai-recommend-impact"><i class="fa-solid fa-arrow-trend-up"></i> ${escapeHtmlAi(r.expected_impact)}</span>` : ''}
                    <span class="ai-success-rate ${rateClass}" title="Estimated reliability if you try this, based on how strong the underlying data is">
                        <span class="ai-success-bar"><span class="ai-success-fill" style="width:${rate}%"></span></span>
                        ${rate}% success rate
                    </span>
                </div>
            </li>
        `;
    }).join('');

    return `<ul class="ai-recommend-list">${cards}</ul>`;
}

function trendingPicksTable(picks) {
    if (!picks || !picks.length) {
        return '<p class="empty-note">No trending picks yet.</p>';
    }
    const body = picks.map(p => `
        <tr>
            <td>${escapeHtmlAi(p.product)}</td>
            <td><span class="ai-status-badge ai-status-flat">${escapeHtmlAi(p.category)}</span></td>
            <td>${escapeHtmlAi(p.reason)}</td>
        </tr>
    `).join('');
    return `
        <table class="ai-table">
            <thead><tr><th>Product</th><th>Category</th><th>Why it fits</th></tr></thead>
            <tbody>${body}</tbody>
        </table>
    `;
}

function weekOverWeekCards(wow) {
    if (!wow || !wow.this_week || !wow.previous_week) return '';
    const pctChange = (curr, prev) => {
        if (!prev) return curr > 0 ? '+100%' : '0%';
        const pct = ((curr - prev) / prev) * 100;
        const sign = pct >= 0 ? '+' : '';
        return `${sign}${pct.toFixed(1)}%`;
    };
    const trendClass = (curr, prev) => (curr >= prev ? 'ai-status-good' : 'ai-status-down');
    const tw = wow.this_week, pw = wow.previous_week;
    return `
        <div class="ai-wow-cards">
            <div class="ai-wow-card">
                <div class="ai-wow-label">Sales — This Week</div>
                <div class="ai-wow-value">₱${Number(tw.sales).toLocaleString()}</div>
                <span class="ai-status-badge ${trendClass(tw.sales, pw.sales)}">${pctChange(tw.sales, pw.sales)} vs last week</span>
            </div>
            <div class="ai-wow-card">
                <div class="ai-wow-label">Profit — This Week</div>
                <div class="ai-wow-value">₱${Number(tw.profit).toLocaleString()}</div>
                <span class="ai-status-badge ${trendClass(tw.profit, pw.profit)}">${pctChange(tw.profit, pw.profit)} vs last week</span>
            </div>
            <div class="ai-wow-card ai-wow-muted">
                <div class="ai-wow-label">Previous Week Sales</div>
                <div class="ai-wow-value">₱${Number(pw.sales).toLocaleString()}</div>
            </div>
            <div class="ai-wow-card ai-wow-muted">
                <div class="ai-wow-label">Previous Week Profit</div>
                <div class="ai-wow-value">₱${Number(pw.profit).toLocaleString()}</div>
            </div>
        </div>
    `;
}

function forecastTable(days) {
    if (!days || !days.length) return '';
    const totalSales = days.reduce((s, d) => s + (d.projected_sales || 0), 0);
    const totalProfit = days.reduce((s, d) => s + (d.projected_profit || 0), 0);
    const rows = days.map(d => `
        <tr>
            <td>${escapeHtmlAi(d.date)}</td>
            <td>₱${Number(d.projected_sales).toLocaleString()}</td>
            <td>₱${Number(d.projected_profit).toLocaleString()}</td>
        </tr>
    `).join('');
    return `
        <table class="ai-table">
            <thead><tr><th>Day</th><th>Projected Sales</th><th>Projected Profit</th></tr></thead>
            <tbody>${rows}</tbody>
            <tfoot>
                <tr class="ai-forecast-total">
                    <td>7-day total</td>
                    <td>₱${totalSales.toLocaleString()}</td>
                    <td>₱${totalProfit.toLocaleString()}</td>
                </tr>
            </tfoot>
        </table>
    `;
}

function chartColors() {
    const styles = getComputedStyle(document.documentElement);
    return {
        red: styles.getPropertyValue('--ram-red').trim() || '#750b1d',
        yellow: styles.getPropertyValue('--ram-yellow').trim() || '#f9e076',
        muted: styles.getPropertyValue('--ram-muted').trim() || '#8a7a5c',
        amber: '#b8790b',
    };
}

// Real actual-sales trend (last 7 days) — grounded in DB numbers, not AI.
function renderSalesTrendChart(days) {
    const canvas = document.getElementById('salesTrendChart');
    if (!canvas || typeof Chart === 'undefined') return;
    if (salesTrendChartInstance) {
        salesTrendChartInstance.destroy();
        salesTrendChartInstance = null;
    }
    if (!days || !days.length) return;
    const { red, yellow, muted, amber } = chartColors();

    salesTrendChartInstance = new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: days.map(d => d.date),
            datasets: [
                {
                    label: 'Sales',
                    data: days.map(d => d.sales),
                    borderColor: red,
                    backgroundColor: red + '22',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointBackgroundColor: red,
                },
                {
                    label: 'Profit',
                    data: days.map(d => d.profit),
                    borderColor: amber,
                    backgroundColor: yellow + '33',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointBackgroundColor: amber,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: true, labels: { color: muted } },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ₱${Number(ctx.parsed.y).toLocaleString()}`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { color: muted, callback: (v) => '₱' + Number(v).toLocaleString() },
                    grid: { color: 'rgba(117,11,29,0.08)' }
                },
                x: { ticks: { color: muted }, grid: { display: false } }
            }
        }
    });
}

function periodSwitcher(categoryPerformance, activePeriod) {
    const periods = [
        { key: 'week', label: 'Week' },
        { key: 'month', label: 'Month' },
        { key: 'year', label: 'Year' },
    ];
    return `
        <div class="ai-period-switcher" role="tablist">
            ${periods.map(p => {
                const bundle = categoryPerformance?.[p.key];
                const range = bundle?.range ? `${bundle.range.start} – ${bundle.range.end}` : '';
                // Year is real DB data, but if the store's actual sales
                // history is shorter than 12 months, "last 12 months" is
                // really just whatever few weeks exist — grey the tab out
                // instead of presenting that as a yearly trend.
                const disabled = bundle?.sufficient === false;
                const active = p.key === activePeriod && !disabled;
                const title = disabled
                    ? 'Not enough sales history yet for a full year — data collection just started.'
                    : range;
                return `<button type="button" class="ai-period-btn${active ? ' active' : ''}${disabled ? ' disabled' : ''}" data-period="${p.key}" ${disabled ? 'disabled aria-disabled="true"' : ''} title="${escapeHtmlAi(title)}">${p.label}${range ? `<span class="ai-period-range">${escapeHtmlAi(range)}</span>` : ''}</button>`;
            }).join('')}
        </div>
    `;
}

// Category breakdown for the active period — each category expands
// (native <details>/<summary>, no extra JS needed for the toggle) to
// show the products inside it.
function categoryBreakdownBlock(periodBundle) {
    const categories = periodBundle?.categories;
    if (!categories || !categories.length) {
        return '<p class="empty-note">No category data for this period.</p>';
    }
    const total = categories.reduce((sum, c) => sum + (c.revenue || 0), 0);
    const items = categories.map(c => {
        const pct = total > 0 ? ((c.revenue / total) * 100).toFixed(1) : '0.0';
        const productRows = (c.products || []).map(p => `
            <tr>
                <td>${escapeHtmlAi(p.name)}</td>
                <td>₱${Number(p.revenue).toLocaleString()}</td>
                <td>${p.units}</td>
            </tr>
        `).join('');
        return `
        <details class="ai-category-details">
            <summary>
                <span class="ai-cat-name">${escapeHtmlAi(c.category)}</span>
                <span class="ai-cat-stat">₱${Number(c.revenue).toLocaleString()}</span>
                <span class="ai-cat-stat">${c.units} units</span>
                <span class="ai-cat-stat ai-cat-share">${pct}%</span>
            </summary>
            <table class="ai-table ai-product-table">
                <thead><tr><th>Product</th><th>Revenue</th><th>Units</th></tr></thead>
                <tbody>${productRows || '<tr><td colspan="3">No product data.</td></tr>'}</tbody>
            </table>
        </details>`;
    }).join('');
    return `<div class="ai-category-list">${items}</div>`;
}

// Redraws the switcher + expandable breakdown + bar chart for whichever
// period (week/month/year) is currently selected. Called on load and
// whenever a period button is clicked — no refetch, all periods already
// came back in one response.
function renderCategorySection() {
    const switcherEl = document.getElementById('categoryPeriodSwitcher');
    const breakdownEl = document.getElementById('categoryBreakdownContainer');
    if (!switcherEl || !breakdownEl || !categoryPerformanceData) return;

    switcherEl.innerHTML = periodSwitcher(categoryPerformanceData, activeCategoryPeriod);
    const bundle = categoryPerformanceData[activeCategoryPeriod];
    breakdownEl.innerHTML = categoryBreakdownBlock(bundle);

    const periodLabels = { week: 'last 7 days', month: 'last 30 days', year: 'last 12 months' };
    renderCategoryChart(bundle?.categories, periodLabels[activeCategoryPeriod] || '');
}

// Real category revenue for the active period — grounded in DB numbers, not AI.
function renderCategoryChart(categories, periodLabel = 'last 30 days') {
    const canvas = document.getElementById('aiCategoryChart');
    if (!canvas || typeof Chart === 'undefined') return;
    if (categoryChartInstance) {
        categoryChartInstance.destroy();
        categoryChartInstance = null;
    }
    if (!categories || !categories.length) return;
    const { red, muted } = chartColors();

    categoryChartInstance = new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: categories.map(c => c.category),
            datasets: [{
                label: `Revenue (${periodLabel})`,
                data: categories.map(c => c.revenue),
                backgroundColor: red + 'aa',
                borderColor: red,
                borderWidth: 1,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `₱${Number(ctx.parsed.y).toLocaleString()}`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { color: muted, callback: (v) => '₱' + Number(v).toLocaleString() },
                    grid: { color: 'rgba(117,11,29,0.08)' }
                },
                x: { ticks: { color: muted }, grid: { display: false } }
            }
        }
    });
}

// AI-projected forecast (next 7 days) — Gemini's numbers, dashed to
// visually mark them as projected rather than actual.
function renderForecastChart(days) {
    const canvas = document.getElementById('forecastChart');
    if (!canvas || typeof Chart === 'undefined') return;
    if (forecastChartInstance) {
        forecastChartInstance.destroy();
        forecastChartInstance = null;
    }
    if (!days || !days.length) return;
    const { red, yellow, muted, amber } = chartColors();

    forecastChartInstance = new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: days.map(d => d.date),
            datasets: [
                {
                    label: 'Projected Sales',
                    data: days.map(d => d.projected_sales),
                    borderColor: red,
                    backgroundColor: red + '22',
                    borderDash: [6, 3],
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointBackgroundColor: red,
                },
                {
                    label: 'Projected Profit',
                    data: days.map(d => d.projected_profit),
                    borderColor: amber,
                    backgroundColor: yellow + '33',
                    borderDash: [6, 3],
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointStyle: 'rectRot',
                    pointBackgroundColor: amber,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: true, labels: { color: muted } },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ₱${Number(ctx.parsed.y).toLocaleString()}`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { color: muted, callback: (v) => '₱' + Number(v).toLocaleString() },
                    grid: { color: 'rgba(117,11,29,0.08)' }
                },
                x: { ticks: { color: muted }, grid: { display: false } }
            }
        }
    });
}

async function loadAiInsights(force = false) {
    const body = document.getElementById('aiInsightsBody');
    const updated = document.getElementById('aiInsightsUpdated');
    if (!body) return;

    body.innerHTML = '<p class="empty-note">Loading insights…</p>';

    try {
        const res = await fetch('/gemini-insights.php' + (force ? '?refresh=1' : ''), {
            headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();

        if (!data.ok) {
            body.innerHTML = `<p class="empty-note">Couldn't load AI insights: ${escapeHtmlAi(data.error || 'unknown error')}</p>`;
            return;
        }

        const ins = data.insights;
        const real = data.data || {};

        body.innerHTML = `
            <div class="ai-insight-block ai-block-wide">
                <h4>Sales analytics</h4>
                <p>${escapeHtmlAi(ins.sales_analytics?.summary || '')}</p>
                ${metricsTable(ins.sales_analytics?.metrics)}
                <div class="ai-chart-wrap">
                    <canvas id="salesTrendChart" role="img" aria-label="Line chart of actual sales and profit for the last 7 days"></canvas>
                </div>
            </div>
            <div class="ai-insight-block ai-block-wide">
                <h4>Product performance</h4>
                <p>${escapeHtmlAi(ins.product_performance?.summary || '')}</p>
                ${productPerformanceTable(ins.product_performance?.rows)}
            </div>
            <div class="ai-insight-block ai-block-wide">
                <h4>Trend analytics</h4>
                <p>${escapeHtmlAi(ins.trend_analytics?.summary || '')}</p>
                ${metricsTable(ins.trend_analytics?.metrics)}
                ${weekOverWeekCards(real.week_over_week)}
                <div id="categoryPeriodSwitcher"></div>
                <div class="ai-chart-wrap">
                    <canvas id="aiCategoryChart" role="img" aria-label="Bar chart of revenue by category for the selected period"></canvas>
                </div>
                <div id="categoryBreakdownContainer"></div>
            </div>
            <div class="ai-insight-block ai-block-wide">
                <h4>Business forecast — next 7 days</h4>
                <p>${escapeHtmlAi(ins.forecast?.summary || '')}</p>
                <div class="ai-chart-wrap">
                    <canvas id="forecastChart" role="img" aria-label="Line chart of projected sales and profit for the next 7 days"></canvas>
                </div>
                ${forecastTable(ins.forecast?.days)}
            </div>
            <div class="ai-insight-block ai-block-wide">
                <h4>Recommendations</h4>
                ${recommendationsList(ins.recommendations)}
            </div>
            <div class="ai-insight-block ai-block-wide">
                <h4>Trending Korean &amp; Japanese picks to stock</h4>
                <p>${escapeHtmlAi(ins.trending_picks?.summary || '')}</p>
                ${trendingPicksTable(ins.trending_picks?.picks)}
            </div>
        `;

        renderSalesTrendChart(real.sales_trend);
        categoryPerformanceData = real.category_performance || null;
        activeCategoryPeriod = categoryPerformanceData?.[activeCategoryPeriod] ? activeCategoryPeriod : 'month';
        renderCategorySection();
        renderForecastChart(ins.forecast?.days);
        if (updated) updated.textContent = `Updated ${data.generated_at}`;
        lastInsightsData = data;
    } catch (err) {
        console.error('AI insights load failed:', err);
        body.innerHTML = '<p class="empty-note">Couldn\'t load AI insights right now.</p>';
    }
}

// ---- Print: scope the browser print dialog to just the insights panel
// via body.ai-print-mode (see @media print rules in ai-dashboard.php). ----
function enterAiPrintMode() {
    document.body.classList.add('ai-print-mode');
}
function exitAiPrintMode() {
    document.body.classList.remove('ai-print-mode');
}
window.addEventListener('afterprint', exitAiPrintMode);

function printAiInsights() {
    if (!lastInsightsData) return;
    enterAiPrintMode();
    window.print();
}

// ---- Download: self-contained HTML snapshot (charts baked to PNGs via
// canvas.toDataURL so it still renders once out of the dashboard). ----
function buildAiDownloadHtml() {
    const bodyClone = document.getElementById('aiInsightsBody').cloneNode(true);
    document.querySelectorAll('#aiInsightsBody canvas').forEach((liveCanvas, i) => {
        const clonedCanvas = bodyClone.querySelectorAll('canvas')[i];
        if (!clonedCanvas) return;
        const img = document.createElement('img');
        img.src = liveCanvas.toDataURL('image/png');
        img.style.maxWidth = '100%';
        clonedCanvas.replaceWith(img);
    });
    const updated = document.getElementById('aiInsightsUpdated')?.textContent || '';
    return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>AI Insights - RAM-YUM STORE</title>
<style>
    body { font-family: Arial, sans-serif; color: #2b1810; padding: 24px; max-width: 900px; margin: 0 auto; }
    h1 { color: #750b1d; }
    h4 { color: #750b1d; margin-top: 28px; }
    table { width: 100%; border-collapse: collapse; margin: 10px 0; }
    th, td { text-align: left; padding: 6px 10px; border-bottom: 1px solid #e6dcc8; font-size: 0.85rem; }
    .ai-status-badge { padding: 2px 8px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; background: #f89696; }
    .empty-note { color: #8a7a5c; }
    img { display: block; margin: 10px 0; }
</style>
</head>
<body>
<h1>AI Dashboard — RAM-YUM STORE</h1>
<p>${updated}</p>
${bodyClone.innerHTML}
</body>
</html>`;
}

function downloadAiInsights() {
    if (!lastInsightsData) return;
    const html = buildAiDownloadHtml();
    const blob = new Blob([html], { type: 'text/html' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `ai-insights-${new Date().toISOString().slice(0, 10)}.html`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
}

function calculateMarginAi(sales, profit) {
    if (!sales || sales === 0) return '0%';
    const margin = (profit / sales) * 100;
    return margin.toFixed(1) + '%';
}

function updateKpiMargins() {
    const todaySalesEl = document.querySelector('.today-card .stat-value');
    const todayProfitEl = document.querySelector('.profit-card .stat-value');
    const todayCostEl = document.querySelector('.today-cost-card .stat-value');
    const monthSalesEl = document.querySelector('.month-card .stat-value');
    const monthProfitEl = document.querySelector('.month-profit-card .stat-value');
    if (todaySalesEl && todayProfitEl && document.getElementById('profit-margin')) {
        const todaySales = parseFloat(todaySalesEl.textContent.replace(/[₱,]/g, ''));
        const todayProfit = parseFloat(todayProfitEl.textContent.replace(/[₱,]/g, ''));
        document.getElementById('profit-margin').textContent = calculateMarginAi(todaySales, todayProfit) + ' margin';
    }
    if (todaySalesEl && todayCostEl && document.getElementById('cost-impact')) {
        const todaySales = parseFloat(todaySalesEl.textContent.replace(/[₱,]/g, ''));
        const todayCost = parseFloat(todayCostEl.textContent.replace(/[₱,]/g, ''));
        const share = todaySales > 0 ? ((todayCost / todaySales) * 100).toFixed(1) : '0.0';
        document.getElementById('cost-impact').textContent = `eats ${share}% of revenue`;
    }
    if (monthSalesEl && monthProfitEl && document.getElementById('month-margin')) {
        const monthSales = parseFloat(monthSalesEl.textContent.replace(/[₱,]/g, ''));
        const monthProfit = parseFloat(monthProfitEl.textContent.replace(/[₱,]/g, ''));
        document.getElementById('month-margin').textContent = calculateMarginAi(monthSales, monthProfit) + ' margin';
    }
}

document.addEventListener('DOMContentLoaded', updateKpiMargins);

document.getElementById('aiInsightsPrint')?.addEventListener('click', printAiInsights);
document.getElementById('aiInsightsDownload')?.addEventListener('click', downloadAiInsights);
document.getElementById('aiInsightsRefresh')?.addEventListener('click', () => loadAiInsights(true));

// Period buttons are re-rendered on every load/refresh, so delegate
// from a stable ancestor rather than re-binding listeners each time.
document.addEventListener('click', (e) => {
    const btn = e.target.closest('.ai-period-btn');
    if (!btn || btn.disabled) return;
    activeCategoryPeriod = btn.dataset.period;
    renderCategorySection();
});