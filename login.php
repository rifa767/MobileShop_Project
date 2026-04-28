<?php
// Start output buffering immediately to prevent "headers already sent" problems
ob_start();

session_start();
include 'db.php';

$error = "";

// Optional: disable display of notices while testing headers (uncomment if needed)
// ini_set('display_errors', 1); error_reporting(E_ALL & ~E_NOTICE);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($email === '' || $password === '') {
        $error = "Please provide email and password.";
    } else {
        // Prepare statement to safely query user
        $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $dbPass = isset($row['password']) ? $row['password'] : '';

            // Use password_verify for hashed passwords; fallback to plain-text for now
            $validPassword = false;
            if ($dbPass !== '') {
                if (password_verify($password, $dbPass)) {
                    $validPassword = true;
                } elseif ($password === $dbPass) {
                    // Transitional fallback
                    $validPassword = true;
                }
            }

            if ($validPassword) {
                // Set session values
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['role'] = $row['role'];

                // OPTIONAL DEBUG: Uncomment to inspect $row and $_SESSION (temporary)
                /*
                echo "<pre>ROW:\n";
                print_r($row);
                echo "\nSESSION:\n";
                print_r($_SESSION);
                echo "\nheaders_sent(): ";
                var_export(headers_sent());
                echo "</pre>";
                exit();
                */

                // Redirect admin users to admin panel
                if (isset($row['role']) && intval($row['role']) === 1) {
                    header("Location: admin.php");
                    exit();
                }

                // Redirect normal users to index
                header("Location: index.php");
                exit();
            } else {
                $error = "Invalid password!";
            }
        } else {
            $error = "Email not found!";
        }
    }
}

// Flush buffered output (no output should have been sent before redirects)
// Keep buffer open until script ends, then flush to avoid accidental premature output
// ob_end_flush(); // intentionally not called here so buffer persists until script end
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Login - LAZZY</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="./style.css">
</head>

<body class="bg-gray-50">
    <nav class="bg-gray-900 text-white p-4 top-0 z-50">
        <div class="container mx-auto flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold flex items-center gap-2">LAZZY</a>
        </div>
    </nav>
    <div class="bg-gray-50 flex items-center justify-center h-screen">
        <div class="bg-white p-8 rounded-lg shadow-md w-96 border">
            <h2 class="text-2xl font-bold text-center mb-6">Welcome to MiniStore</h2>

            <?php if (!empty($error)): ?>
                <p class="text-red-500 text-sm text-center mb-4"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Email</label>
                    <input type="email" name="email"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        class="w-full p-2 border rounded bg-gray-50" placeholder="Enter your email" required>
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Password</label>
                    <input type="password" name="password" class="w-full p-2 border rounded bg-gray-50"
                        placeholder="Enter your password" required>
                </div>

                <button type="submit"
                    class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-2 px-4 rounded">
                    Sign In
                </button>
            </form>

            <p class="text-center text-sm text-500 mt-4">
                <a href="./register.php">Don't have an account? <span class="font-bold">Create One</span></a>
            </p>
        </div>
    </div>

    <footer class="footer footer-horizontal footer-center bg-[black] text-primary-content p-10">
        <aside>
            <p class="font-bold">
                <span class="font-bold text-3xl p-5">LAZZY</span>
                <br />
                Providing reliable tech since 1992
            </p>
            <p>Copyright © 2025 - All right reserved</p>
        </aside>
        <nav>
            <div class="grid grid-flow-col gap-4">
                <a>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        class="fill-current">
                        <path
                            d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z">
                        </path>
                    </svg>
                </a>
                <a>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        class="fill-current">
                        <path
                            d="M19.615 3.184c-3.604-.246-11.631-.245-15.23 0-3.897.266-4.356 2.62-4.385 8.816.029 6.185.484 8.549 4.385 8.816 3.6.245 11.626.246 15.23 0 3.897-.266 4.356-2.62 4.385-8.816-.029-6.185-.484-8.549-4.385-8.816zm-10.615 12.816v-8l8 3.993-8 4.007z">
                        </path>
                    </svg>
                </a>
                <a>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        class="fill-current">
                        <path
                            d="M9 8h-3v4h3v12h5v-12h3.642l.358-4h-4v-1.667c0-.955.192-1.333 1.115-1.333h2.885v-5h-3.808c-3.596 0-5.192 1.583-5.192 4.615v3.385z">
                        </path>
                    </svg>
                </a>
            </div>
        </nav>
    </footer>



</body>

</html>