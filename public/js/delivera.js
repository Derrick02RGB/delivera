document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile sidebar drawer
    const sidebar = document.getElementById('deliveraSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const menuToggle = document.getElementById('menuToggle');

    if (menuToggle && sidebar && backdrop) {
        const closeMenu = () => {
            sidebar.classList.remove('open');
            backdrop.classList.remove('open');
        };
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            backdrop.classList.toggle('open');
        });
        backdrop.addEventListener('click', closeMenu);
    }

    // 2. Demo account quick-fill on Login page
    document.querySelectorAll('[data-demo-email]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const emailInput = document.getElementById('email');
            const passInput = document.getElementById('password');
            if (emailInput && passInput) {
                emailInput.value = btn.getAttribute('data-demo-email');
                passInput.value = btn.getAttribute('data-demo-password') || 'password';
                emailInput.focus();
            }
        });
    });

    // 3. Pure Canvas Bar+Line Chart Renderer (Blue #3478D4 & Purple #8B78E6)
    document.querySelectorAll('canvas[data-chart="orders"]').forEach((canvas) => {
        renderOrdersChart(canvas);
    });

    // 4. Custom Confirmation Modal (replaces native browser confirm())
    const confirmModal = document.getElementById('deliveraConfirmModal');
    const confirmMsg = document.getElementById('deliveraConfirmMessage');
    const confirmReasonWrap = document.getElementById('deliveraConfirmReasonWrap');
    const confirmReasonInput = document.getElementById('deliveraConfirmReasonInput');
    const confirmOkBtn = document.getElementById('deliveraConfirmOk');
    const confirmCancelBtn = document.getElementById('deliveraConfirmCancel');
    let pendingForm = null;

    if (confirmModal && confirmOkBtn && confirmCancelBtn) {
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (form.dataset.confirmed === '1') return;
                e.preventDefault();
                pendingForm = form;
                confirmMsg.textContent = form.dataset.confirm || 'Yakin melanjutkan tindakan ini?';
                const needsReason = form.dataset.confirmReason === '1';
                if (confirmReasonWrap) {
                    confirmReasonWrap.style.display = needsReason ? 'block' : 'none';
                }
                if (confirmReasonInput) confirmReasonInput.value = '';
                confirmModal.classList.add('open');
            });
        });

        confirmCancelBtn.addEventListener('click', () => {
            confirmModal.classList.remove('open');
            pendingForm = null;
        });

        confirmOkBtn.addEventListener('click', () => {
            if (!pendingForm) return;
            if (pendingForm.dataset.confirmReason === '1' && confirmReasonInput) {
                let hidden = pendingForm.querySelector('input[name="reason"]');
                if (!hidden) {
                    hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'reason';
                    pendingForm.appendChild(hidden);
                }
                hidden.value = confirmReasonInput.value.trim();
            }
            pendingForm.dataset.confirmed = '1';
            confirmModal.classList.remove('open');
            pendingForm.submit();
        });
    }
});

window.renderDeliveraMarkdown = function (rawText) {
    const div = document.createElement('div');
    div.textContent = rawText || '';
    const escaped = div.innerHTML;
    return escaped
        .split(/\r\n|\n|\r/)
        .map((line) => {
            let formatted = line
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/\*(.+?)\*/g, '<em>$1</em>');
            if (formatted.startsWith('- ')) {
                return '<div style="padding-left:10px;">• ' + formatted.slice(2) + '</div>';
            }
            return formatted === '' ? '<div style="height:6px;"></div>' : '<div>' + formatted + '</div>';
        })
        .join('');
};

function renderOrdersChart(canvas) {
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const totals = JSON.parse(canvas.dataset.totals || '[]');
    const delivered = JSON.parse(canvas.dataset.delivered || '[]');

    const ctx = canvas.getContext('2d');
    if (!ctx || labels.length === 0) return;

    const dpr = window.devicePixelRatio || 1;
    const width = canvas.parentElement.clientWidth || 600;
    const height = 240;
    canvas.width = width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = width + 'px';
    canvas.style.height = height + 'px';
    ctx.scale(dpr, dpr);

    const pad = { top: 24, right: 20, bottom: 34, left: 36 };
    const chartW = width - pad.left - pad.right;
    const chartH = height - pad.top - pad.bottom;
    const maxVal = Math.max(4, ...totals, ...delivered);

    // Gridlines
    ctx.strokeStyle = '#E2E8F0';
    ctx.lineWidth = 1;
    ctx.font = '11px Inter, Segoe UI, sans-serif';
    ctx.fillStyle = '#64748B';
    ctx.textAlign = 'right';

    const steps = 4;
    for (let i = 0; i <= steps; i++) {
        const y = pad.top + (chartH / steps) * i;
        const val = Math.round(maxVal - (maxVal / steps) * i);
        ctx.beginPath();
        ctx.moveTo(pad.left, y);
        ctx.lineTo(width - pad.right, y);
        ctx.stroke();
        ctx.fillText(String(val), pad.left - 8, y + 4);
    }

    const groupW = chartW / labels.length;
    const barW = Math.min(22, groupW * 0.28);

    labels.forEach((label, idx) => {
        const cx = pad.left + groupW * idx + groupW / 2;

        // Total Orders bar (#3478D4)
        const h1 = (totals[idx] / maxVal) * chartH;
        const x1 = cx - barW - 2;
        const y1 = pad.top + chartH - h1;
        drawRoundedBar(ctx, x1, y1, barW, h1, 5, '#3478D4');

        // Delivered bar (#8B78E6)
        const h2 = (delivered[idx] / maxVal) * chartH;
        const x2 = cx + 2;
        const y2 = pad.top + chartH - h2;
        drawRoundedBar(ctx, x2, y2, barW, h2, 5, '#8B78E6');

        // Label
        ctx.fillStyle = '#475569';
        ctx.textAlign = 'center';
        ctx.fillText(label, cx, height - 10);
    });
}

function drawRoundedBar(ctx, x, y, w, h, r, color) {
    if (h <= 0) return;
    const radius = Math.min(r, w / 2, h);
    ctx.fillStyle = color;
    ctx.beginPath();
    ctx.moveTo(x, y + h);
    ctx.lineTo(x, y + radius);
    ctx.quadraticCurveTo(x, y, x + radius, y);
    ctx.lineTo(x + w - radius, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
    ctx.lineTo(x + w, y + h);
    ctx.closePath();
    ctx.fill();
}
