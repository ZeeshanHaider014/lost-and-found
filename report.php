<?php
$pageTitle = 'Report an Item';
require_once 'config/db.php';
require_once 'includes/header.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$error   = '';
$success = '';

// Fetch categories for dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title']);
    $type         = $_POST['type'];
    $category_id  = $_POST['category_id'];
    $description  = trim($_POST['description']);
    $location     = trim($_POST['location']);
    $date_occurred= $_POST['date_occurred'];
    $user_id      = $_SESSION['user_id'];
    $image_name   = null;

    // Validation
    if (empty($title) || empty($type) || empty($category_id)) {
        $error = 'Please fill in all required fields.';

    } else {
        // Handle image upload
        if (!empty($_FILES['image']['name'])) {
            $allowed     = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $file_ext    = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $file_size   = $_FILES['image']['size'];

            if (!in_array($file_ext, $allowed)) {
                $error = 'Only JPG, PNG, GIF, WEBP images are allowed.';
            } elseif ($file_size > 2 * 1024 * 1024) {
                $error = 'Image size must be less than 2MB.';
            } else {
                $image_name = uniqid('item_', true) . '.' . $file_ext;
                move_uploaded_file($_FILES['image']['tmp_name'], 'uploads/' . $image_name);
            }
        }

        if (empty($error)) {
            $stmt = $pdo->prepare("
                INSERT INTO items
                    (user_id, category_id, type, title, description, location, date_occurred, image, status)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, 'open')
            ");
            $stmt->execute([
                $user_id,
                $category_id,
                $type,
                $title,
                $description,
                $location,
                $date_occurred ?: null,
                $image_name
            ]);

            $new_id  = $pdo->lastInsertId();
            $success = 'Item reported successfully!';
            header('Location: item_detail.php?id=' . $new_id . '&posted=1');
            exit;
        }
    }
}
?>

<div class="container">
    <div style="max-width:680px; margin:0 auto;">

        <div class="page-header">
            <h1>Report a Lost or Found Item</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="" enctype="multipart/form-data">

                <!-- Type Selection -->
                <div class="form-group">
                    <label>What are you reporting? *</label>
                    <div style="display:flex; gap:15px; margin-top:8px;">

                        <label style="flex:1; cursor:pointer;">
                            <input type="radio" name="type" value="lost"
                                <?= (($_POST['type'] ?? '') === 'lost') ? 'checked' : '' ?>
                                required
                                style="width:auto; margin-right:8px;">
                            <span class="badge badge-lost" style="font-size:14px; padding:8px 20px;">
                                🔍 I Lost Something
                            </span>
                        </label>

                        <label style="flex:1; cursor:pointer;">
                            <input type="radio" name="type" value="found"
                                <?= (($_POST['type'] ?? '') === 'found') ? 'checked' : '' ?>
                                style="width:auto; margin-right:8px;">
                            <span class="badge badge-found" style="font-size:14px; padding:8px 20px;">
                                📦 I Found Something
                            </span>
                        </label>

                    </div>
                </div>

                <!-- Title -->
                <div class="form-group">
                    <label>Item Title *</label>
                    <input type="text" name="title"
                           placeholder="e.g. Blue Samsung Galaxy S21, Black Leather Wallet"
                           value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                           required>
                </div>

                <!-- Category -->
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" required>
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"
                                <?= (($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Description -->
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description"
                              placeholder="Describe the item in detail — color, brand, any unique marks..."
                              ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>

                <!-- Location -->
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location"
                           placeholder="e.g. Near Main Gate, Library, Canteen, Bus Stop"
                           value="<?= htmlspecialchars($_POST['location'] ?? '') ?>">
                </div>

                <!-- Date -->
                <div class="form-group">
                    <label>Date Lost / Found</label>
                    <input type="date" name="date_occurred"
                           max="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($_POST['date_occurred'] ?? '') ?>">
                </div>

                <!-- Image Upload with JS Preview -->
                <div class="form-group">
                    <label>Upload Image <span style="color:#999; font-weight:400;">(optional, max 2MB)</span></label>
                    <input type="file" name="image" id="imageInput"
                           accept="image/*"
                           onchange="previewImage(this)">

                    <!-- JS Image Preview -->
                    <div id="imagePreview" style="display:none; margin-top:12px;">
                        <img id="previewImg"
                             style="max-width:100%; max-height:250px;
                                    border-radius:8px; border:2px solid #1a73e8;"
                             src="" alt="Preview">
                        <br>
                        <button type="button" onclick="removeImage()"
                                class="btn btn-danger" style="margin-top:8px; font-size:12px;">
                            Remove Image
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"
                        style="width:100%; padding:13px; font-size:16px;">
                    Submit Report
                </button>

            </form>
        </div>

    </div>
</div>

<!-- JAVASCRIPT — Image Preview -->
<script>
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    const img     = document.getElementById('previewImg');

    if (input.files && input.files[0]) {
        const reader = new FileReader();

        reader.onload = function(e) {
            img.src = e.target.result;
            preview.style.display = 'block';
        };

        reader.readAsDataURL(input.files[0]);
    }
}

function removeImage() {
    document.getElementById('imageInput').value   = '';
    document.getElementById('previewImg').src      = '';
    document.getElementById('imagePreview').style.display = 'none';
}
</script>

<?php require_once 'includes/footer.php'; ?>