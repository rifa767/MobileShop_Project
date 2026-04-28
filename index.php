<?php
session_start(); // single session_start
include 'db.php'; // must set $conn = new mysqli(...)

// Helper to build query strings while preserving existing GET params
function buildQuery($overrides = [])
{
    $params = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return http_build_query($params);
}

// --- Read filters from GET (sanitize)
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$brand_filter    = isset($_GET['brand']) ? trim($_GET['brand']) : '';
$sort_option     = isset($_GET['sort']) ? trim($_GET['sort']) : '';
$search_query    = isset($_GET['q']) ? trim($_GET['q']) : '';

// Build SQL safely by escaping values
$where = " WHERE 1=1 ";
if ($category_filter !== '' && $category_filter !== 'All') {
    $cat = $conn->real_escape_string($category_filter);
    $where .= " AND category = '{$cat}'";
}
if ($brand_filter !== '') {
    $br = $conn->real_escape_string($brand_filter);
    $where .= " AND brand = '{$br}'";
}
if ($search_query !== '') {
    $sq = $conn->real_escape_string($search_query);
    $where .= " AND name LIKE '%{$sq}%'";
}

$orderBy = " ORDER BY id DESC ";
switch ($sort_option) {
    case 'price_low':
        $orderBy = " ORDER BY price ASC";
        break;
    case 'price_high':
        $orderBy = " ORDER BY price DESC";
        break;
    case 'name_asc':
        $orderBy = " ORDER BY name ASC";
        break;
    case 'name_desc':
        $orderBy = " ORDER BY name DESC";
        break;
    case 'default':
    case '':
    default:
        $orderBy = " ORDER BY id DESC";
        break;
}

$sql = "SELECT * FROM products" . $where . $orderBy;
$result = $conn->query($sql);
$total_products = $result ? $result->num_rows : 0;

