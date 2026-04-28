<?php
session_start();
include 'db.php'; // make sure this file sets up $conn = new mysqli(...);

// Security: Redirect if not admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 1) {
    header("Location: login.php");
    exit();
}

// Category + Brand List (you can later load from DB instead)
$categories = ["Smartphone", "Smartwatch", "Earphone"];
$brands = ["Samsung", "Apple", "Xiaomi", "Oneplus", "Realme"];

// Helper to sanitize output
function e($v)
{
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

$msg = null;
$errors = [];

// ---------- HANDLE EDIT FORM LOAD ----------
$editing = false;
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    if ($edit_id > 0) {
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $edit_id);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $res->num_rows) {
                $edit_product = $res->fetch_assoc();
                $editing = true;
            }
            $stmt->close();
        }
    }
}

// ---------- Handle Add Product WITH Image Upload ----------
if (isset($_POST['add_product'])) {
    // Collect and validate inputs
    $name = trim($_POST['name'] ?? '');
    $price = $_POST['price'] ?? '';
    $desc = trim($_POST['desc'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $brand = trim($_POST['brand'] ?? '');

    if ($name === '') $errors[] = "Product name is required.";
    if ($price === '' || !is_numeric($price)) $errors[] = "Valid price is required.";
    if ($category === '') $errors[] = "Please select a category.";
    if ($brand === '') $errors[] = "Please select a brand.";

    // Image validation
    if (!isset($_FILES['product_image']) || $_FILES['product_image']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "Product image is required.";
    }

    $target_file = null;
    if (empty($errors)) {
        $target_dir = __DIR__ . "/uploads";
        if (!is_dir($target_dir)) {
            if (!mkdir($target_dir, 0755, true)) {
                $errors[] = "Failed to create uploads directory.";
            }
        }

        $img = $_FILES['product_image'];
        if ($img['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Image upload error (code {$img['error']}).";
        } else {
            // Limit file size (e.g., 5MB)
            $maxSize = 5 * 1024 * 1024;
            if ($img['size'] > $maxSize) {
                $errors[] = "Image is too large. Max 5MB allowed.";
            } else {
                // Validate mime type using finfo
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($img['tmp_name']);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!array_key_exists($mime, $allowed)) {
                    $errors[] = "Unsupported image type. Allowed: JPEG, PNG, WEBP.";
                } else {
                    // generate unique filename
                    $ext = $allowed[$mime];
                    $unique = time() . "_" . bin2hex(random_bytes(6));
                    $filename = $unique . "." . $ext;
                    $target_file = "uploads/" . $filename; // path stored in DB (relative)
                    $dest_path = $target_dir . "/" . $filename;

                    if (!move_uploaded_file($img['tmp_name'], $dest_path)) {
                        $errors[] = "Failed to move uploaded file.";
                    }
                }
            }
        }
    }

    if (empty($errors)) {
        // Prepare insert - use prepared statements for safety
        $sql = "INSERT INTO products (name, price, description, category, brand, image) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            $msg = "DB prepare error: " . $conn->error;
        } else {
            // price as float
            $price_val = (float)$price;
            $stmt->bind_param('sdssss', $name, $price_val, $desc, $category, $brand, $target_file);
            if ($stmt->execute()) {
                $msg = "Product added successfully!";
                // Clear POST data so form resets
                $_POST = [];
            } else {
                $msg = "DB insert error: " . $stmt->error;
                // If insert failed, attempt to remove uploaded file to avoid orphan
                if ($target_file && file_exists(__DIR__ . "/" . $target_file)) {
                    @unlink(__DIR__ . "/" . $target_file);
                }
            }
            $stmt->close();
        }
    } else {
        // If there are errors and an uploaded file was moved, remove it to avoid orphan file.
        if (!empty($target_file) && file_exists(__DIR__ . "/" . $target_file)) {
            @unlink(__DIR__ . "/" . $target_file);
        }
    }
}

// ---------- Handle Edit Product WITH optional Image Upload ----------
if (isset($_POST['edit_product']) && isset($_POST['product_id'])) {
    $edit_id = intval($_POST['product_id']);
    // Collect and validate inputs
    $name = trim($_POST['name'] ?? '');
    $price = $_POST['price'] ?? '';
    $desc = trim($_POST['desc'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $brand = trim($_POST['brand'] ?? '');

    if ($name === '') $errors[] = "Product name is required.";
    if ($price === '' || !is_numeric($price)) $errors[] = "Valid price is required.";
    if ($category === '') $errors[] = "Please select a category.";
    if ($brand === '') $errors[] = "Please select a brand.";

    // Load existing image path
    $oldImage = '';
    $stmt = $conn->prepare("SELECT image FROM products WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $edit_id);
        $stmt->execute();
        $stmt->bind_result($oldImage);
        $stmt->fetch();
        $stmt->close();
    }

    $newImagePath = $oldImage; // default keep old
    // If a new file was uploaded, validate & move it, then remove old
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $img = $_FILES['product_image'];
        if ($img['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Image upload error (code {$img['error']}).";
        } else {
            $maxSize = 5 * 1024 * 1024;
            if ($img['size'] > $maxSize) {
                $errors[] = "Image is too large. Max 5MB allowed.";
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($img['tmp_name']);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!array_key_exists($mime, $allowed)) {
                    $errors[] = "Unsupported image type. Allowed: JPEG, PNG, WEBP.";
                } else {
                    // prepare upload
                    $ext = $allowed[$mime];
                    $unique = time() . "_" . bin2hex(random_bytes(6));
                    $filename = $unique . "." . $ext;
                    $target_file = "uploads/" . $filename;
                    $dest_path = __DIR__ . "/uploads/" . $filename;
                    if (!is_dir(__DIR__ . "/uploads")) {
                        @mkdir(__DIR__ . "/uploads", 0755, true);
                    }
                    if (!move_uploaded_file($img['tmp_name'], $dest_path)) {
                        $errors[] = "Failed to move uploaded file.";
                    } else {
                        $newImagePath = $target_file;
                        // delete old image file if it exists and is different
                        if (!empty($oldImage) && file_exists(__DIR__ . "/" . $oldImage) && $oldImage !== $newImagePath) {
                            @unlink(__DIR__ . "/" . $oldImage);
                        }
                    }
                }
            }
        }
    }

    // If no validation errors, update DB
    if (empty($errors)) {
        $sql = "UPDATE products SET name = ?, price = ?, description = ?, category = ?, brand = ?, image = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            $msg = "DB prepare error: " . $conn->error;
        } else {
            $price_val = (float)$price;
            $stmt->bind_param('sdssssi', $name, $price_val, $desc, $category, $brand, $newImagePath, $edit_id);
            if ($stmt->execute()) {
                $msg = "Product updated successfully!";
                // refresh edit_product data
                $editing = true;
                $stmt->close();
                header("Location: admin.php?edit=" . $edit_id . "&updated=1");
                exit();
            } else {
                $msg = "DB update error: " . $stmt->error;
                $stmt->close();
            }
        }
    } else {
        // if there were errors and we uploaded a new file, remove it to avoid orphaning (only if newImagePath != oldImage)
        if (!empty($newImagePath) && $newImagePath !== $oldImage && file_exists(__DIR__ . "/" . $newImagePath)) {
            @unlink(__DIR__ . "/" . $newImagePath);
        }
    }
}

// Handle Delete Product
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Fetch image path to remove file
    $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $stmt->bind_result($imgPath);
            if ($stmt->fetch() && $imgPath) {
                $localPath = __DIR__ . "/" . $imgPath;
                if (file_exists($localPath)) {
                    @unlink($localPath); // ignore errors
                }
            }
        }
        $stmt->close();
    }

    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: admin.php");
    exit();
}

