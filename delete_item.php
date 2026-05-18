<?php
session_start();
require_once 'config/db.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: items.php');
    exit;
}

// Fetch item — must belong to logged in user
$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    header('Location: items.php?error=notfound');
    exit;
}

if ($item['user_id'] != $_SESSION['user_id']) {
    header('Location: items.php?error=unauthorized');
    exit;
}

// Handle confirmed deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {

    // Delete image file from uploads folder
    if ($item['image'] && file_exists('uploads/' . $item['image'])) {
        unlink('uploads/' . $item['image']);
    }

    // Delete item from database
    $stmt = $pdo->prepare("DELETE FROM items WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);

    // Confirm rows were actually deleted
    if ($stmt->rowCount() > 0) {
        header('Location: items.php?deleted=1');
        exit;
    } else {
        header('Location: items.php?error=deletefailed');
        exit;
    }
}

// If GET request — show confirmation page
$pageTitle = 'Delete Item';
require_once 'includes/header.php';
?>

<div class="container">
    <div style="max-width:560px; margin:0 auto;">

        <div class="card" style="text-align:center; padding:40px;">

            <div style="font-size:72px; margin-bottom:20px;">🗑️</div>

            <h2 style="color:#c0392b; margin-bottom:12px;">Delete This Item?</h2>

            <p style="color:#666; font-size:15px; margin-bottom:25px; line-height:1.7;">
                You are about to permanently delete:
                <br>
                <strong style="color:#333; font-size:17px;">
                    "<?= htmlspecialchars($item['title']) ?>"
                </strong>
                <br><br>
                This will also delete all claims associated with this item.
                <br>
                <span style="color:#c0392b; font-weight:600;">
                    This action cannot be undone!
                </span>
            </p>

            <!-- Item Preview -->
            <div style="background:#f8f9fa; border-radius:8px;
                        padding:15px; margin-bottom:25px; text-align:left;">
                <div style="display:flex; gap:8px; margin-bottom:8px;">
                    <span class="badge badge-<?= $item['type'] ?>">
                        <?= ucfirst($item['type']) ?>
                    </span>
                    <span class="badge badge-<?= $item['status'] ?>">
                        <?= ucfirst($item['status']) ?>
                    </span>
                </div>
                <div style="font-size:14px; color:#555;">
                    📍 <?= htmlspecialchars($item['location'] ?? 'No location') ?>
                </div>
                <div style="font-size:14px; color:#555; margin-top:4px;">
                    🕒 Posted: <?= date('d M Y', strtotime($item['created_at'])) ?>
                </div>
            </div>

            <!-- Confirm Delete Form -->
            <form method="POST" action="delete_item.php?id=<?= $id ?>">
                <input type="hidden" name="confirm_delete" value="1">
                <div style="display:flex; gap:12px; justify-content:center;">

                    <button type="submit" class="btn btn-danger"
                            style="padding:12px 30px; font-size:15px;">
                        🗑️ Yes, Delete It
                    </button>

                    <a href="item_detail.php?id=<?= $id ?>"
                       class="btn btn-secondary"
                       style="padding:12px 30px; font-size:15px;">
                        ← Cancel
                    </a>

                </div>
            </form>

        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>