<?php
include 'db.php';

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Check if email already exists
    $check = $conn->query("SELECT id FROM users WHERE email='$email'");
    if ($check->num_rows > 0) {
        $msg = "Email already exists!";
    } else {
        // Insert new user (Note: In a real app, hash the password!)
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'user')");
        $stmt->bind_param("sss", $name, $email, $password);

        if ($stmt->execute()) {
            header("Location: login.php"); // Redirect to login after success
            exit();
        } else {
            $msg = "Error creating account.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Create Account - LAZZY</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body>
    <nav class="bg-gray-900 text-white p-4 top-0 z-50">
        <div class="container mx-auto flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold flex items-center gap-2">LAZZY</a>
        </div>
    </nav>
    <div class="bg-gray-50 flex items-center justify-center h-screen">
        <div class="bg-white p-8 rounded-lg shadow-md w-96 border">
            <h2 class="text-2xl font-bold text-center mb-6">Create Account</h2>
            <?php if ($msg) echo "<p class='text-red-500 text-center mb-4'>$msg</p>"; ?>

            <form method="POST">
                <input type="text" name="name" class="w-full p-2 mb-4 border rounded" placeholder="Full Name" required>
                <input type="email" name="email" class="w-full p-2 mb-4 border rounded" placeholder="Email Address" required>
                <input type="password" name="password" class="w-full p-2 mb-6 border rounded" placeholder="Password" required>

                <button type="submit" class="w-full bg-gray-900 text-white py-2 rounded hover:bg-gray-800">Sign Up</button>
            </form>
            <p class="text-center mt-4 text-sm">Already have an account? <a href="login.php" class="text-orange-500">Sign In</a></p>
        </div>
    </div>
    <footer class="footer footer-horizontal footer-center bg-[black] text-primary-content p-10 text-gray-100 text-center">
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