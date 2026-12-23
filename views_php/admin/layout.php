<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
        // Anti-flicker: instantly apply persisted sidebar state & theme
        (function() {
            try {
                if (localStorage.getItem('admin_sidebar_collapsed') === 'true') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
                var savedTheme = localStorage.getItem('admin_sidebar_theme_v2') || 'pink';
                document.documentElement.setAttribute('data-sidebar-theme', savedTheme);
            } catch (e) {}
        })();
    </script>
    <?php 
        if (!isset($settingsModel)) {
            $settingsModel = new \App\Models\SettingsModel();
        }
        if (!isset($businessShortName)) {
            $shortNameSetting = $settingsModel->where('key', 'short_name')->first();
            $businessShortName = $shortNameSetting ? esc($shortNameSetting['value']) : 'Aalayam360';
        }
        $logoSetting = $settingsModel->where('key', 'business_logo')->first();
        $hasCustomLogo = false;
        $adminLogoUrl = base_url('uploads/settings/aalayam360_logo.jpg');
        if ($logoSetting && !empty($logoSetting['value']) && file_exists(FCPATH . $logoSetting['value'])) {
            $adminLogoUrl = base_url($logoSetting['value']);
            $hasCustomLogo = true;
        } elseif (file_exists(FCPATH . 'uploads/settings/aalayam360_logo.jpg')) {
            $adminLogoUrl = base_url('uploads/settings/aalayam360_logo.jpg');
            $hasCustomLogo = true;
        } elseif (file_exists(FCPATH . 'assets/images/logo.png')) {
            $adminLogoUrl = base_url('assets/images/logo.png');
            $hasCustomLogo = true;
        }

        $faviconSetting = $settingsModel->where('key', 'favicon')->first();
        $adminFavicon = $adminLogoUrl;
        if ($faviconSetting && !empty($faviconSetting['value']) && file_exists(FCPATH . $faviconSetting['value'])) {
            $adminFavicon = base_url($faviconSetting['value']);
        }

        $adminGlobalFontSetting = $settingsModel->where('key', 'global_font_family')->first();
        $adminGlobalFont = ($adminGlobalFontSetting && !empty($adminGlobalFontSetting['value'])) ? trim($adminGlobalFontSetting['value']) : 'Outfit';
        $adminHeadingFontSetting = $settingsModel->where('key', 'heading_font_family')->first();
        $adminHeadingFont = ($adminHeadingFontSetting && !empty($adminHeadingFontSetting['value'])) ? trim($adminHeadingFontSetting['value']) : 'inherit';
    ?>
    <title><?= $businessShortName ?> - Admin Panel</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= $adminFavicon ?>?v=<?= time() ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= $adminFavicon ?>?v=<?= time() ?>">
    <link rel="apple-touch-icon" href="<?= $adminFavicon ?>?v=<?= time() ?>">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <?php
        $fontsToLoad = array_unique(array_filter([$adminGlobalFont, $adminHeadingFont, 'Plus Jakarta Sans', 'Inter']));
        foreach ($fontsToLoad as $fName):
            if ($fName === 'inherit') continue;
            $fParam = str_replace(' ', '+', $fName);
    ?>
    <link href="https://fonts.googleapis.com/css2?family=<?= urlencode($fParam) ?>:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,700&display=swap" rel="stylesheet">
    <?php endforeach; ?>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin-global.css') ?>?v=<?= time() ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin-datatable.css') ?>?v=<?= time() ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin-modern.css') ?>?v=<?= time() ?>">
    <!-- Global Dynamic Typography Styles for Admin Panel -->
    <style id="admin-dynamic-typography">
        :root {
            --font-family-base: '<?= esc($adminGlobalFont) ?>', 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --font-family-heading: <?= ($adminHeadingFont && $adminHeadingFont !== 'inherit') ? "'" . esc($adminHeadingFont) . "', serif" : "var(--font-family-base)" ?>;
        }
        html, body, button, input, select, textarea, .admin-main-content, .card, .table, .form-control, .form-label, .btn, .stat-value, .badge, .premium-card, .premium-input, .module-title, .module-desc, .sidebar-brand-text, .brand-title, .brand-tag, .menu-item-text, .submenu-item span, .sidebar-heading span {
            font-family: var(--font-family-base) !important;
        }
        <?php if (!empty($adminHeadingFont) && $adminHeadingFont !== 'inherit'): ?>
        h1, h2, h3, h4, h5, h6, .page-header h1, .card-title, .stat-title, .section-title, .admin-logo-text {
            font-family: var(--font-family-heading) !important;
        }
        <?php endif; ?>

        /* CRITICAL: Explicitly Protect Font Awesome Icons from font-family overrides */
        .fa, .fas, .far, .fal, .fad, .fab, 
        .fa-solid, .fa-regular, .fa-light, .fa-thin, .fa-duotone, .fa-brands, 
        i[class*="fa-"], span[class*="fa-"] {
            font-family: "Font Awesome 6 Free" !important;
            font-style: normal !important;
            font-variant: normal !important;
            text-rendering: auto !important;
            line-height: 1 !important;
            display: inline-block;
            letter-spacing: normal !important;
            word-spacing: normal !important;
        }
        .fa-brands, .fab, i.fa-brands, i.fab {
            font-family: "Font Awesome 6 Brands" !important;
        }
        .fa-solid, .fas, i.fa-solid, i.fas {
            font-weight: 900 !important;
        }
        .fa-regular, .far, i.fa-regular, i.far {
            font-weight: 400 !important;
        }
    </style>
