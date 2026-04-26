// ============================================
// CANTEEN - SHARED JS UTILITIES
// ============================================

// ── API HELPER ──────────────────────────────
async function api(url, data = null, method = 'GET') {
    try {
        const opts = { method, headers: {} };
        if (data) {
            opts.method = 'POST';
            if (data instanceof FormData) {
                opts.body = data;
            } else {
                opts.body = new URLSearchParams(data);
                opts.headers['Content-Type'] = 'application/x-www-form-urlencoded';
            }
        }
        const res = await fetch(url, opts);
        return await res.json();
    } catch (e) {
        console.error('API error:', e);
        return { success: false, message: 'Network error. Is the server running?' };
    }
}

// ── TOAST NOTIFICATIONS ──────────────────────
let toastTimer;
function showToast(msg, type = 'info') {
    const t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg;
    t.className = type;
    t.style.display = 'block';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { t.style.display = 'none'; }, 3500);
}

// ── TABS ─────────────────────────────────────
function initTabs(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    const btns   = container.querySelectorAll('.tab-btn');
    const panels = container.querySelectorAll('.tab-panel');
    btns.forEach(btn => {
        btn.addEventListener('click', () => {
            btns.forEach(b => b.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            const target = document.getElementById(btn.dataset.tab);
            if (target) target.classList.add('active');
        });
    });
    // Activate first tab
    if (btns[0]) btns[0].click();
}

// ── SIDEBAR NAV ──────────────────────────────
function initSidebarNav() {
    document.querySelectorAll('.nav-item[data-section]').forEach(item => {
        item.addEventListener('click', () => {
            document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
            item.classList.add('active');
            const sec = item.dataset.section;
            document.querySelectorAll('.section').forEach(s => s.style.display = 'none');
            const el = document.getElementById('section-' + sec);
            if (el) { el.style.display = 'block'; }
            if (typeof window['load_' + sec] === 'function') window['load_' + sec]();
        });
    });
    // Load first section
    const first = document.querySelector('.nav-item[data-section]');
    if (first) first.click();
}

// ── MODAL ────────────────────────────────────
function openModal(id)  { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

// Close modal on backdrop click
document.addEventListener('click', e => {
    if (e.target.classList.contains('modal-backdrop')) {
        e.target.classList.remove('open');
    }
});

// ── LOGOUT ───────────────────────────────────
async function logout() {
    if (!confirm('Are you sure you want to logout?')) return;
    await api('../php/auth.php', { action: 'logout' });
    window.location.href = '../index.html';
}

// ── FORMAT HELPERS ───────────────────────────
function fmtCurrency(n) { return '₹' + parseFloat(n || 0).toFixed(2); }
function fmtDate(d)     { return d ? new Date(d).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' }) : '—'; }
function fmtDateOnly(d) { return d ? new Date(d).toLocaleDateString('en-IN', { dateStyle: 'medium' }) : '—'; }

// ── EMPTY STATE ──────────────────────────────
function emptyState(icon, msg) {
    return `<div class="empty-state"><div class="icon">${icon}</div><p>${msg}</p></div>`;
}

// ── LOADING ──────────────────────────────────
function loadingHTML() {
    return `<div class="loading"><div class="spinner"></div> Loading...</div>`;
}

// ── AUTO-REFRESH ─────────────────────────────
function startAutoRefresh(fn, intervalMs = 15000) {
    fn(); // run immediately
    return setInterval(fn, intervalMs);
}

// ── CHECK SESSION ON LOAD ────────────────────
async function checkSession(expectedRole) {
    const r = await api('../php/auth.php?action=check');
    if (!r.success) { window.location.href = '../index.html'; return null; }
    if (expectedRole && r.role !== expectedRole) {
        window.location.href = '../index.html';
        return null;
    }
    return r;
}

// ── SET USER INFO IN SIDEBAR ─────────────────
function setUserInfo(name, role) {
    const el = document.getElementById('sidebar-user-info');
    if (el) el.textContent = `${name} (${role})`;
}
