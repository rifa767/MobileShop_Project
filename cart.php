<?php
session_start();
include 'db.php'; // must set $conn (MySQLi)

// Read cart
$cart_items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

// Fetch products in cart (keyed by id)
$products = [];
if (!empty($cart_items)) {
    $ids = implode(',', array_map('intval', array_keys($cart_items)));
    $sql = "SELECT * FROM products WHERE id IN ($ids)";
    $res = $conn->query($sql);
    while ($r = $res->fetch_assoc()) {
        $products[(int)$r['id']] = $r;
    }
}

// helper escape
function e($v)
{
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Cart — LAZZY</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="./style.css">
    <style>
        /* ensure numbers don't wrap and look consistent */
        .money {
            white-space: nowrap;
        }
    </style>
</head>

<body class="bg-gray-50">

    <nav class="bg-gray-900 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold">LAZZY</a>
            <div class="flex items-center gap-10">
                <a href="index.php" class="text-sm">Continue Shopping</a>
                <a href="cart.php">Cart <span class="bg-orange-500 text-white rounded-full text-xs px-2 ml-2"><?php echo array_sum($cart_items) ?: 0; ?></span></a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto p-6">
        <h1 class="text-3xl font-bold mb-6">Shopping Cart</h1>

        <?php if (empty($products)): ?>
            <div class="bg-white p-6 rounded shadow text-gray-600">Your cart is empty.</div>
        <?php else: ?>
            <?php
            $total = 0;
            foreach ($cart_items as $pid_str => $qty):
                $pid = (int)$pid_str;
                if (!isset($products[$pid])) continue;
                $p = $products[$pid];
                $price = (float)$p['price'];
                $subtotal = $price * (int)$qty;
                $total += $subtotal;

                // image handling
                $imgField = $p['image'] ?? '';
                $imgSrc = '';
                if (!empty($imgField)) {
                    if (filter_var($imgField, FILTER_VALIDATE_URL)) {
                        $imgSrc = $imgField;
                    } else {
                        $clean = preg_replace('#^uploads/#', '', $imgField);
                        if (file_exists(__DIR__ . '/uploads/' . $clean)) {
                            $imgSrc = 'uploads/' . $clean;
                        } elseif (file_exists(__DIR__ . '/' . $imgField)) {
                            $imgSrc = $imgField;
                        }
                    }
                }
            ?>
                <!-- row: use flex with left content flexible and right column fixed width -->
                <div class="bg-white p-4 rounded-xl shadow mb-4 flex items-start justify-between">
                    <!-- LEFT: product info (flex-grow) -->
                    <div class="flex items-start gap-4 flex-1 min-w-0">
                        <?php if ($imgSrc): ?>
                            <img src="<?php echo e($imgSrc); ?>" alt="<?php echo e($p['name']); ?>" class="w-20 h-20 object-cover rounded shrink-0">
                        <?php else: ?>
                            <div class="w-20 h-20 bg-gray-100 rounded flex items-center justify-center text-xs text-gray-500 shrink-0">No Img</div>
                        <?php endif; ?>

                        <div class="min-w-0">
                            <div class="font-semibold text-sm truncate"><?php echo e($p['name']); ?></div>
                            <div class="text-sm text-gray-500">Brand: <?php echo e($p['brand'] ?? '—'); ?></div>
                            <div class="text-sm text-gray-600 mt-1">BDT <?php echo number_format($price); ?></div>
                        </div>
                    </div>

                    <!-- RIGHT: controls & subtotal (fixed width so alignment stays) -->
                    <div class="flex flex-col items-end ml-6 w-64">
                        <div class="flex items-center gap-3">
                            <!-- Decrement form -->
                            <form method="POST" action="cart_action.php" class="inline-block">
                                <input type="hidden" name="action" value="update_qty">
                                <input type="hidden" name="id" value="<?php echo $pid; ?>">
                                <input type="hidden" name="qty" value="<?php echo max(1, (int)$qty - 1); ?>">
                                <button type="submit" class="px-3 py-1 bg-gray-100 rounded">−</button>
                            </form>

                            <!-- Quantity update form (user can type and submit) -->
                            <form method="POST" action="cart_action.php" class="inline-block">
                                <input type="hidden" name="action" value="update_qty">
                                <input type="hidden" name="id" value="<?php echo $pid; ?>">
                                <input type="number" name="qty" min="1" value="<?php echo (int)$qty; ?>" class="w-16 text-center border rounded p-1" />

                            </form>

                            <!-- Increment form -->
                            <form method="POST" action="cart_action.php" class="inline-block">
                                <input type="hidden" name="action" value="update_qty">
                                <input type="hidden" name="id" value="<?php echo $pid; ?>">
                                <input type="hidden" name="qty" value="<?php echo (int)$qty + 1; ?>">
                                <button type="submit" class="px-3 py-1 bg-gray-100 rounded">+</button>
                            </form>
                        </div>

                        <div class="flex items-center gap-4 mt-3 w-full justify-between">
                            <form method="POST" action="cart_action.php" class="inline-block">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="id" value="<?php echo $pid; ?>">
                                <button type="submit" class="text-red-600 underline">Remove</button>
                            </form>

                            <!-- RIGHT-ALIGNED SUBTOTAL (fixed width, no wrap) -->
                            <div class="font-bold money text-right">BDT <?php echo number_format($subtotal); ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Order summary -->
            <div class="bg-white p-4 rounded-xl shadow">
                <!-- use rows with label and an aligned value with fixed min-width -->
                <div class="flex justify-between items-center mb-2">
                    <div>Subtotal</div>
                    <div class="money">BDT <?php echo number_format($total); ?></div>
                </div>
                <div class="flex justify-between items-center mb-2">
                    <div>Shipping</div>
                    <div class="text-green-600">FREE</div>
                </div>
                <hr class="my-3" />
                <div class="flex justify-between items-center font-bold text-lg">
                    <div>Order Total</div>
                    <div class="money">BDT <?php echo number_format($total); ?></div>
                </div>

                <div class="mt-4">
                    <form method="POST" action="checkout_clear.php">
                        <input type="hidden" name="action" value="checkout">
                        <input type="hidden" name="grand_total" value="<?php echo (float)$total; ?>">
                        <button type="submit" class="bg-orange-500 text-white px-5 py-2 rounded-2xl">Proceed to Checkout</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <footer class="footer footer-horizontal footer-center bg-[black] text-primary-content p-10 text-center text-gray-100">
        <aside>
            <p class="font-bold">
                <span class="font-bold text-3xl p-5">LAZZY</span>
                <br />
                Providing reliable tech service since 2020
            </p>
            <p>Copyright © 2025 - All right reserved</p>
        </aside>
    </footer>

</body>

</html>