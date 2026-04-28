<?php
session_start();
include 'db.php';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Order Confirmed — LAZZY</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 text-slate-800">

    <nav class="bg-gray-900 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold">LAZZY</a>
            <div class="flex items-center gap-10">

                <a href="index.php" class="text-sm">Continue Shopping</a>
            </div>
        </div>
    </nav>

    <main class="min-h-screen flex items-center justify-center p-6">
        <div class="max-w-3xl w-full bg-white rounded-xl shadow-lg p-10 text-center">
            <!-- hero image / checkmark -->

            <div class="mx-auto mb-6 w-24 h-24">
                <!-- using uploaded image path; system will transform the local path to a URL -->
                <img src="./assests/circle_15644765.png" alt="success" class="w-full h-full object-contain">
            </div>
            <h1 class="text-3xl md:text-4xl font-extrabold mb-3">Thank you for your order!</h1>
            <p class="text-slate-600 mb-4">
                Your order has been placed successfully.
            </p>


        </div>
    </main>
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