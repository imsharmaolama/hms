<?php
/**
 * Authenticated application shell: collapsible sidebar + top bar.
 * Expects $pageTitle to be set before inclusion.
 */
require_login();
$u = current_user();
$role = user_role();
$current = basename($_SERVER['SCRIPT_NAME']);

/** Navigation definition keyed by route, with the roles allowed to see it. */
$nav = [
    ['file' => 'dashboard.php',     'label' => 'Dashboard',     'icon' => 'grid-1x2-fill',      'roles' => ['admin','doctor','receptionist','patient']],
    ['file' => 'appointments.php',  'label' => 'Appointments',  'icon' => 'calendar2-check-fill','roles' => ['admin','doctor','receptionist','patient']],
    ['file' => 'patients.php',      'label' => 'Patients',      'icon' => 'people-fill',        'roles' => ['admin','doctor','receptionist']],
    ['file' => 'doctors.php',       'label' => 'Doctors',       'icon' => 'person-badge-fill',  'roles' => ['admin','receptionist','patient']],
    ['file' => 'departments.php',   'label' => 'Departments',   'icon' => 'diagram-3-fill',     'roles' => ['admin']],
    ['file' => 'prescriptions.php', 'label' => 'Prescriptions', 'icon' => 'capsule',            'roles' => ['admin','doctor','patient']],
    ['file' => 'pharmacy.php',      'label' => 'Pharmacy',      'icon' => 'capsule-pill',       'roles' => ['admin','doctor','receptionist']],
    ['file' => 'billing.php',       'label' => 'Billing',       'icon' => 'receipt',            'roles' => ['admin','receptionist','patient']],
];

$initials = strtoupper(mb_substr($u['full_name'] ?? '?', 0, 1));
include __DIR__ . '/head.php';
?>
<div class="app-shell">
    <!-- ===================== Sidebar ===================== -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <a href="<?= url('dashboard.php') ?>" class="brand">
                <span class="brand-logo"><i class="bi bi-heart-pulse-fill"></i></span>
                <span class="brand-text"><?= e(APP_NAME) ?></span>
            </a>
            <button class="sidebar-close d-lg-none" id="sidebarClose" aria-label="Close menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <?php foreach ($nav as $item): ?>
                <?php if (!in_array($role, $item['roles'], true)) { continue; } ?>
                <a href="<?= url($item['file']) ?>"
                   class="nav-link <?= $current === $item['file'] ? 'active' : '' ?>">
                    <i class="bi bi-<?= e($item['icon']) ?>"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="<?= url('profile.php') ?>" class="nav-link <?= $current === 'profile.php' ? 'active' : '' ?>">
                <i class="bi bi-gear-fill"></i><span>Profile &amp; Settings</span>
            </a>
            <a href="<?= url('logout.php') ?>" class="nav-link text-danger-soft">
                <i class="bi bi-box-arrow-right"></i><span>Sign out</span>
            </a>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- ===================== Main ===================== -->
    <div class="app-main">
        <header class="topbar">
            <button class="topbar-toggle d-lg-none" id="sidebarToggle" aria-label="Open menu">
                <i class="bi bi-list"></i>
            </button>
            <div class="topbar-title">
                <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
                <p class="text-muted d-none d-sm-block"><?= e(date('l, F j, Y')) ?></p>
            </div>
            <div class="topbar-actions">
                <span class="role-chip role-<?= e($role) ?>"><i class="bi bi-shield-check"></i><?= e(label($role)) ?></span>
                <div class="dropdown">
                    <button class="user-btn" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar"><?= e($initials) ?></span>
                        <span class="d-none d-md-inline user-name"><?= e($u['full_name']) ?></span>
                        <i class="bi bi-chevron-down d-none d-md-inline"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><span class="dropdown-item-text small text-muted"><?= e($u['email']) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= url('profile.php') ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item text-danger" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i>Sign out</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="app-content">
            <?php foreach (take_flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show shadow-sm" role="alert" data-aos="fade-down">
                    <?= e($f['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
