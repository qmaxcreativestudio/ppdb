// Base URL for API
const API_BASE = '../api/';

// Helper for fetch API
async function apiCall(endpoint, action, data = {}, isFormData = false) {
    let options = {
        method: 'POST',
    };
    
    if (isFormData) {
        data.append('action', action);
        options.body = data;
    } else {
        data.action = action;
        options.headers = { 'Content-Type': 'application/json' };
        options.body = JSON.stringify(data);
    }

    try {
        const response = await fetch(API_BASE + endpoint, options);
        return await response.json();
    } catch (e) {
        console.error('API Error:', e);
        return { success: false, message: 'Terjadi kesalahan jaringan.' };
    }
}

async function apiGet(endpoint, action, params = '') {
    try {
        const response = await fetch(`${API_BASE}${endpoint}?action=${action}${params}`);
        return await response.json();
    } catch (e) {
        console.error('API Error:', e);
        return { success: false, message: 'Terjadi kesalahan jaringan.' };
    }
}

// Session checking
async function checkAuth(requiredRole = null) {
    const res = await apiGet('auth.php', 'session');
    if (!res.success) {
        if (requiredRole === 'admin') {
            window.location.href = '../auth/login_admin.html';
        } else if (requiredRole === 'pendaftar') {
            window.location.href = '../auth/login.html';
        }
        return null;
    }
    
    if (requiredRole && res.user.role !== requiredRole) {
        if (res.user.role === 'admin') window.location.href = '../admin/dashboard.html';
        else window.location.href = '../pendaftar/dashboard.html';
    }
    
    return res.user;
}

// Logout
async function doLogout() {
    await apiCall('auth.php', 'logout');
    window.location.href = '../index.html';
}

// Render Layouts
function renderHeader(user, title) {
    return `
    <header class="navbar navbar-light sticky-top flex-md-nowrap py-3 shadow-sm border-bottom" style="background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); z-index: 1040;">
        <a class="navbar-brand col-md-3 col-lg-2 me-0 px-4 fs-4 text-dark fw-bold border-end border-light d-flex align-items-center" style="background: transparent;" href="dashboard.html">
            <i class="fas fa-graduation-cap text-primary me-2 fs-3"></i> 
            <span class="d-none d-sm-inline">${user.role === 'admin' ? 'Admin PPDB' : 'PPDB SDN CIPEUNDEUY 01'}</span>
            <span class="d-inline d-sm-none">${user.role === 'admin' ? 'Admin' : 'PPDB'}</span>
        </a>
        <button class="navbar-toggler position-absolute d-md-none collapsed end-0 me-3 border-0 mt-1" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" style="top: 15px; box-shadow: none;">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="navbar-nav w-100 d-flex flex-row justify-content-end px-4 align-items-center d-none d-md-flex">
            <div class="nav-item text-nowrap text-dark my-auto me-4 fw-semibold" style="font-size: 1.05rem;">
                <i class="far fa-user-circle me-1 text-primary"></i> Halo, ${user.nama}
            </div>
            <div class="nav-item text-nowrap">
                <button class="btn btn-outline-danger rounded-pill px-4 fw-bold" onclick="doLogout()"><i class="fas fa-sign-out-alt me-1"></i> Logout</button>
            </div>
        </div>
    </header>
    `;
}

function renderSidebarPendaftar(currentPage) {
    const menus = [
        { id: 'dashboard.html', icon: 'fa-home', text: 'Dashboard' },
        { id: 'formulir.html', icon: 'fa-edit', text: 'Isi Formulir' },
        { id: 'upload.html', icon: 'fa-upload', text: 'Upload Berkas' },
        { id: 'pengumuman.html', icon: 'fa-bullhorn', text: 'Pengumuman' }
    ];

    let html = `<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-white sidebar collapse shadow-sm">
        <div class="position-sticky sidebar-sticky d-flex flex-column justify-content-between" style="height: calc(100vh - 60px);">
            <ul class="nav flex-column px-2 mt-3">`;
    menus.forEach(m => {
        let active = currentPage.includes(m.id) ? 'active' : '';
        // Add random cache-buster so HTML updates are immediately visible
        let cb = '?v=' + new Date().getTime();
        html += `<li class="nav-item"><a class="nav-link ${active}" href="${m.id}${cb}"><i class="fas ${m.icon}"></i> ${m.text}</a></li>`;
    });
    html += `</ul>
            <div class="px-3 mb-4 mt-auto d-md-none border-top pt-4">
                <div class="text-muted small mb-3 text-center">Login sebagai: <strong>Pendaftar</strong></div>
                <button class="btn btn-outline-danger w-100 rounded-pill" onclick="doLogout()"><i class="fas fa-sign-out-alt me-2"></i> Logout</button>
            </div>
        </div></nav>`;
    return html;
}

function renderSidebarAdmin(currentPage) {
    const menus = [
        { id: 'dashboard.html', icon: 'fa-home', text: 'Dashboard' },
        { id: 'pendaftar.html', icon: 'fa-users', text: 'Data Pendaftar' },
        { id: 'pengumuman.html', icon: 'fa-bullhorn', text: 'Pengumuman' }
    ];

    let html = `<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-white sidebar collapse shadow-sm">
        <div class="position-sticky sidebar-sticky d-flex flex-column justify-content-between" style="height: calc(100vh - 60px);">
            <ul class="nav flex-column px-2 mt-3">`;
    menus.forEach(m => {
        let active = currentPage.includes(m.id) || (currentPage.includes('pendaftar_detail') && m.id==='pendaftar.html') ? 'active' : '';
        let cb = '?v=' + new Date().getTime();
        html += `<li class="nav-item"><a class="nav-link ${active}" href="${m.id}${cb}"><i class="fas ${m.icon}"></i> ${m.text}</a></li>`;
    });
    html += `</ul>
            <div class="px-3 mb-4 mt-auto d-md-none border-top pt-4">
                <div class="text-muted small mb-3 text-center">Login sebagai: <strong>Admin</strong></div>
                <button class="btn btn-outline-danger w-100 rounded-pill" onclick="doLogout()"><i class="fas fa-sign-out-alt me-2"></i> Logout</button>
            </div>
        </div></nav>`;
    return html;
}

function renderAlert(msg, type='success') {
    return `<div class="alert alert-${type} alert-dismissible fade show">
        ${msg} <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>`;
}
