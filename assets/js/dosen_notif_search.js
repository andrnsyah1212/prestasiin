/**
 * assets/js/dosen_notif_search.js
 * JS untuk Notifikasi Dropdown + Global Search Overlay (shared semua halaman dosen)
 * 
 * Requires in page:
 *   - <div id="searchOverlay"> element
 *   - <div id="notifDropdown"> element
 *   - <input id="globalSearchInput"> element
 *   - <div id="searchResults"> element
 */

/* ─────────────────────────── Notifikasi ─────────────────────────── */

function toggleNotif() {
    const dd = document.getElementById('notifDropdown');
    if (!dd) return;
    dd.classList.toggle('show');
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.notif-wrapper')) {
        document.getElementById('notifDropdown')?.classList.remove('show');
    }
});

function markRead(id) {
    fetch('../process/mark_notif_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'notif_id=' + id
    }).then(function() { location.reload(); });
}

function markAllRead() {
    fetch('../process/mark_notif_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'all=1'
    }).then(function() { location.reload(); });
}

/* ─────────────────────────── Search Overlay ──────────────────────── */

function toggleSearch() {
    document.getElementById('searchOverlay')?.classList.add('show');
    setTimeout(function() {
        document.getElementById('globalSearchInput')?.focus();
    }, 120);
}

function closeSearch() {
    document.getElementById('searchOverlay')?.classList.remove('show');
    const inp = document.getElementById('globalSearchInput');
    if (inp) inp.value = '';
    const res = document.getElementById('searchResults');
    if (res) res.innerHTML = '<div class="search-empty">Mulai ketik untuk mencari...</div>';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeSearch();
        document.getElementById('notifDropdown')?.classList.remove('show');
    }
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        toggleSearch();
    }
});

var _searchTimeout;
function runSearch(query) {
    clearTimeout(_searchTimeout);
    var res = document.getElementById('searchResults');
    if (!res) return;

    if (query.trim().length < 2) {
        res.innerHTML = '<div class="search-empty">Minimal 2 karakter untuk mencari...</div>';
        return;
    }

    res.innerHTML = '<div class="search-empty" style="color:var(--blue)">Mencari...</div>';

    _searchTimeout = setTimeout(function() {
        fetch('../process/global_search.php?q=' + encodeURIComponent(query))
            .then(function(r) { return r.json(); })
            .then(function(data) { renderSearchResults(data, query); })
            .catch(function() {
                res.innerHTML = '<div class="search-empty">Gagal memuat hasil pencarian.</div>';
            });
    }, 350);
}

function renderSearchResults(data, query) {
    var container = document.getElementById('searchResults');
    if (!container) return;
    var html = '';

    if (data.mahasiswa && data.mahasiswa.length) {
        html += '<div class="search-result-group">Mahasiswa</div>';
        data.mahasiswa.forEach(function(item) {
            html += '<div class="search-result-item">'
                + '<div class="search-result-icon">👤</div>'
                + '<div class="search-result-info">'
                + '<strong>' + escHtml(item.name) + '</strong>'
                + '<span>' + escHtml(item.major || '-') + ' · ' + escHtml(item.nim || '-') + '</span>'
                + '</div></div>';
        });
    }

    if (data.tim && data.tim.length) {
        html += '<div class="search-result-group">Tim</div>';
        data.tim.forEach(function(item) {
            html += '<div class="search-result-item">'
                + '<div class="search-result-icon" style="background:#dcfce7;color:#16a34a;">👥</div>'
                + '<div class="search-result-info">'
                + '<strong>' + escHtml(item.team_name) + '</strong>'
                + '<span>' + escHtml(item.competition_name || 'Tanpa kompetisi') + '</span>'
                + '</div></div>';
        });
    }

    if (data.kompetisi && data.kompetisi.length) {
        html += '<div class="search-result-group">Kompetisi</div>';
        data.kompetisi.forEach(function(item) {
            html += '<div class="search-result-item">'
                + '<div class="search-result-icon" style="background:#fef3c7;color:#d97706;">🏆</div>'
                + '<div class="search-result-info">'
                + '<strong>' + escHtml(item.title) + '</strong>'
                + '<span>' + escHtml(item.category || '-') + '</span>'
                + '</div></div>';
        });
    }

    if (!html) {
        html = '<div class="search-empty">Tidak ada hasil untuk "<strong>' + escHtml(query) + '</strong>"</div>';
    }

    container.innerHTML = html;
}

function escHtml(str) {
    var d = document.createElement('div');
    d.textContent = String(str || '');
    return d.innerHTML;
}
