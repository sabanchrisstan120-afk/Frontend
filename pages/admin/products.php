<?php
require_once __DIR__ . '/../../includes/config.php';
require_admin();

$search = trim($_GET['search'] ?? '');
$page   = max(1, intval($_GET['page'] ?? 1));
$params = http_build_query(array_filter(['search' => $search, 'page' => $page, 'limit' => 15]));

$result     = api_request('GET', '/products?' . $params);
$products   = $result['body']['data']['products']   ?? [];
$pagination = $result['body']['data']['pagination'] ?? [];
$total_pages = ceil(($pagination['total'] ?? 0) / 15);

// Handle stock adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_product_id'])) {
    $adj_result = api_request('PATCH', '/products/' . $_POST['adjust_product_id'] . '/stock', [
        'adjustment' => intval($_POST['adjustment']),
        'reason'     => $_POST['reason'] ?? 'Manual adjustment',
    ], true);
    set_flash($adj_result['status'] === 200 ? 'success' : 'error',
              $adj_result['body']['message'] ?? 'Stock adjustment failed.');
    header('Location: /rg-trading-php/pages/admin/products.php');
    exit;
}

// Handle soft delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product_id'])) {
    $del_result = api_request('DELETE', '/products/' . $_POST['delete_product_id'], [], true);
    set_flash($del_result['status'] === 200 ? 'success' : 'error',
              $del_result['body']['message'] ?? 'Could not deactivate product.');
    header('Location: /rg-trading-php/pages/admin/products.php');
    exit;
}

$page_title = 'Products — Admin — ' . APP_NAME;
include __DIR__ . '/../../includes/header.php';
?>

<div class="admin-layout">
  <div class="admin-sidebar">
    <div class="sidebar-title">Admin Panel</div>
    <a href="/rg-trading-php/pages/admin/dashboard.php"><span class="icon">📊</span> Dashboard</a>
    <a href="/rg-trading-php/pages/admin/products.php" class="active"><span class="icon">❄️</span> Products</a>
    <a href="/rg-trading-php/pages/admin/orders.php"><span class="icon">📦</span> Orders</a>
    <a href="/rg-trading-php/pages/admin/users.php"><span class="icon">👥</span> Users</a>
    <a href="/rg-trading-php/index.php"><span class="icon">🏪</span> View Store</a>
  </div>

  <div class="admin-main">
    <div class="admin-header">
      <h1>Products</h1>
      <p>Manage aircon inventory and stock levels</p>
    </div>

    <!-- Search -->
    <form method="GET" class="search-bar">
      <input type="text" name="search" placeholder="Search by name, brand, or model..." value="<?= h($search) ?>">
      <button type="submit">Search</button>
      <?php if ($search): ?>
        <a href="/rg-trading-php/pages/admin/products.php" style="padding:9px 14px;background:#e2e8f0;border-radius:8px;font-size:13px;color:#4a5568;">Clear</a>
      <?php endif; ?>
    </form>

    <div class="admin-card">
      <div class="admin-card-header">
        <h3>All Products (<?= $pagination['total'] ?? 0 ?>)</h3>
      </div>
      <div class="admin-card-body" style="padding:0;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Model</th>
              <th>Brand</th>
              <th>Price</th>
              <th>Stock</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <tr>
                <td>
                  <div style="font-weight:600;"><?= h($p['name']) ?></div>
                  <div style="font-size:11px;color:#a0aec0;"><?= h($p['category'] ?? '') ?></div>
                </td>
                <td style="font-size:12px;color:#718096;"><?= h($p['model_number']) ?></td>
                <td><?= h($p['brand']) ?></td>
                <td><strong><?= format_price($p['price']) ?></strong></td>
                <td>
                  <span style="color:<?= $p['stock_qty'] <= 5 ? '#e53e3e' : '#38a169' ?>;font-weight:600;">
                    <?= $p['stock_qty'] ?>
                  </span>
                </td>
                <td>
                  <span class="badge" style="background:<?= $p['is_active'] ? '#c6f6d5' : '#fed7d7' ?>;color:<?= $p['is_active'] ? '#276749' : '#9b2c2c' ?>;">
                    <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
                  </span>
                </td>
                <td>
                  <div style="display:flex;gap:6px;">
                    <!-- Stock Adjust Form -->
                    <form method="POST" style="display:flex;gap:4px;">
                      <input type="hidden" name="adjust_product_id" value="<?= h($p['id']) ?>">
                      <input type="hidden" name="reason" value="Admin adjustment">
                      <input type="number" name="adjustment" placeholder="±qty" style="width:60px;padding:3px 6px;border:1px solid #e2e8f0;border-radius:6px;font-size:12px;" required>
                      <button type="submit" class="btn-sm btn-sm-green">Stock</button>
                    </form>
                    <!-- Delete -->
                    <?php if ($p['is_active']): ?>
                      <form method="POST">
                        <input type="hidden" name="delete_product_id" value="<?= h($p['id']) ?>">
                        <button type="submit" class="btn-sm btn-sm-red"
                                data-confirm="Deactivate '<?= h(addslashes($p['name'])) ?>'?">
                          Deactivate
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($products)): ?>
              <tr><td colspan="7" style="text-align:center;color:#a0aec0;padding:30px;">No products found</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
      <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
          <?php if ($i === $page): ?>
            <span class="active"><?= $i ?></span>
          <?php else: ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
          <?php endif; ?>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