// helper for safe output
function e($v)
{
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>LAZZY - Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@5" rel="stylesheet" type="text/css" />
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="./style.css">

</head>

<body class="bg-gray-50">

    <nav class="bg-gray-900 text-white p-4 top-0 z-50">
        <div class="container mx-auto flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold flex items-center gap-2">LAZZY</a>

            <!-- Search form preserves category/brand/sort when searching -->
            <form action="index.php" method="GET" class="w-1/3 flex">
                <input type="text" name="q" value="<?php echo e($search_query); ?>"
                    placeholder="Search brands, products..."
                    class=" bg-white p-2 rounded-l w-full text-black focus:outline-none">
                <!-- preserve category, brand and sort when searching -->
                <input type="hidden" name="category" value="<?php echo e($category_filter); ?>">
                <input type="hidden" name="brand" value="<?php echo e($brand_filter); ?>">
                <input type="hidden" name="sort" value="<?php echo e($sort_option); ?>">
                <button type="submit" class="bg-orange-500 px-4 rounded-r hover:bg-orange-600">Search</button>
            </form>

            <div class="flex gap-4 items-center">
                <?php if (isset($_SESSION['user_id'])): ?>

                    <a href="logout.php" class="text-sm bg-gray-700 px-2 py-1 rounded">Logout</a>
                <?php else: ?>
                    <button onclick="window.location.href='login.php'" class=" text-white p-5">Sign in</button>
                <?php endif; ?>

                <a href="cart.php" class="relative">
                    🛒 <span
                        class="absolute -top-2 -right-2 bg-orange-500 rounded-full text-xs w-5 h-5 flex items-center justify-center">
                        <?php echo isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0; ?>
                    </span>
                </a>
            </div>
        </div>
    </nav>

    <div class="flex justify-around bg-gray-200 items-center p-5">
        <div class="carousel h-[60vh] w-[50vw] rounded-2xl">
            <div id="slide1" class="carousel-item relative  w-full">
                <img src="./assests/img1.jpg" class="w-full" />
                <div class="absolute left-5 right-5 top-1/2 flex -translate-y-1/2 transform justify-between">
                    <a href="#slide4" class="btn btn-circle">❮</a>
                    <a href="#slide2" class="btn btn-circle">❯</a>
                </div>
            </div>
            <div id="slide2" class="carousel-item relative w-full">
                <img src="./assests/img2.jpg" class="w-full" />
                <div class="absolute left-5 right-5 top-1/2 flex -translate-y-1/2 transform justify-between">
                    <a href="#slide1" class="btn btn-circle">❮</a>
                    <a href="#slide3" class="btn btn-circle">❯</a>
                </div>
            </div>
            <div id="slide3" class="carousel-item relative w-full">
                <img src="./assests/img3.jpg" class="w-full" />
                <div class="absolute left-5 right-5 top-1/2 flex -translate-y-1/2 transform justify-between">
                    <a href="#slide2" class="btn btn-circle">❮</a>
                    <a href="#slide4" class="btn btn-circle">❯</a>
                </div>
            </div>
            <div id="slide4" class="carousel-item relative w-full">
                <img src="./assests/img4.jpg" class="w-full" />
                <div class="absolute left-5 right-5 top-1/2 flex -translate-y-1/2 transform justify-between">
                    <a href="#slide3" class="btn btn-circle">❮</a>
                    <a href="#slide1" class="btn btn-circle">❯</a>
                </div>
            </div>
        </div>
        <div class="flex-col py-5 gap-10 justify-between">
            <div class="mb-2"><img class="h-[30vh] w-[30vw] rounded-2xl" src="./assests/ipad-air-m3.jpg"
                    alt="ipadimage"></div>
            <div><img class="h-[30vh] w-[30vw] rounded-2xl" src="./assests/img10.jpg" alt="ipadimage"></div>
        </div>
    </div>

    <div class="container  mx-auto mt-8 flex gap-6 p-5 items-start">
        <aside class="w-1/4 hidden md:block sticky top-24">
            <div class="bg-gray-200 p-6 rounded-lg shadow-sm border mb-4">
                <h3 class="font-bold mb-3 border-b pb-2">Category</h3>
                <ul class="space-y-2 text-black">
                    <?php
                    // Define categories and brands arrays (could be fetched from DB)
                    $categories = ['All', 'Smartphone', 'Smartwatch', 'Earphone'];
                    foreach ($categories as $cat):
                        // build link preserving other params
                        $href = 'index.php?' . buildQuery([
                            'category' => ($cat === 'All' ? 'All' : $cat),
                            'brand'    => isset($_GET['brand']) ? $_GET['brand'] : null,
                            'q'        => isset($_GET['q']) ? $_GET['q'] : null,
                            'sort'     => isset($_GET['sort']) ? $_GET['sort'] : null
                        ]);
                        $isActive = ($cat === 'All') ? ($category_filter === 'All' || $category_filter === '') : ($category_filter === $cat);
                    ?>
                        <li>
                            <a href="<?php echo e($href); ?>"
                                class="<?php echo ($isActive ? 'text-orange-500 font-bold' : 'hover:text-orange-500'); ?>">
                                <?php echo e($cat === 'All' ? 'All Categories' : $cat); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="bg-gray-200 p-6 rounded-lg shadow-sm border">
                <h3 class="font-bold mb-3 border-b pb-2">Brand</h3>
                <ul class="space-y-2 text-black">
                    <?php
                    $brands = ['Apple', 'Samsung', 'Realme', 'Xiaomi', 'Oneplus'];
                    foreach ($brands as $b):
                        // Preserve category / search / sort when clicking brand
                        $href = 'index.php?' . buildQuery([
                            'brand'    => $b,
                            'category' => isset($_GET['category']) ? $_GET['category'] : null,
                            'q'        => isset($_GET['q']) ? $_GET['q'] : null,
                            'sort'     => isset($_GET['sort']) ? $_GET['sort'] : null
                        ]);
                        $isActive = ($brand_filter === $b);
                    ?>
                        <li>
                            <a href="<?php echo e($href); ?>"
                                class="<?php echo ($isActive ? 'text-orange-500 font-bold' : 'hover:text-orange-500'); ?>">
                                <?php echo e($b); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>

        <main class="w-full md:w-3/4">
            <div class="flex justify-between items-center mb-6 bg-gray-200 p-4 rounded-lg shadow-sm border">
                <p class="text-black">Found <span class="font-bold text-black"><?php echo (int)$total_products; ?></span> products</p>

                <!-- Sort form: preserve current search/category/brand when changing sort -->
                <form action="index.php" method="GET">
                    <input type="hidden" name="q" value="<?php echo e($search_query); ?>">
                    <input type="hidden" name="category" value="<?php echo e($category_filter); ?>">
                    <input type="hidden" name="brand" value="<?php echo e($brand_filter); ?>">
                    <select name="sort" onchange="this.form.submit()" class="border p-2 rounded bg-gray-200 text-sm">
                        <option value="default" <?php echo ($sort_option === '' || $sort_option === 'default') ? 'selected' : ''; ?>>Default (Newest)</option>
                        <option value="price_low" <?php echo ($sort_option === 'price_low') ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo ($sort_option === 'price_high') ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="name_asc" <?php echo ($sort_option === 'name_asc') ? 'selected' : ''; ?>>Name: A → Z</option>
                        <option value="name_desc" <?php echo ($sort_option === 'name_desc') ? 'selected' : ''; ?>>Name: Z → A</option>
                    </select>
                </form>
            </div>

            <?php if ($total_products > 0 && $result): ?>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition border p-4 group">
                            <div class="h-48 bg-gray-100 rounded-lg mb-4 overflow-hidden flex items-center justify-center relative">
                                <?php
                                // IMAGE HANDLING - use DB column `image`
                                $imgField = $row['image'] ?? '';

                                $imgSrc = '';
                                if (!empty($imgField)) {
                                    // If DB contains a full URL, use it directly
                                    if (filter_var($imgField, FILTER_VALIDATE_URL)) {
                                        $imgSrc = $imgField;
                                    } else {
                                        // Normalize: remove leading "uploads/" if present to avoid "uploads/uploads/..." situations
                                        $clean = preg_replace('#^uploads/#', '', $imgField);

                                        // Local relative path we will use in img src
                                        $localPath = 'uploads/' . $clean;

                                        // Check filesystem path for existence
                                        if (file_exists(__DIR__ . '/' . $localPath)) {
                                            $imgSrc = $localPath;
                                        } elseif (file_exists(__DIR__ . '/' . $imgField)) {
                                            // fallback if DB had a different relative path
                                            $imgSrc = $imgField;
                                        } else {
                                            $imgSrc = '';
                                        }
                                    }
                                }
                                ?>

                                <?php if ($imgSrc): ?>
                                    <img src="<?php echo e($imgSrc); ?>" alt="<?php echo e($row['name']); ?>" class="h-full object-cover w-full">
                                <?php else: ?>
                                    <span class="text-gray-400 text-xs">No Image</span>
                                <?php endif; ?>

                                <span class="absolute top-2 left-2 bg-black/70 text-white text-xs px-2 py-1 rounded">
                                    <?php echo e($row['brand'] ?? 'Generic'); ?>
                                </span>
                            </div>

                            <h3 class="font-semibold text-lg mb-1 truncate"><?php echo e($row['name']); ?></h3>
                            <p class="text-xs text-gray-500 mb-2 uppercase"><?php echo e($row['category'] ?? 'General'); ?></p>

                            <div class="flex justify-between items-end mt-4">
                                <p class="text-red-500 font-bold text-xl">BDT<?php echo number_format((float)$row['price']); ?></p>
                                <form method="POST" action="cart_action.php">
                                    <input type="hidden" name="product_id" value="<?php echo (int)$row['id']; ?>">
                                    <button type="submit" name="add_to_cart"
                                        class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg font-medium text-sm">Buy</button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="p-6 bg-white rounded shadow-sm">
                    <p class="text-gray-600">No products found matching your filters.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <footer class="footer footer-horizontal footer-center bg-[black] text-primary-content p-10">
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