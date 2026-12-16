<?php
require_once __DIR__ . '/bootstrap.php';

if (!AuthService::isAuthenticated()) {
    header('Location: ' . gogo_url('login'));
    exit;
}

$currentUser = AuthService::currentUser();
$dataService = new BackofficeDataService();
$initialData = $dataService->getAllData();

include __DIR__ . '/components/head.php';
?>
<div class="flex h-screen overflow-hidden">
  <?php include __DIR__ . '/components/sidebar.php'; ?>

  <!-- MAIN CONTENT CONTAINER -->
  <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
    <?php include __DIR__ . '/components/topbar.php'; ?>

    <!-- DASHBOARD CONTENT SCROLLABLE AREA -->
    <main class="flex-1 overflow-y-auto p-4 sm:p-6">
      <?php
      $views = [
          'dashboard',
          'users',
          'stores',
          'pins',
          'categories',
          'reviews',
          'promotions',
          'reports',
          'settings',
          'audit',
          'documents',
      ];
      foreach ($views as $viewName) {
          include __DIR__ . '/views/' . $viewName . '.php';
      }
      ?>
    </main>
  </div>
</div>
<?php
include __DIR__ . '/components/modals.php';
include __DIR__ . '/components/scripts.php';
