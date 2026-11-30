<?php

/**
 * partials/sidebar.php
 *
 * Renders the sidebar for the logged-in staff member.
 *
 * - The first 4 links (Dashboard, Inbox, Participated, Draft) are STATIC
 *   and always rendered.
 * - Below them, modules and menus are rendered from the DB based on the
 *   staff's role assignments.
 *
 * Requires:
 *   $pdo                  — PDO connection
 *   $_SESSION['staffid']  — staff ID string
 *
 * Safe to include even if:
 *   - staffid is missing (falls back to just the 4 static links)
 *   - staff has no roles
 *   - the DB query fails (getSidebarModulesForStaff returns [])
 */
if (!isset($conn) || !($conn instanceof PDO)) {
    // Fail safe: don't fatal on missing $pdo; render static only.
    $sidebarModules = [];
} else {
    $staffid = isset($_SESSION['staffid']) ? (string)$_SESSION['staffid'] : '';
    $sidebarModules = getSidebarModulesForStaff($conn, $staffid);
}

/** Escape helper — kept local so the partial is self-contained. */
$e = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};

?>
<aside class="sidebar" id="sidebar">
  <nav class="sidebar-nav">

    <!-- ─── STATIC LINKS (always visible) ─────────────────────── -->
    <a href="<?= date('YmdHis') ?>" class="nav-link" data-page="dashboard" data-description="Dashboard Overview">
      <i class="fa fa-tachometer"></i><span>Dashboard</span>
    </a>
    <a href="<?= date('YmdHis') ?>" class="nav-link" data-page="inbox" data-description="My Inbox">
      <i class="fa-regular fa-envelope"></i><span>Inbox</span>
    </a>
    <a href="<?= date('YmdHis') ?>" class="nav-link" data-page="participated" data-description="Participated Items">
      <i class="fa-regular fa-star"></i><span>Participated</span>
    </a>
    <a href="<?= date('YmdHis') ?>" class="nav-link" data-page="draft" data-description="Draft Items">
      <i class="fa-regular fa-file-lines"></i><span>Draft</span>
    </a>

    <?php if (!empty($sidebarModules)): ?>
      <div class="nav-sep"></div>

      <!-- ─── DYNAMIC MODULES (from DB) ──────────────────────── -->
      <?php foreach ($sidebarModules as $module): ?>
        <div class="nav-group" data-module="<?= $e($module['code']) ?>">
          <button class="nav-link nav-parent" data-toggle>
            <i class="fa-solid <?= $e($module['icon']) ?>"></i>
            <span><?= $e($module['name']) ?></span>
            <i class="fa-solid fa-chevron-down chev"></i>
          </button>
          <div class="nav-sub-wrap">
            <ul class="nav-sub">
              <?php foreach ($module['menus'] as $menu): ?>
                <li>
                  <a href="<?= date('YmdHis') ?>"
                     class="nav-link"
                     data-page="<?= $e($menu['route']) ?>"
                     data-description="<?= $e($menu['description']) ?>">
                    <i class="fa-solid <?= $e($menu['icon']) ?>"></i><span><?= $e($menu['name']) ?></span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

  </nav>
</aside>