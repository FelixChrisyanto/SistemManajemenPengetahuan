/**
 * KMS Guru Shared Components
 * Manages consistent Sidebar and Navbar across all pages.
 */

const components = {
    renderSidebar(activePage, role) {
        let menuItems = '';

        // Determine which sections to show based on role
        const isAdmin = role === 'admin';
        const isTeacher = role === 'teacher' || isAdmin;
        const isPrincipal = role === 'principal' || isAdmin;

        // Main Menu Section
        menuItems += '<div class="nav-section-label">Main Menu</div>';
        
        if (isTeacher) {
            menuItems += `
                <a href="dashboard-teacher.php" class="nav-link ${activePage === 'dashboard-teacher.php' ? 'active' : ''}">
                    <i data-lucide="layout-dashboard"></i>
                    <span>Dashboard Guru</span>
                </a>`;
        }
        
        if (isPrincipal) {
            menuItems += `
                <a href="dashboard-principal.php" class="nav-link ${activePage === 'dashboard-principal.php' ? 'active' : ''}">
                    <i data-lucide="bar-chart-3"></i>
                    <span>Monitoring (Kepsek)</span>
                </a>`;
        }

        if (isAdmin) {
            menuItems += `
                <a href="dashboard-admin.php" class="nav-link ${activePage === 'dashboard-admin.php' ? 'active' : ''}">
                    <i data-lucide="shield-check"></i>
                    <span>Admin Panel</span>
                </a>`;
        }

        // Pengetahuan Section
        menuItems += '<div class="nav-section-label">Pengetahuan</div>';
        
        if (isTeacher) {
            menuItems += `
                <a href="upload.php" class="nav-link ${activePage === 'upload.php' ? 'active' : ''}">
                    <i data-lucide="upload-cloud"></i>
                    <span>Unggah Materi</span>
                </a>`;
        }

        menuItems += `
            <a href="repository.php" class="nav-link ${activePage === 'repository.php' ? 'active' : ''}">
                <i data-lucide="book-open"></i>
                <span>Repositori</span>
            </a>
            <a href="forum.php" class="nav-link ${activePage.includes('forum') ? 'active' : ''}">
                <i data-lucide="message-square"></i>
                <span>Forum Diskusi</span>
            </a>
        `;

        const sidebarHTML = `
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i data-lucide="graduation-cap"></i>
                </div>
                <span class="sidebar-brand">KMS Guru</span>
            </div>
            <nav class="sidebar-nav">
                ${menuItems}
            </nav>
            <div class="sidebar-footer">
                <a href="logout.php" class="nav-link logout-link">
                    <i data-lucide="log-out"></i>
                    <span>Keluar</span>
                </a>
            </div>
        `;

        const sidebarElement = document.querySelector('.sidebar');
        if (sidebarElement) {
            sidebarElement.innerHTML = sidebarHTML;
        }
    },

    renderNavbar(userName = "User", userRole = "User", userAvatar = "default-avatar.png") {
        let avatarHTML = userName.charAt(0);
        
        if (userAvatar && userAvatar !== 'default-avatar.png') {
            avatarHTML = `<img src="uploads/avatars/${userAvatar}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">`;
        }

        const navbarHTML = `
            <div class="navbar-left">
                <button id="mobile-toggle" class="btn-icon">
                    <i data-lucide="menu"></i>
                </button>
            </div>
            <div class="user-profile-wrapper">
                <div class="user-profile" id="user-profile-trigger">
                    <div class="user-info">
                        <div class="user-name">${userName}</div>
                        <div class="user-role">${userRole}</div>
                    </div>
                    <div class="user-avatar" style="overflow: hidden;">
                       ${avatarHTML}
                    </div>
                    <i data-lucide="chevron-down" size="16"></i>
                </div>
                
                <div class="profile-dropdown" id="profile-dropdown">
                    <div class="dropdown-header">
                        <strong>${userName}</strong>
                        <span>${userRole}</span>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="profile.php" class="dropdown-item">
                        <i data-lucide="user" size="16"></i>
                        <span>Profil Saya</span>
                    </a>
                    <a href="settings.php" class="dropdown-item">
                        <i data-lucide="settings" size="16"></i>
                        <span>Pengaturan</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="dropdown-item logout">
                        <i data-lucide="log-out" size="16"></i>
                        <span>Keluar Sistem</span>
                    </a>
                </div>
            </div>
        `;

        const navbarElement = document.querySelector('.navbar');
        if (navbarElement) {
            navbarElement.innerHTML = navbarHTML;
        }
    },

    init() {
        const path = window.location.pathname;
        const page = path.split("/").pop() || 'index.php';

        const roleSlug = document.body.dataset.userRoleSlug || 'teacher';
        const roleName = document.body.dataset.userRole || 'Guru';
        const userName = document.body.dataset.userName || 'User';
        const userAvatar = document.body.dataset.userAvatar || 'default-avatar.png';

        this.renderSidebar(page, roleSlug);
        this.renderNavbar(userName, roleName, userAvatar);

        if (window.lucide) {
            lucide.createIcons();
        }

        // --- Core Sidebar Toggle Logic ---
        document.addEventListener('click', (e) => {
            const toggleBtn = e.target.closest('#mobile-toggle');
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            
            if (toggleBtn) {
                e.stopPropagation();
                const isDesktop = window.innerWidth > 1024;
                
                if (isDesktop) {
                    sidebar.classList.toggle('collapsed');
                    if (mainContent) mainContent.classList.toggle('sidebar-collapsed');
                } else {
                    const isActive = sidebar.classList.toggle('active');
                    if (isActive) {
                        const overlay = document.createElement('div');
                        overlay.className = 'sidebar-overlay-active';
                        overlay.id = 'sidebar-overlay';
                        document.body.appendChild(overlay);
                        overlay.onclick = () => {
                            sidebar.classList.remove('active');
                            overlay.remove();
                        };
                    } else {
                        const overlay = document.getElementById('sidebar-overlay');
                        if (overlay) overlay.remove();
                    }
                }
                return;
            }

            // Click outside to close (Mobile Sidebar or Profile Dropdown)
            const profileTrigger = document.querySelector('#user-profile-trigger');
            const profileDropdown = document.querySelector('#profile-dropdown');

            // Handle Profile Dropdown
            if (profileTrigger && profileTrigger.contains(e.target)) {
                e.stopPropagation();
                profileDropdown.classList.toggle('active');
                profileTrigger.classList.toggle('active');
                return;
            }

            if (profileDropdown && profileDropdown.classList.contains('active')) {
                if (!profileDropdown.contains(e.target)) {
                    profileDropdown.classList.remove('active');
                    profileTrigger.classList.remove('active');
                }
            }

            // Handle Mobile Sidebar Closure
            if (sidebar && sidebar.classList.contains('active')) {
                if (!sidebar.contains(e.target)) {
                    sidebar.classList.remove('active');
                    const overlay = document.getElementById('sidebar-overlay');
                    if (overlay) overlay.remove();
                }
            }
        });
    }
}
;

document.addEventListener('DOMContentLoaded', () => components.init());
