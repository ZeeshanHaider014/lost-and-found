<?php
$pageTitle = 'Edit Item';
require_once 'config/db.php';
require_once 'includes/header.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: dashboard.php');
    exit;
}

// Fetch item
$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();

// Item must exist and belong to logged in user
if (!$item || $item['user_id'] != $_SESSION['user_id']) {
    echo "<div class='container'>
            <div class='alert alert-danger'>
                You are not allowed to edit this item.
            </div>
          </div>";
    require_once 'includes/footer.php';
    exit;
}

// Fetch categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title         = trim($_POST['title']);
    $type          = $_POST['type'];
    $category_id   = $_POST['category_id'];
    $description   = trim($_POST['description']);
    $location      = trim($_POST['location']);
    $date_occurred = $_POST['date_occurred'];
    $status        = $_POST['status'];
    $image_name    = $item['image']; // keep old image by default

    // Validation
    if (empty($title) || empty($type) || empty($category_id)) {
        $error = 'Please fill in all required fields.';

    } else {

        // Handle new image upload
        if (!empty($_FILES['image']['name'])) {
            $allowed   = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $file_ext  = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $file_size = $_FILES['image']['size'];

            if (!in_array($file_ext, $allowed)) {
                $error = 'Only JPG, PNG, GIF, WEBP images are allowed.';

            } elseif ($file_size > 2 * 1024 * 1024) {
                $error = 'Image size must be less than 2MB.';

            } else {
                // Delete old image if exists
                if ($item['image'] && file_exists('uploads/' . $item['image'])) {
                    unlink('uploads/' . $item['image']);
                }
                // Save new image
                $image_name = uniqid('item_', true) . '.' . $file_ext;
                move_uploaded_file($_FILES['image']['tmp_name'], 'uploads/' . $image_name);
            }
        }

        // Remove image if checkbox ticked
        if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
            if ($item['image'] && file_exists('uploads/' . $item['image'])) {
                unlink('uploads/' . $item['image']);
            }
            $image_name = null;
        }

        if (empty($error)) {
            $stmt = $pdo->prepare("
                UPDATE items
                SET title         = ?,
                    type          = ?,
                    category_id   = ?,
                    description   = ?,
                    location      = ?,
                    date_occurred = ?,
                    status        = ?,
                    image         = ?
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([
                $title,
                $type,
                $category_id,
                $description,
                $location,
                $date_occurred ?: null,
                $status,
                $image_name,
                $id,
                $_SESSION['user_id']
            ]);

            // Log status change if status changed
            if ($status !== $item['status']) {
                $pdo->prepare("
                    INSERT INTO status_log
                        (item_id, changed_by, old_status, new_status, note)
                    VALUES (?, ?, ?, ?, 'Manually updated by owner')
                ")->execute([$id, $_SESSION['user_id'], $item['status'], $status]);
            }

            header("Location: item_detail.php?id=$id&updated=1");
            exit;
        }
    }
}
?>

