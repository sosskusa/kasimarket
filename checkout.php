<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$current = current_user();
$product_id = (int)($_GET['product_id'] ?? $_POST['product_id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT p.*, u.full_name AS seller_name, u.user_id AS seller_id
     FROM products p
     JOIN users u ON u.user_id = p.seller_id
     WHERE p.product_id = ? AND p.status = "active"'
);
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) { header('Location: ' . BASE_URL . '/index.php'); exit; }
if ($product['seller_id'] == $current['user_id']) {
    set_flash('error', 'You cannot buy your own listing.');
    header('Location: ' . BASE_URL . '/product.php?id=' . $product_id);
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $qty           = max(1, (int)($_POST['quantity'] ?? 1));
    $street        = trim($_POST['delivery_street'] ?? '');
    $suburb        = trim($_POST['delivery_suburb'] ?? '');
    $city          = trim($_POST['delivery_city'] ?? '');
    $postal        = trim($_POST['delivery_postal'] ?? '');
    $method        = $_POST['delivery_method'] ?? 'pickup';
    $payment_method = $_POST['payment_method'] ?? 'eft';

    if ($qty > $product['quantity']) {
        $error = 'Quantity exceeds available stock.';
    } else {
        $total = $product['price'] * $qty;

        $pdo->beginTransaction();
        try {
            // Create order
            $stmt = $pdo->prepare(
                'INSERT INTO orders
                    (buyer_id, seller_id, product_id, quantity, unit_price, total_amount,
                     delivery_street, delivery_suburb, delivery_city, delivery_postal, delivery_method, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
            );
            $stmt->execute([
                $current['user_id'], $product['seller_id'], $product['product_id'],
                $qty, $product['price'], $total,
                $street, $suburb, $city, $postal, $method
            ]);
            $order_id = $pdo->lastInsertId();

            // Simulated payment (would call PayFast / Yoco / Ozow here)
            $reference = 'KAS-' . strtoupper(bin2hex(random_bytes(4)));
            $pdo->prepare(
                'INSERT INTO payments (order_id, amount, payment_method, payment_reference, status, paid_at)
                 VALUES (?, ?, ?, ?, "completed", NOW())'
            )->execute([$order_id, $total, $payment_method, $reference]);

            // Mark order as paid
            $pdo->prepare('UPDATE orders SET status = "paid" WHERE order_id = ?')->execute([$order_id]);

            // Decrement product stock
            $pdo->prepare('UPDATE products SET quantity = quantity - ? WHERE product_id = ?')
                ->execute([$qty, $product['product_id']]);

            // If stock reaches 0, mark as sold
            if ($product['quantity'] - $qty <= 0) {
                $pdo->prepare('UPDATE products SET status = "sold" WHERE product_id = ?')
                    ->execute([$product['product_id']]);
            }

            $pdo->commit();
            set_flash('success', 'Order placed! Reference: ' . $reference);
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        } catch (Exception $ex) {
            $pdo->rollBack();
            $error = 'Could not place order: ' . $ex->getMessage();
        }
    }
}

$page_title = 'Checkout';
include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="form-card">
        <h1>Checkout</h1>
        <p class="sub">You're buying <strong><?= e($product['title']) ?></strong> from <strong><?= e($product['seller_name']) ?></strong>.</p>

        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

        <div class="alert alert-info" style="display:flex; justify-content: space-between; align-items: center;">
            <span>Unit price: <strong><?= money($product['price']) ?></strong></span>
            <span>Available: <?= (int)$product['quantity'] ?></span>
        </div>

        <form method="post" action="<?= BASE_URL ?>/checkout.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">

            <div class="form-row">
                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input class="form-control" type="number" id="quantity" name="quantity"
                           value="1" min="1" max="<?= (int)$product['quantity'] ?>" required>
                </div>
                <div class="form-group">
                    <label for="delivery_method">Delivery method</label>
                    <select class="form-control" id="delivery_method" name="delivery_method" required>
                        <option value="pickup">Collect from seller</option>
                        <option value="delivery">Deliver to me</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="delivery_street">Street address</label>
                <input class="form-control" type="text" id="delivery_street" name="delivery_street" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="delivery_suburb">Suburb / Township</label>
                    <input class="form-control" type="text" id="delivery_suburb" name="delivery_suburb" required>
                </div>
                <div class="form-group">
                    <label for="delivery_city">City</label>
                    <input class="form-control" type="text" id="delivery_city" name="delivery_city" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="delivery_postal">Postal code</label>
                    <input class="form-control" type="text" id="delivery_postal" name="delivery_postal" maxlength="10">
                </div>
                <div class="form-group">
                    <label for="payment_method">Payment method</label>
                    <select class="form-control" id="payment_method" name="payment_method" required>
                        <option value="eft">EFT bank transfer</option>
                        <option value="mobile_money">Mobile money</option>
                        <option value="card">Debit / credit card</option>
                    </select>
                </div>
            </div>

            <div class="alert alert-warning" style="margin-top: 16px;">
                <strong>Prototype notice:</strong> No real money is moved. This simulates the payment gateway integration for the academic prototype.
            </div>

            <button class="btn btn-block btn-accent" type="submit">
                Pay <?= money($product['price']) ?> &amp; place order
            </button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
