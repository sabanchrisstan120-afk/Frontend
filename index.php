<?php
require_once __DIR__ . '/includes/config.php';

// ── Filters from query string ─────────────────────────────────────────────────
$search    = trim($_GET['search']   ?? '');
$category  = trim($_GET['category'] ?? '');
$brand     = trim($_GET['brand']    ?? '');
$sort      = $_GET['sort']          ?? 'created_at';
$page      = max(1, intval($_GET['page'] ?? 1));
$limit     = 12;

// ── Build query string for API ────────────────────────────────────────────────
$params = http_build_query(array_filter([
    'search'   => $search,
    'category' => $category,
    'brand'    => $brand,
    'sort'     => $sort,
    'page'     => $page,
    'limit'    => $limit,
]));

$result     = api_request('GET', '/products?' . $params);
$products   = $result['body']['data']['products']   ?? [];
$pagination = $result['body']['data']['pagination'] ?? [];
$total      = $pagination['total'] ?? 0;
$total_pages = ceil($total / $limit);

// ── Categories for filter dropdown ───────────────────────────────────────────
$cat_result = api_request('GET', '/products/categories');
$categories = $cat_result['body']['data']['categories'] ?? [];

$page_title = 'Products — ' . APP_NAME;
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <h1>Air Conditioner Models</h1>
  <p>Browse our complete lineup of quality aircon units</p>
</div>

<!-- Filter Bar -->
<form method="GET" class="filter-bar">
  <input type="text" name="search" placeholder="Search by name or model..." value="<?= h($search) ?>">
  <select name="category">
    <option value="">All Categories</option>
    <?php foreach ($categories as $cat): ?>
      <option value="<?= h($cat['slug']) ?>" <?= $category === $cat['slug'] ? 'selected' : '' ?>>
        <?= h($cat['name']) ?> (<?= $cat['product_count'] ?>)
      </option>
    <?php endforeach; ?>
  </select>
  <select name="sort">
    <option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>Newest</option>
    <option value="price"      <?= $sort === 'price'      ? 'selected' : '' ?>>Price: Low to High</option>
    <option value="name"       <?= $sort === 'name'       ? 'selected' : '' ?>>Name A–Z</option>
  </select>
  <button type="submit">Filter</button>
  <?php if ($search || $category || $brand): ?>
    <a href="/rg-trading-php/index.php" style="padding:8px 14px;background:#e2e8f0;border-radius:8px;font-size:13px;color:#4a5568;">Clear</a>
  <?php endif; ?>
</form>

<!-- Results Count -->
<?php if ($total > 0): ?>
  <p style="font-size:13px;color:#718096;margin-bottom:16px;">Showing <?= count($products) ?> of <?= $total ?> products</p>
<?php endif; ?>

<!-- Products Grid -->
<?php if (empty($products)): ?>
  <div class="empty-state">
    <div class="icon">❄️</div>
    <p>No products found. Try adjusting your filters.</p>
  </div>
<?php else: ?>
  <div class="products-grid">
    <?php foreach ($products as $p): ?>
      <div class="product-card">
        <div class="product-img">❄️</div>
        <div class="product-body">
          <div class="product-brand"><?= h($p['brand']) ?></div>
          <div class="product-name"><?= h($p['name']) ?></div>
          <div class="product-model">Model: <?= h($p['model_number']) ?></div>
          <div class="product-specs">
            <?php if ($p['horsepower']): ?>
              <span class="spec-tag"><?= h($p['horsepower']) ?>HP</span>
            <?php endif; ?>
            <?php if ($p['energy_rating']): ?>
              <span class="spec-tag">⭐ <?= h($p['energy_rating']) ?></span>
            <?php endif; ?>
            <?php if ($p['category']): ?>
              <span class="spec-tag"><?= h($p['category']) ?></span>
            <?php endif; ?>
          </div>
          <div class="product-footer">
            <div>
              <div class="product-price"><?= format_price($p['price']) ?></div>
              <?php if ($p['stock_qty'] <= 5 && $p['stock_qty'] > 0): ?>
                <span class="stock-low">Only <?= $p['stock_qty'] ?> left!</span>
              <?php elseif ($p['stock_qty'] === 0): ?>
                <span class="stock-low">Out of stock</span>
              <?php else: ?>
                <span class="stock-ok">In stock</span>
              <?php endif; ?>
            </div>
            <?php if (is_logged_in() && $p['stock_qty'] > 0): ?>
              <a href="/rg-trading-php/pages/checkout.php?product_id=<?= h($p['id']) ?>&qty=1">
                <button class="btn-add-cart">Order</button>
              </a>
            <?php elseif (!is_logged_in()): ?>
              <a href="/rg-trading-php/login.php">
                <button class="btn-add-cart">Login to Order</button>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php if ($total_pages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">← Prev</a>
      <?php endif; ?>
      <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <?php if ($i === $page): ?>
          <span class="active"><?= $i ?></span>
        <?php else: ?>
          <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>
      <?php if ($page < $total_pages): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next →</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