<div class="container">
    <div style="max-width:680px; margin:0 auto;">

        <div class="page-header">
            <h1>Edit Item</h1>
            <a href="item_detail.php?id=<?= $id ?>" class="btn btn-secondary">
                ← Cancel
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="" enctype="multipart/form-data">

                <!-- Type -->
                <div class="form-group">
                    <label>What are you reporting? *</label>
                    <div style="display:flex; gap:15px; margin-top:8px;">

                        <label style="flex:1; cursor:pointer;">
                            <input type="radio" name="type" value="lost"
                                <?= $item['type'] === 'lost' ? 'checked' : '' ?>
                                style="width:auto; margin-right:8px;" required>
                            <span class="badge badge-lost"
                                  style="font-size:14px; padding:8px 20px;">
                                🔍 Lost Item
                            </span>
                        </label>

                        <label style="flex:1; cursor:pointer;">
                            <input type="radio" name="type" value="found"
                                <?= $item['type'] === 'found' ? 'checked' : '' ?>
                                style="width:auto; margin-right:8px;">
                            <span class="badge badge-found"
                                  style="font-size:14px; padding:8px 20px;">
                                📦 Found Item
                            </span>
                        </label>

                    </div>
                </div>

                <!-- Title -->
                <div class="form-group">
                    <label>Item Title *</label>
                    <input type="text" name="title"
                           value="<?= htmlspecialchars($item['title']) ?>"
                           required>
                </div>

                <!-- Category -->
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" required>
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"
                                <?= $item['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Description -->
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description"><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
                </div>

                <!-- Location -->
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location"
                           value="<?= htmlspecialchars($item['location'] ?? '') ?>">
                </div>

                <!-- Date -->
                <div class="form-group">
                    <label>Date Lost / Found</label>
                    <input type="date" name="date_occurred"
                           max="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($item['date_occurred'] ?? '') ?>">
                </div>

                <!-- Status -->
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="open"
                            <?= $item['status'] === 'open'     ? 'selected' : '' ?>>
                            Open
                        </option>
                        <option value="claimed"
                            <?= $item['status'] === 'claimed'  ? 'selected' : '' ?>>
                            Claimed
                        </option>
                        <option value="resolved"
                            <?= $item['status'] === 'resolved' ? 'selected' : '' ?>>
                            Resolved
                        </option>
                    </select>
                </div>

                <!-- Current Image -->
                <?php if ($item['image'] && file_exists('uploads/' . $item['image'])): ?>
                    <div class="form-group">
                        <label>Current Image</label>
                        <div style="margin-bottom:10px;">
                            <img src="uploads/<?= htmlspecialchars($item['image']) ?>"
                                 id="currentImg"
                                 style="max-width:100%; max-height:200px;
                                        border-radius:8px; border:2px solid #dee2e6;">
                        </div>
                        <label style="display:flex; align-items:center;
                                      gap:8px; font-weight:400; cursor:pointer;">
                            <input type="checkbox" name="remove_image" value="1"
                                   style="width:auto;"
                                   onchange="toggleCurrentImage(this)">
                            Remove current image
                        </label>
                    </div>
                <?php endif; ?>

                <!-- New Image Upload -->
                <div class="form-group">
                    <label>
                        <?= ($item['image'] && file_exists('uploads/' . $item['image']))
                            ? 'Replace Image' : 'Upload Image' ?>
                        <span style="color:#999; font-weight:400;">(optional, max 2MB)</span>
                    </label>
                    <input type="file" name="image" id="imageInput"
                           accept="image/*"
                           onchange="previewImage(this)">

                    <div id="imagePreview" style="display:none; margin-top:12px;">
                        <img id="previewImg"
                             style="max-width:100%; max-height:200px;
                                    border-radius:8px; border:2px solid #1a73e8;">
                        <br>
                        <button type="button" onclick="removePreview()"
                                class="btn btn-danger"
                                style="margin-top:8px; font-size:12px;">
                            Remove
                        </button>
                    </div>
                </div>

                <!-- Buttons -->
                <div style="display:flex; gap:12px;">
                    <button type="submit" class="btn btn-primary"
                            style="flex:1; padding:13px; font-size:16px;">
                        💾 Save Changes
                    </button>
                    <a href="item_detail.php?id=<?= $id ?>"
                       class="btn btn-secondary"
                       style="padding:13px 20px;">
                        Cancel
                    </a>
                </div>

            </form>
        </div>
    </div>
</div>

<!-- JAVASCRIPT -->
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

function removePreview() {
    document.getElementById('imageInput').value          = '';
    document.getElementById('previewImg').src             = '';
    document.getElementById('imagePreview').style.display = 'none';
}

function toggleCurrentImage(checkbox) {
    const currentImg = document.getElementById('currentImg');
    if (currentImg) {
        currentImg.style.opacity = checkbox.checked ? '0.3' : '1';
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>