// Fetch products for listing
$products = [];
$res = $conn->query("SELECT * FROM products ORDER BY id DESC");
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $products[] = $r;
    }
    $res->free();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Admin Dashboard</title>
</head>

<body class="bg-gray-50 text-gray-800">

    <nav class="bg-gray-900 text-white p-4 top-0 z-50">
        <div class="container mx-auto flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold flex items-center gap-2">LAZZY</a>
            <div>
                <a href="logout.php" class="text-sm text-gray-200 hover:text-white">Logout</a>
            </div>
        </div>
    </nav>

    <nav class="bg-gray-200 shadow p-4 flex justify-between items-center px-10">
        <h1 class=" text-xl font-bold text-black">Admin Dashboard</h1>
    </nav>

    <div class="container mx-auto p-6 grid grid-cols-1 md:grid-cols-3 gap-6">

        <div class="bg-gray-200 p-6 rounded shadow col-span-1 h-fit">
            <?php if ($editing && $edit_product): ?>
                <h2 class="text-lg font-bold mb-4">Edit Product (#<?= e($edit_product['id']) ?>)</h2>
            <?php else: ?>
                <h2 class="text-lg font-bold mb-4">Add New Mobile</h2>
            <?php endif; ?>

            <?php if ($msg): ?>
                <p class="text-green-600 mb-3 text-sm font-bold"><?= e($msg) ?></p>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-300 text-red-800 px-3 py-2 mb-4 rounded text-sm">
                    <?php foreach ($errors as $err) echo "<div>" . e($err) . "</div>"; ?>
                </div>
            <?php endif; ?>

            <!-- Add / Edit Form -->
            <?php if ($editing && $edit_product): ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="product_id" value="<?= e($edit_product['id']) ?>">
                    <label class="block text-sm font-medium text-gray-700">Product Name</label>
                    <input type="text" name="name" required value="<?= e($edit_product['name']) ?>" class="w-full mb-3 p-2 border rounded">

                    <label class="block text-sm font-medium text-gray-700">Price (BDT)</label>
                    <input type="number" name="price" required step="0.01" value="<?= e($edit_product['price']) ?>" class="w-full mb-3 p-2 border rounded">

                    <label class="block text-sm font-medium text-gray-700">Category</label>
                    <select name="category" required class="w-full mb-3 p-2 border rounded">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= ($edit_product['category'] === $cat) ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="block text-sm font-medium text-gray-700">Brand</label>
                    <select name="brand" required class="w-full mb-3 p-2 border rounded">
                        <option value="">Select Brand</option>
                        <?php foreach ($brands as $br): ?>
                            <option value="<?= e($br) ?>" <?= ($edit_product['brand'] === $br) ? 'selected' : '' ?>><?= e($br) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="desc" class="w-full mb-3 p-2 border rounded"><?= e($edit_product['description']) ?></textarea>

                    <label class="block text-sm font-medium text-gray-700">Product Image (leave empty to keep current)</label>
                    <input type="file" name="product_image" accept="image/*" class="w-full mb-4 p-2 border rounded bg-gray-50">

                    <?php if (!empty($edit_product['image']) && file_exists(__DIR__ . '/' . $edit_product['image'])): ?>
                        <div class="mb-3">
                            <img src="<?= e($edit_product['image']) ?>" alt="current image" class="w-32 h-32 object-cover rounded border">
                        </div>
                    <?php endif; ?>

                    <button type="submit" name="edit_product" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700">Save Changes</button>
                    <a href="admin.php" class="mt-2 inline-block text-sm text-gray-600">Cancel</a>
                </form>
            <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <label class="block text-sm font-medium text-gray-700">Product Name</label>
                    <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>" class="w-full mb-3 p-2 border rounded">

                    <label class="block text-sm font-medium text-gray-700">Price (BDT)</label>
                    <input type="number" name="price" required step="0.01" value="<?= e($_POST['price'] ?? '') ?>" class="w-full mb-3 p-2 border rounded">

                    <label class="block text-sm font-medium text-gray-700">Category</label>
                    <select name="category" required class="w-full mb-3 p-2 border rounded">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= (isset($_POST['category']) && $_POST['category'] === $cat) ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="block text-sm font-medium text-gray-700">Brand</label>
                    <select name="brand" required class="w-full mb-3 p-2 border rounded">
                        <option value="">Select Brand</option>
                        <?php foreach ($brands as $br): ?>
                            <option value="<?= e($br) ?>" <?= (isset($_POST['brand']) && $_POST['brand'] === $br) ? 'selected' : '' ?>><?= e($br) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="desc" class="w-full mb-3 p-2 border rounded"><?= e($_POST['desc'] ?? '') ?></textarea>

                    <label class="block text-sm font-medium text-gray-700">Product Image</label>
                    <input type="file" name="product_image" accept="image/*" required class="w-full mb-4 p-2 border rounded bg-gray-50">

                    <button type="submit" name="add_product" class="w-full bg-green-500 text-white py-2 rounded hover:bg-green-600">Add Product</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="bg-white p-6 rounded shadow col-span-1 md:col-span-2 overflow-x-auto">
            <h2 class="text-lg font-bold mb-4">Product Management</h2>
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-100 text-sm text-gray-600">
                        <th class="p-3">Image</th>
                        <th class="p-3">Name</th>
                        <th class="p-3">Category</th>
                        <th class="p-3">Brand</th>
                        <th class="p-3">Price</th>
                        <th class="p-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td class="p-3" colspan="6">No products found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $row): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-3">
                                    <?php if (!empty($row['image']) && file_exists(__DIR__ . "/" . $row['image'])): ?>
                                        <img src="<?= e($row['image']) ?>" class="w-12 h-12 object-cover rounded border" alt="<?= e($row['name']) ?>">
                                    <?php elseif (!empty($row['image'])): ?>
                                        <!-- image path stored but file missing -->
                                        <img src="<?= e($row['image']) ?>" onerror="this.style.display='none'" class="w-12 h-12 object-cover rounded border" alt="">
                                    <?php else: ?>
                                        <div class="w-12 h-12 bg-gray-100 flex items-center justify-center text-xs text-gray-500 rounded">No Img</div>
                                    <?php endif; ?>
                                </td>
                                <td class="p-3 font-medium"><?= e($row['name']) ?></td>
                                <td class="p-3"><?= e($row['category']) ?></td>
                                <td class="p-3"><?= e($row['brand']) ?></td>
                                <td class="p-3">Tk. <?= e($row['price']) ?></td>
                                <td class="p-3 flex gap-3">
                                    <a href="admin.php?edit=<?= (int)$row['id'] ?>" class="text-blue-600 hover:underline text-sm">Edit</a>
                                    <a href="admin.php?delete=<?= (int)$row['id'] ?>" class="text-red-500 hover:underline text-sm" onclick="return confirm('Are you sure?')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>