</head>
<body>
    <aside class="sidebar" id="adminSidebar">
        <!-- Sidebar Brand Header -->
        <div class="sidebar-header">
            <a href="<?= base_url('admin/dashboard') ?>" class="sidebar-brand-link">
                <div class="sidebar-brand-icon <?= $hasCustomLogo ? 'has-logo' : '' ?>" id="sidebarBrandIconBox">
                    <?php if ($hasCustomLogo): ?>
                        <img src="<?= $adminLogoUrl ?>" alt="<?= esc($businessShortName) ?> Logo" class="sidebar-brand-img" onerror="this.remove(); var box=document.getElementById('sidebarBrandIconBox'); if(box){ box.classList.remove('has-logo'); box.innerHTML='<i class=\'fa-solid fa-crown\'></i>'; }">
                    <?php else: ?>
                        <i class="fa-solid fa-crown"></i>
                    <?php endif; ?>
                </div>
                <div class="sidebar-brand-text">
                    <span class="brand-title"><?= $businessShortName ?></span>
                    <span class="brand-tag">ADMIN</span>
                </div>
            </a>
            <button type="button" class="sidebar-collapse-btn" id="sidebarCollapseBtn" title="Collapse sidebar" aria-label="Toggle sidebar collapse">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <button type="button" class="sidebar-mobile-close-btn" id="sidebarMobileCloseBtn" title="Close navigation" aria-label="Close navigation">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Sidebar Navigation Menu -->
        <div class="sidebar-menu">
            <div class="sidebar-heading"><span>Overview</span></div>
            <a href="<?= base_url('admin/dashboard') ?>" class="menu-item <?= (current_url() == base_url('admin/dashboard')) ? 'active' : '' ?>" data-tooltip="Dashboard">
                <i class="fa-solid fa-chart-line"></i>
                <span class="menu-item-text">Dashboard</span>
            </a>

            <div class="sidebar-heading"><span>Catalog & Sales</span></div>
            <a href="<?= base_url('admin/products') ?>" class="menu-item <?= (strpos(current_url(), 'admin/products') !== false) ? 'active' : '' ?>" data-tooltip="Products">
                <i class="fa-solid fa-box"></i>
                <span class="menu-item-text">Products</span>
            </a>
            <a href="<?= base_url('admin/categories') ?>" class="menu-item <?= (strpos(current_url(), 'admin/categories') !== false) ? 'active' : '' ?>" data-tooltip="Categories">
                <i class="fa-solid fa-tags"></i>
                <span class="menu-item-text">Categories</span>
            </a>
            <a href="<?= base_url('admin/orders') ?>" class="menu-item <?= (strpos(current_url(), 'admin/orders') !== false) ? 'active' : '' ?>" data-tooltip="Orders">
                <i class="fa-solid fa-cart-shopping"></i>
                <span class="menu-item-text">Orders</span>
            </a>
            <a href="<?= base_url('admin/ai-studio') ?>" class="menu-item <?= (strpos(current_url(), 'admin/ai-studio') !== false) ? 'active' : '' ?>" data-tooltip="AI Saree Studio">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                <span class="menu-item-text">AI Saree Studio</span>
            </a>

            <div class="sidebar-heading"><span>Customers & Reviews</span></div>
            <?php 
                $currUrl = current_url();
                $isCustomerSection = (strpos($currUrl, 'admin/customers') !== false || strpos($currUrl, 'admin/testimonials') !== false || strpos($currUrl, 'admin/enquiries') !== false || strpos($currUrl, 'admin/subscribers') !== false || strpos($currUrl, 'admin/reviews') !== false);
                $isTestimonialsActive = (strpos($currUrl, 'testimonials') !== false);
                $isEnquiriesActive = (strpos($currUrl, 'enquiries') !== false);
                $isSubscribersActive = (strpos($currUrl, 'subscribers') !== false);
                $isReviewsActive = (strpos($currUrl, 'reviews') !== false);
            ?>
            <div class="sidebar-dropdown <?= $isCustomerSection ? 'open' : '' ?>" id="customersDropdown" data-tooltip="Customers">
                <a href="javascript:void(0)" class="menu-item menu-dropdown-toggle <?= $isCustomerSection ? 'active-parent' : '' ?>" id="customersDropdownBtn" role="button" aria-expanded="<?= $isCustomerSection ? 'true' : 'false' ?>" aria-controls="customersSubmenu">
                    <span class="menu-item-content">
                        <i class="fa-solid fa-users"></i>
                        <span class="menu-item-text">Customers</span>
                    </span>
                    <i class="fa-solid fa-chevron-down dropdown-chevron"></i>
                </a>
                <div class="submenu" id="customersSubmenu" style="<?= $isCustomerSection ? 'display: block;' : 'display: none;' ?>">
                    <div class="flyout-heading">Customers</div>
                    <a href="<?= base_url('admin/customers/testimonials') ?>" class="submenu-item <?= $isTestimonialsActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-comment-dots"></i>
                        <span>Testimonials</span>
                    </a>
                    <a href="<?= base_url('admin/customers/enquiries') ?>" class="submenu-item <?= $isEnquiriesActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-envelope-open-text"></i>
                        <span>Enquiries</span>
                    </a>
                    <a href="<?= base_url('admin/customers/subscribers') ?>" class="submenu-item <?= $isSubscribersActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-bell"></i>
                        <span>Subscribers</span>
                    </a>
                    <a href="<?= base_url('admin/reviews') ?>" class="submenu-item <?= $isReviewsActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-star-half-stroke"></i>
                        <span>Reviews</span>
                    </a>
                </div>
            </div>

            <div class="sidebar-heading"><span>Website Content Management</span></div>
            <?php 
                $currUrl = current_url();
                $isContentSection = (strpos($currUrl, 'admin/faqs') !== false || strpos($currUrl, 'admin/pages') !== false || strpos($currUrl, 'admin/footer-links') !== false || strpos($currUrl, 'admin/blogs') !== false);
                $isFaqActive = (strpos($currUrl, 'admin/faqs') !== false);
                $isPagesActive = (strpos($currUrl, 'admin/pages') !== false);
                $isFooterLinksActive = (strpos($currUrl, 'admin/footer-links') !== false);
                $isBlogsActive = (strpos($currUrl, 'admin/blogs') !== false);
            ?>
            <div class="sidebar-dropdown <?= $isContentSection ? 'open' : '' ?>" id="contentDropdown" data-tooltip="Content Management">
                <a href="javascript:void(0)" class="menu-item menu-dropdown-toggle <?= $isContentSection ? 'active-parent' : '' ?>" id="contentDropdownBtn" role="button" aria-expanded="<?= $isContentSection ? 'true' : 'false' ?>" aria-controls="contentSubmenu">
                    <span class="menu-item-content">
                        <i class="fa-solid fa-file-pen"></i>
                        <span class="menu-item-text">Website Content</span>
                    </span>
                    <i class="fa-solid fa-chevron-down dropdown-chevron"></i>
                </a>
                <div class="submenu" id="contentSubmenu" style="<?= $isContentSection ? 'display: block;' : 'display: none;' ?>">
                    <div class="flyout-heading">Website Content</div>
                    <a href="<?= base_url('admin/faqs') ?>" class="submenu-item <?= $isFaqActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-circle-question"></i>
                        <span>FAQ Management</span>
                    </a>
                    <a href="<?= base_url('admin/pages') ?>" class="submenu-item <?= $isPagesActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-file-lines"></i>
                        <span>Website Pages</span>
                    </a>
                    <a href="<?= base_url('admin/footer-links') ?>" class="submenu-item <?= $isFooterLinksActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-link"></i>
                        <span>Footer Links</span>
                    </a>
                    <a href="<?= base_url('admin/blogs') ?>" class="submenu-item <?= $isBlogsActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-newspaper"></i>
                        <span>Blog Management</span>
                    </a>
                </div>
            </div>

            <div class="sidebar-heading"><span>Storefront CMS</span></div>
            <a href="<?= base_url('admin/banners') ?>" class="menu-item <?= (strpos(current_url(), 'admin/banners') !== false) ? 'active' : '' ?>" data-tooltip="Banners & Sliders">
                <i class="fa-solid fa-images"></i>
                <span class="menu-item-text">Banners & Sliders</span>
            </a>

            <div class="sidebar-heading"><span>System Settings</span></div>
            <?php 
                $currUrl = current_url();
                $isSettingsSection = (strpos($currUrl, 'admin/settings') !== false);
                $isHomepageActive = (strpos($currUrl, 'admin/settings/homepage') !== false);
                $isModulesActive = (strpos($currUrl, 'admin/settings/modules') !== false);
                $isAttributesActive = (strpos($currUrl, 'admin/settings/attributes') !== false);
                $isPaymentActive = (strpos($currUrl, 'admin/settings/payment') !== false);
                $isGeneralActive = ($isSettingsSection && !$isHomepageActive && !$isModulesActive && !$isPaymentActive && !$isAttributesActive);
            ?>
            <div class="sidebar-dropdown <?= $isSettingsSection ? 'open' : '' ?>" id="settingsDropdown" data-tooltip="Settings">
                <a href="javascript:void(0)" class="menu-item menu-dropdown-toggle <?= $isSettingsSection ? 'active-parent' : '' ?>" id="settingsDropdownBtn" role="button" aria-expanded="<?= $isSettingsSection ? 'true' : 'false' ?>" aria-controls="settingsSubmenu">
                    <span class="menu-item-content">
                        <i class="fa-solid fa-gear"></i>
                        <span class="menu-item-text">Settings</span>
                    </span>
                    <i class="fa-solid fa-chevron-down dropdown-chevron"></i>
                </a>
                <div class="submenu" id="settingsSubmenu" style="<?= $isSettingsSection ? 'display: block;' : 'display: none;' ?>">
                    <div class="flyout-heading">Settings</div>
                    <a href="<?= base_url('admin/settings/general') ?>" class="submenu-item <?= $isGeneralActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-sliders"></i>
                        <span>General Settings</span>
                    </a>
                    <a href="<?= base_url('admin/settings/homepage') ?>" class="submenu-item <?= $isHomepageActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-house"></i>
                        <span>Home Page</span>
                    </a>
                    <a href="<?= base_url('admin/settings/modules') ?>" class="submenu-item <?= $isModulesActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-cubes"></i>
                        <span>Module Setting</span>
                    </a>
                    <a href="<?= base_url('admin/settings/attributes') ?>" class="submenu-item <?= $isAttributesActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-tags"></i>
                        <span>Attributes (Color & Size)</span>
                    </a>
                    <a href="<?= base_url('admin/settings/payment') ?>" class="submenu-item <?= $isPaymentActive ? 'active' : '' ?>">
                        <i class="fa-solid fa-credit-card"></i>
                        <span>Payment Gateway</span>
                    </a>
                    <a href="<?= base_url('admin/settings/ecart') ?>" class="submenu-item <?= (strpos(current_url(), 'admin/settings/ecart') !== false) ? 'active' : '' ?>">
                        <i class="fa-solid fa-truck-fast"></i>
                        <span>eCart Logistics</span>
                    </a>
                    <a href="<?= base_url('admin/settings/shiprocket') ?>" class="submenu-item <?= (strpos(current_url(), 'admin/settings/shiprocket') !== false) ? 'active' : '' ?>">
                        <i class="fa-solid fa-rocket"></i>
                        <span>Shiprocket</span>
                    </a>
                    <a href="<?= base_url('admin/settings/whatsapp') ?>" class="submenu-item <?= (strpos(current_url(), 'admin/settings/whatsapp') !== false) ? 'active' : '' ?>">
                        <i class="fa-brands fa-whatsapp"></i>
                        <span>WhatsApp API</span>
                    </a>
                    <a href="<?= base_url('admin/settings/google') ?>" class="submenu-item <?= (strpos(current_url(), 'admin/settings/google') !== false) ? 'active' : '' ?>">
                        <i class="fa-brands fa-google"></i>
                        <span>Google Login API</span>
                    </a>
                </div>
            </div>
            <a href="<?= base_url('admin/gst-rates') ?>" class="menu-item <?= (strpos(current_url(), 'admin/gst-rates') !== false) ? 'active' : '' ?>" data-tooltip="GST Rates">
                <i class="fa-solid fa-percent"></i>
                <span class="menu-item-text">GST Settings</span>
            </a>
        </div>

        <?php 
            $adminDisplayName = session()->get('admin_name') ?? 'Administrator';
            $adminDisplayEmail = session()->get('admin_email') ?? 'Aalayam360@gmail.com';
            $adminInitials = strtoupper(substr($adminDisplayName, 0, 2));
        ?>

        <!-- Sidebar Profile Footer -->
        <div class="sidebar-footer">
            <div class="admin-profile-card">
                <a href="<?= base_url('admin/profile') ?>" class="admin-profile-clickable <?= (strpos(current_url(), 'admin/profile') !== false) ? 'active' : '' ?>" id="sidebarProfileTrigger" title="View & Edit Admin Profile">
                    <div class="admin-avatar">
                        <span id="sidebarAvatar"><?= esc($adminInitials) ?></span>
                        <span class="admin-status-dot" title="Online"></span>
                    </div>
                    <div class="admin-info">
                        <div class="admin-name" id="sidebarAdminName"><?= esc($adminDisplayName) ?></div>
                        <div class="admin-role">Super Admin <i class="fa-solid fa-key" style="font-size: 10px; margin-left: 3px; opacity: 0.7;"></i></div>
                    </div>
                </a>
                <a href="<?= base_url('admin/logout') ?>" class="admin-logout-btn" title="Sign Out" aria-label="Sign Out">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Main Content -->
    <main class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle-btn" id="sidebarMobileToggle" title="Toggle Mobile Navigation" aria-label="Toggle Navigation">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <button class="topbar-desktop-collapse" id="sidebarDesktopToggle" title="Toggle Sidebar Width" aria-label="Toggle Sidebar">
                    <i class="fa-solid fa-bars-staggered"></i>
                </button>
                <div class="topbar-breadcrumb">
                    <span class="breadcrumb-root"><?= $businessShortName ?></span>
                    <i class="fa-solid fa-angle-right breadcrumb-separator"></i>
                    <span class="topbar-title"><?= isset($title) ? esc($title) : 'Dashboard' ?></span>
                </div>
            </div>
            <div class="topbar-actions">
                <button type="button" class="sidebar-theme-cycle-btn" id="sidebarThemeCycleBtn" title="Switch sidebar color (one by one)" aria-label="Switch sidebar color">
                    <span class="theme-color-dot" id="sidebarThemeDot"></span>
                    <span class="theme-color-label" id="sidebarThemeLabel">Pink</span>
                    <i class="fa-solid fa-palette"></i>
                </button>
                <a href="<?= base_url('/') ?>" target="_blank" class="btn btn-store-view" title="View Storefront">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    <span>Live Store</span>
                </a>
                <a href="<?= base_url('admin/profile') ?>" class="topbar-user-pill <?= (strpos(current_url(), 'admin/profile') !== false) ? 'active' : '' ?>" id="topbarProfileTrigger" title="View & Edit Admin Profile">
                    <div class="user-avatar-sm" id="topbarAvatar"><?= esc($adminInitials) ?></div>
                    <span class="user-name-sm" id="topbarAdminName"><?= esc($adminDisplayName) ?></span>
                </a>
                <a href="<?= base_url('admin/logout') ?>" class="topbar-btn" title="Sign Out" aria-label="Sign Out">
                    <i class="fa-solid fa-power-off"></i>
                </a>
            </div>
        </header>

        <div class="content-area">
            <?= $this->renderSection('content') ?>
        </div>

        <footer class="admin-footer">
            <div class="admin-footer-left">
                <span>&copy; <?= date('Y') ?> <strong><?= $businessShortName ?></strong></span>
                <span class="admin-footer-sep">&middot;</span>
                <span>Admin Management Console</span>
            </div>
            <div class="admin-footer-right">
                <span class="admin-footer-badge">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>Secure Session</span>
                </span>
            </div>
        </footer>
    </main>

    <!-- Vendor Export Libraries (Excel & PDF) -->
    <script src="<?= base_url('assets/js/vendor/xlsx.full.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/vendor/jspdf.umd.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/vendor/jspdf.plugin.autotable.min.js') ?>"></script>
    <!-- SSPTEX Universal Data Table Engine (Pagination, Search, Sorting & Export) -->
    <script src="<?= base_url('assets/js/admin-datatable.js') ?>?v=<?= time() ?>"></script>
    <script src="<?= base_url('assets/js/admin-layout.js') ?>?v=<?= time() ?>"></script>
    <script>
        (function() {
            var themes = [
                { id: 'pink',     label: 'Pink',     dot: '#ec4899' },
                { id: 'charcoal', label: 'Charcoal', dot: '#1c1917' },
                { id: 'maroon',   label: 'Maroon',   dot: '#6b0f27' },
                { id: 'navy',     label: 'Navy',     dot: '#0f172a' },
                { id: 'emerald',  label: 'Emerald',  dot: '#065f46' },
                { id: 'plum',     label: 'Plum',     dot: '#581c87' },
                { id: 'ivory',    label: 'Ivory',    dot: '#e7dfd3' }
            ];
            var btn = document.getElementById('sidebarThemeCycleBtn');
            var dotEl = document.getElementById('sidebarThemeDot');
            var labelEl = document.getElementById('sidebarThemeLabel');

            function applyTheme(themeId) {
                var current = themes.find(function(t) { return t.id === themeId; }) || themes[0];
                document.documentElement.setAttribute('data-sidebar-theme', current.id);
                if (dotEl) dotEl.style.background = current.dot;
                if (labelEl) labelEl.textContent = current.label;
                try { localStorage.setItem('admin_sidebar_theme_v2', current.id); } catch (e) {}
            }

            var initial = 'pink';
            try { initial = localStorage.getItem('admin_sidebar_theme_v2') || 'pink'; } catch (e) {}
            applyTheme(initial);

            if (btn) {
                btn.addEventListener('click', function() {
                    var activeId = document.documentElement.getAttribute('data-sidebar-theme') || 'pink';
                    var idx = themes.findIndex(function(t) { return t.id === activeId; });
                    var next = themes[(idx + 1) % themes.length];
                    applyTheme(next.id);
                });
            }
        })();
    </script>
</body>
</html>
