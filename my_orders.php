<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>My Orders</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">

    <nav class="bg-gray-900 text-white p-4 flex justify-between items-center">
        <a href="index.php" class="text-2xl font-bold">🛒 ministore</a>
        <div>
            <span class="mr-4">Hello, <?php echo $_SESSION['user_name']; ?></span>
            <a href="logout.php" class="text-orange-400">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-10 p-6">
        <h1 class="text-3xl font-bold mb-6">My Order History</h1>
        
        <div class="bg-white rounded shadow overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="p-4">Order #</th>
                        <th class="p-4">Date</th>
                        <th class="p-4">Total</th>
                        <th class="p-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr class="border-b">
                        <td class="p-4">#<?php echo $row['id']; ?></td>
                        <td class="p-4"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                        <td class="p-4 font-bold">₹<?php echo number_format($row['total_amount']); ?></td>
                        <td class="p-4">
                            <span class="px-3 py-1 rounded-full text-sm 
                                <?php echo $row['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'; ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <?php if($result->num_rows == 0): ?>
                <p class="p-6 text-center text-gray-500">You haven't placed any orders yet.</p>
            <?php endif; ?>
        </div>
        
        <a href="index.php" class="block mt-6 text-blue-600 hover:underline">&larr; Back to Shop</a>
    </div>

</body>
</html>