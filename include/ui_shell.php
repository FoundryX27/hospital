<?php
// Shared dashboard layout shell
function hms_render_shell_start(array $opts): void {
    $role = $opts['role'] ?? 'patient';
    $userName = $opts['userName'] ?? 'User';
    $userSub = $opts['userSub'] ?? ucfirst($role);
    $pageHeading = $opts['pageHeading'] ?? 'Dashboard';
    $breadcrumb = $opts['breadcrumb'] ?? 'Home';
    $activeKey = $opts['activeKey'] ?? 'overview';
    $navGroups = $opts['navGroups'] ?? [];
    $logoutUrl = $opts['logoutUrl'] ?? ($role === 'patient' ? 'logout.php' : 'logout1.php');
    $initials = hms_initials($userName);
    ?>
    <div class="hms-shell">
      <div class="hms-sidebar-backdrop" id="hmsSidebarBackdrop"></div>

      <aside class="hms-sidebar" id="hmsSidebar">
        <a href="foundryx.php" class="hms-sidebar-brand justify-content-start">
          <img src="assets/brand/foundryx-mark.png" alt="foundryX" style="width:34px;height:34px;object-fit:contain;flex-shrink:0;">
          <span class="brand-text fw-bold" style="font-size:1.15rem;letter-spacing:-0.02em;color:#fff;">foundry<span style="color:#00BFA5;">X</span></span>
        </a>

        <nav class="hms-sidebar-nav">
          <?php foreach ($navGroups as $groupLabel => $items): ?>
            <div class="hms-nav-group-label"><?php echo e($groupLabel); ?></div>
            <?php foreach ($items as $item):
                $isActive = ($item['key'] ?? '') === $activeKey;
            ?>
              <a href="<?php echo e($item['href']); ?>"
                 class="hms-side-link <?php echo $isActive ? 'active' : ''; ?>"
                 title="<?php echo e($item['label']); ?>">
                <i data-lucide="<?php echo e($item['icon']); ?>" class="icon-md"></i>
                <span class="nav-text"><?php echo e($item['label']); ?></span>
              </a>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </nav>

        <div class="hms-sidebar-footer">
          <div class="d-flex align-items-center gap-2 px-2 mb-2">
            <div class="hms-avatar hms-avatar-sm"><?php echo e($initials); ?></div>
            <div class="profile-text overflow-hidden">
              <div class="text-white fw-semibold text-truncate" style="font-size:0.84rem;"><?php echo e($userName); ?></div>
              <div class="text-truncate" style="font-size:0.72rem;color:#94A3B8;"><?php echo e($userSub); ?></div>
            </div>
          </div>
          <a href="<?php echo e($logoutUrl); ?>" class="hms-side-link text-danger" title="Sign Out">
            <i data-lucide="log-out" class="icon-md"></i>
            <span class="nav-text">Sign Out</span>
          </a>
        </div>
      </aside>

      <div class="hms-main">
        <header class="hms-topbar">
          <div class="d-flex align-items-center gap-3 min-w-0">
            <button type="button" class="hms-icon-btn" data-sidebar-toggle aria-label="Toggle sidebar">
              <i data-lucide="panel-left" class="icon-sm"></i>
            </button>
            <div class="min-w-0">
              <h1 class="h5 mb-0 text-truncate" style="font-size:1.05rem;"><?php echo e($pageHeading); ?></h1>
              <div class="text-secondary d-none d-sm-block" style="font-size:0.76rem;"><?php echo e($breadcrumb); ?></div>
            </div>
          </div>

          <div class="d-flex align-items-center gap-2">
            <a href="index.php" class="hms-icon-btn d-none d-md-inline-flex" title="Visit Public Website">
              <i data-lucide="globe" class="icon-sm"></i>
            </a>
            <button type="button" class="hms-icon-btn" data-theme-toggle aria-label="Toggle dark mode">
              <i data-lucide="moon" class="icon-sm"></i>
            </button>
            <div class="dropdown">
              <button class="btn d-flex align-items-center gap-2 p-1 pe-2 rounded-pill border"
                      style="background:var(--hms-surface);border-color:var(--hms-border)!important;"
                      data-bs-toggle="dropdown" aria-expanded="false">
                <span class="hms-avatar hms-avatar-sm"><?php echo e($initials); ?></span>
                <span class="d-none d-md-block text-start lh-sm">
                  <span class="d-block fw-semibold" style="font-size:0.8rem;color:var(--hms-text);"><?php echo e($userName); ?></span>
                  <span class="d-block" style="font-size:0.7rem;color:var(--hms-text-secondary);"><?php echo e($userSub); ?></span>
                </span>
                <i data-lucide="chevron-down" class="icon-xs text-secondary"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-sm p-2 mt-2" style="min-width:190px;">
                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="index.php"><i data-lucide="home" class="icon-sm"></i>Public Website</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger" href="<?php echo e($logoutUrl); ?>"><i data-lucide="log-out" class="icon-sm"></i>Sign Out</a></li>
              </ul>
            </div>
          </div>
        </header>

        <main class="hms-content">
    <?php
}

function hms_render_shell_end(): void {
    ?>
        </main>
      </div>
    </div>
    <?php
}
