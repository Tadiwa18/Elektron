<?php
session_start();
require_once '../login/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $condition_status = $_POST['condition_status'];
    $category = $_POST['category'];
    $location = trim($_POST['location']);

    // Image upload - path relative to ELEKTRON root
    $imagePath = '';
    
    if (!empty($_FILES['image']['name'])) {
        // Go up from Products/ to ELEKTRON/, then into uploads/products/
        $uploadDir = __DIR__ . '/uploads/products/';
        
        // Create folder if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        // Clean filename
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image']['name']));
        
        // Full server path for moving file
        $targetFile = $uploadDir . $fileName;
        
        // Relative path for database (from ELEKTRON root)
        $imagePath = 'Products/uploads/products/' . $fileName;
        
        // Validate
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $fileType = mime_content_type($_FILES['image']['tmp_name']);
        
        if (!in_array($fileType, $allowedTypes)) {
            $error = "Only JPG, PNG, WEBP, GIF images allowed";
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $error = "Image must be under 5MB";
        } elseif (!move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            $error = "Failed to save image. Check folder permissions.";
        }
    }

    if (empty($error)) {
        if (empty($title) || empty($price) || empty($condition_status)) {
            $error = "Title, price, and condition are required";
        } elseif (empty($imagePath)) {
            $error = "A product image is required";
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (user_id, title, description, price, condition_status, category, image, location) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_SESSION['user_id'],
                $title,
                $description,
                $price,
                $condition_status,
                $category,
                $imagePath,
                $location
            ]);
            $success = "Product listed successfully!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Start Selling - Elektron</title>
    <link rel="stylesheet" href="sellStyles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <nav class="navbar">
        <a href="home.php" class="logo-link">
            <img src="../Images/logo.png" alt="Elektron Logo">    
            <h1>Elektron</h1>
        </a>
        <div class="nav-actions">
            <a href="../Main/home.php" class="nav-link">Home</a>
            <a href="my-listings.php" class="nav-link">My Listings</a>
            <a href="../login/login.php" class="nav-link logout">Logout</a>
        </div>
    </nav>

    <div class="sell-container">
        <div class="sell-header">
            <h1>Start Selling</h1>
            <p>List your electronics and reach thousands of buyers</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data" class="sell-form">
            <div class="form-section">
                <h3>Product Details</h3>
                
                <div class="form-group">
                    <label for="title">Product Title *</label>
                    <input type="text" id="title" name="title" placeholder="e.g. iPhone 12 Pro 256GB" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Price (R) *</label>
                        <input type="number" id="price" name="price" placeholder="7800" min="1" step="0.01" required>
                    </div>

                    <div class="form-group">
                        <label for="condition_status">Condition *</label>
                        <select id="condition_status" name="condition_status" required>
                            <option value="">Select condition</option>
                            <option value="New">New</option>
                            <option value="Like New">Like New</option>
                            <option value="Good">Good</option>
                            <option value="Fair">Fair</option>
                            <option value="Poor">Poor</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">Select category</option>
                            <option value="Phones">Phones</option>
                            <option value="Laptops">Laptops</option>
                            <option value="TVs">TVs</option>
                            <option value="Audio">Audio</option>
                            <option value="Gaming">Gaming</option>
                            <option value="Accessories">Accessories</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="location">Location</label>
                        <input type="text" id="location" name="location" placeholder="e.g. Sandton, Johannesburg">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" placeholder="Describe your product - include specs, age, any defects..."></textarea>
                </div>
            </div>

            <div class="form-section">
                <h3>Product Image</h3>
                <div class="image-upload">
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" required onchange="previewImage(this)">
                    <label for="image" class="upload-label">
                        <p>Click to upload or drag and drop</p>
                        <span>JPG, PNG, WEBP up to 5MB</span>
                    </label>
                    <div id="imagePreview" class="image-preview"></div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-large">List Product</button>
                <a href="home.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    preview.appendChild(img);
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
