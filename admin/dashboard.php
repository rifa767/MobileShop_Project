<?php
session_start();
include '../db.php'; // Goes up one level to find db.php

// --- 1. Security: Kick out non-admins ---
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// --- 2. Handle Add Product ---
$msg = "";
if (isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $category = $_POST['category'];
    $brand = $_POST['brand'];
    
    // Image Upload
    $target = "../uploads/" . basename($_FILES['image']['name']);
    $image = $_FILES['image']['name'];
    
    if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
        $stmt = $conn->prepare("INSERT INTO products (name, price, category, brand, image_url) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sdsss", $name, $price, $category, $brand, $image);
        $stmt->execute();
        $msg = "Product Added Successfully!";
    } else {
        $msg = "Image upload failed.";
    }
}

// --- 3. Handle Delete Product ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM products WHERE id=$id");
    header("Location: dashboard.php"); // Refresh page
}

// --- 4. Handle Order Status Update ---
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    $conn->query("UPDATE orders SET status='$status' WHERE id=$order_id");
    header("Location: dashboard.php");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <div class="w-64 bg-gray-900 text-white p-6 flex flex-col justify-between">
            <div>
                <h2 class="text-2xl font-bold mb-8">Admin Panel</h2>
                <nav>
                    <a href="#products" class="block py-2 px-4 rounded hover:bg-gray-800">Manage Products</a>
                    <a href="#orders" class="block py-2 px-4 rounded hover:bg-gray-800">Order Tracking</a>
                </nav>
            </div>
            <a href="../index.php" class="text-gray-400 hover:text-white">Back to Shop &rarr;</a>
        </div>

        <div class="flex-1 p-10 overflow-y-auto">
            
            <div id="products" class="mb-12">
                <h1 class="text-3xl font-bold mb-6">Add New Product</h1>
                <div class="bg-white p-6 rounded-lg shadow border">
                    <?php if($msg): ?><p class="text-green-500 mb-4 font-bold"><?php echo $msg; ?></p><?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data" class="grid grid-cols-2 gap-4">
                        <input type="text" name="name" placeholder="Product Name" class="border p-2 rounded" required>
                        <input type="number" name="price" placeholder="Price (₹)" class="border p-2 rounded" required>
                        
                        <select name="category" class="border p-2 rounded">
                            <option value="Electronics">Electronics</option>
                            <option value="Wearables">Wearables</option>
                            <option value="Cameras">Cameras</option>
                        </select>

                        <select name="brand" class="border p-2 rounded">
                            <option value="Apple">Apple</option>
                            <option value="Samsung">Samsung</option>
                            <option value="Sony">Sony</option>
                            <option value="Xiaomi">Xiaomi</option>
                        </select>
                        
                        <input type="file" name="image" class="border p-2 rounded col-span-2" required>
                        <button type="submit" name="add_product" class="bg-orange-500 text-white p-2 rounded col-span-2 font-bold hover:bg-orange-600">Add Product</button>
                    </form>
                </div>

                <div class="mt-8 bg-white rounded-lg shadow overflow-hidden">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-200">
                            <tr>
                                <th class="p-3">ID</th>
                                <th class="p-3">Name</th>
                                <th class="p-3">Price</th>
                                <th class="p-3">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $res = $conn->query("SELECT * FROM products ORDER BY id DESC LIMIT 5");
                            while($row = $res->fetch_assoc()): 
                            ?>
                            <tr class="border-b">
                                <td class="p-3"><?php echo $row['id']; ?></td>
                                <td class="p-3"><?php echo $row['name']; ?></td>
                                <td class="p-3">₹<?php echo $row['price']; ?></td>
                                <td class="p-3">
                                    <a href="dashboard.php?delete=<?php echo $row['id']; ?>" class="text-red-500 hover:underline" onclick="return confirm('Are you sure?')">Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="orders">
                <h1 class="text-3xl font-bold mb-6">User Order Tracking</h1>
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-800 text-white">
                            <tr>
                                <th class="p-4">Order ID</th>
                                <th class="p-4">Customer</th>
                                <th class="p-4">Total</th>
                                <th class="p-4">Current Status</th>
                                <th class="p-4">Update Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $order_sql = "SELECT orders.id, users.name, orders.total_amount, orders.status 
                                          FROM orders JOIN users ON orders.user_id = users.id ORDER BY orders.id DESC";
                            $orders = $conn->query($order_sql);
                            
                            while($order = $orders->fetch_assoc()): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-4">#<?php echo $order['id']; ?></td>
                                <td class="p-4 font-bold"><?php echo $order['name']; ?></td>
                                <td class="p-4">₹<?php echo number_format($order['total_amount']); ?></td>
                                <td class="p-4">
                                    <span class="px-2 py-1 rounded text-xs font-bold uppercase
                                        <?php echo $order['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'; ?>">
                                        <?php echo $order['status']; ?>
                                    </span>
                                </td>
                                <td class="p-4">
                                    <form method="POST" class="flex gap-2">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <select name="status" class="border rounded text-sm p-1">
                                            <option value="pending">Pending</option>
                                            <option value="shipped">Shipped</option>
                                            <option value="delivered">Delivered</option>
                                            <option value="cancelled">Cancelled</option>
                                        </select>
                                        <button type="submit" name="update_status" class="bg-blue-500 text-white px-2 rounded text-sm">Update</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</body>
</html>