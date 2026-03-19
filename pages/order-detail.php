<?php
require_once __DIR__ . '/../includes/config.php';
require_login();

$id     = $_GET['id'] ?? '';
$result = api_request('GET', '/orders/' . urlencode($id), [], true);
$order  = $result['body']['data']['order'] ?? null;

if (!$order) {
    set_flash('error', 'Order not found.');
    header('Location: /rg-trading-php/pages/orders.php');
    exit;
}

$page_title = 'Order ' . $order['order_number'] . ' — ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<div style="max-width:680px;margin:0 auto;">
  <div class="page-header">
    <h1>Order #<?= h($order['order_number']) ?></h1>
    <p><a href="/rg-trading-php/pages/orders.php" style="color:#3182ce;">← Back to My Orders</a></p>
  </div>

  <!-- Status Bar -->
  <div style="background:#fff;border-radius:12px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,0.07);margin-bottom:20px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
    <div>
      <div style="font-size:11px;color:#718096;font-weight:600;text-transform:uppercase;margin-bottom:4px;">Order Status</div>
      <span class="badge badge-<?= h($order['status']) ?>" style="font-size:13px;padding:5px 14px;"><?= h($order['status']) ?></span>
    </div>
    <div>
      <div style="font-size:11px;color:#718096;font-weight:600;text-transform:uppercase;margin-bottom:4px;">Payment</div>
      <span class="badge badge-<?= h($order['payment_status']) ?>" style="font-size:13px;padding:5px 14px;"><?= h($order['payment_status']) ?></span>
    </div>
    <div>
      <div style="font-size:11px;color:#718096;font-weight:600;text-transform:uppercase;margin-bottom:4px;">Ordered On</div>
      <strong><?= date('F d, Y', strtotime($order['ordered_at'])) ?></strong>
    </div>
    <div>
      <div style="font-size:11px;color:#718096;font-weight:600;text-transform:uppercase;margin-bottom:4px;">Payment Method</div>
      <strong><?= h(str_replace('_', ' ', $order['payment_method'] ?? 'N/A')) ?></strong>
    </div>
  </div>

  <!-- Order Items -->
  <div style="background:#fff;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.07);margin-bottom:20px;overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid #edf2f7;font-weight:700;color:#1a365d;">Items Ordered</div>
    <table style="width:100%;border-collapse:collapse;font-size:13px;">
      <thead>
        <tr style="background:#f7fafc;">
          <th style="padding:10px 16px;text-align:left;color:#718096;font-weight:600;">Product</th>
          <th style="padding:10px 16px;text-align:center;color:#718096;font-weight:600;">Qty</th>
          <th style="padding:10px 16px;text-align:right;color:#718096;font-weight:600;">Unit Price</th>
          <th style="padding:10px 16px;text-align:right;color:#718096;font-weight:600;">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($order['items'] ?? [] as $item): ?>
          <tr style="border-top:1px solid #edf2f7;">
            <td style="padding:12px 16px;">
              <div style="font-weight:600;"><?= h($item['product_name']) ?></div>
              <div style="font-size:11px;color:#a0aec0;">Model: <?= h($item['model_number']) ?></div>
            </td>
            <td style="padding:12px 16px;text-align:center;"><?= $item['quantity'] ?></td>
            <td style="padding:12px 16px;text-align:right;"><?= format_price($item['unit_price']) ?></td>
            <td style="padding:12px 16px;text-align:right;font-weight:700;"><?= format_price($item['total_price']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <!-- Totals -->
    <div style="padding:16px 20px;border-top:1px solid #edf2f7;background:#f7fafc;">
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
        <span style="color:#718096;">Subtotal</span>
        <span><?= format_price($order['subtotal']) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
        <span style="color:#718096;">Shipping Fee</span>
        <span><?= $order['shipping_fee'] > 0 ? format_price($order['shipping_fee']) : 'FREE' ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:16px;font-weight:700;border-top:1px solid #e2e8f0;padding-top:10px;margin-top:8px;">
        <span>Total</span>
        <span style="color:#1a365d;"><?= format_price($order['total_amount']) ?></span>
      </div>
    </div>
  </div>

  <!-- Notes -->
  <?php if (!empty($order['notes'])): ?>
    <div style="background:#fff;border-radius:12px;padding:18px 20px;box-shadow:0 2px 8px rgba(0,0,0,0.07);">
      <div style="font-weight:700;color:#1a365d;margin-bottom:8px;">Notes</div>
      <p style="font-size:13px;color:#4a5568;"><?= h($order['notes']) ?></p>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
