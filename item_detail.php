<?php
$pageTitle = 'Item Detail';
require_once 'config/db.php';
require_once 'includes/header.php';

// Get item ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: items.php');
    exit;
}

// Fetch item with category and user info
$stmt = $pdo->prepare("
    SELECT i.*, c.name AS category_name, u.name AS posted_by,
           u.email AS owner_email, u.phone AS owner_phone
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    LEFT JOIN users u      ON i.user_id = u.id
    WHERE i.id = ?
");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    echo "<div class='container'><div class='alert alert-danger'>Item not found.</div></div>";
    require_once 'includes/footer.php';
    exit;
}

// Fetch existing claims for this item
$claimsStmt = $pdo->prepare("
    SELECT cl.*, u.name AS claimant_name, u.email AS claimant_email
    FROM claims cl
    LEFT JOIN users u ON cl.claimant_id = u.id
    WHERE cl.item_id = ?
    ORDER BY cl.created_at DESC
");
$claimsStmt->execute([$id]);
$claims = $claimsStmt->fetchAll();

$error   = '';
$success = '';

// Handle claim submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    // ── Submit a claim ──
    if ($_POST['action'] === 'claim') {
        $message     = trim($_POST['message']);
        $claimant_id = $_SESSION['user_id'];

        // Check not claiming own item
        if ($claimant_id == $item['user_id']) {
            $error = 'You cannot claim your own item.';

        } else {
            // Check not already claimed by this user
            $check = $pdo->prepare("SELECT id FROM claims WHERE item_id=? AND claimant_id=?");
            $check->execute([$id, $claimant_id]);

            if ($check->rowCount() > 0) {
                $error = 'You have already submitted a claim for this item.';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO claims (item_id, claimant_id, message)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$id, $claimant_id, $message]);

                // Update item status to claimed
                $pdo->prepare("UPDATE items SET status='claimed' WHERE id=?")
                    ->execute([$id]);

                // Log status change
                $pdo->prepare("
                    INSERT INTO status_log (item_id, changed_by, old_status, new_status, note)
                    VALUES (?, ?, 'open', 'claimed', 'Claim submitted')
                ")->execute([$id, $claimant_id]);

                $success = 'Your claim has been submitted! The owner will review it.';
                header("Location: item_detail.php?id=$id&claimed=1");
                exit;
            }
        }
    }

    // ── Approve a claim (owner only) ──
    if ($_POST['action'] === 'approve_claim' && $_SESSION['user_id'] == $item['user_id']) {
        $claim_id = (int)$_POST['claim_id'];

        $pdo->prepare("UPDATE claims SET status='approved' WHERE id=?")
            ->execute([$claim_id]);

        $pdo->prepare("UPDATE items SET status='resolved' WHERE id=?")
            ->execute([$id]);

        $pdo->prepare("
            INSERT INTO status_log (item_id, changed_by, old_status, new_status, note)
            VALUES (?, ?, 'claimed', 'resolved', 'Claim approved by owner')
        ")->execute([$id, $_SESSION['user_id']]);

        header("Location: item_detail.php?id=$id&resolved=1");
        exit;
    }

    // ── Reject a claim (owner only) ──
    if ($_POST['action'] === 'reject_claim' && $_SESSION['user_id'] == $item['user_id']) {
        $claim_id = (int)$_POST['claim_id'];

        $pdo->prepare("UPDATE claims SET status='rejected' WHERE id=?")
            ->execute([$claim_id]);

        $pdo->prepare("UPDATE items SET status='open' WHERE id=?")
            ->execute([$id]);

        header("Location: item_detail.php?id=$id");
        exit;
    }
}
?>

<div class="container">
     <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">
           ✅ Item updated successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['posted'])): ?>
        <div class="alert alert-success">
            ✅ Your item has been posted successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['claimed'])): ?>
        <div class="alert alert-info">
            ✅ Your claim has been submitted! The owner will review it.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['resolved'])): ?>
        <div class="alert alert-success">
            🎉 Item marked as resolved! Great job reuniting this item.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 340px; gap:25px;">

        <!-- ───── LEFT: Item Details ───── -->
        <div>
            <div class="card">

                <!-- Image -->
                <?php if ($item['image'] && file_exists('uploads/' . $item['image'])): ?>
                    <img src="uploads/<?= htmlspecialchars($item['image']) ?>"
                         alt="<?= htmlspecialchars($item['title']) ?>"
                         style="width:100%; max-height:380px; object-fit:cover;
                                border-radius:8px; margin-bottom:20px;">
                <?php else: ?>
                    <div style="width:100%; height:200px; background:#f0f2f5;
                                border-radius:8px; display:flex; align-items:center;
                                justify-content:center; font-size:72px; margin-bottom:20px;">
                        <?= $item['type'] === 'lost' ? '🔍' : '📦' ?>
                    </div>
                <?php endif; ?>

                <!-- Title & Badges -->
                <div style="display:flex; gap:8px; margin-bottom:12px; flex-wrap:wrap;">
                    <span class="badge badge-<?= $item['type'] ?>" style="font-size:14px;">
                        <?= ucfirst($item['type']) ?>
                    </span>
                    <span class="badge badge-<?= $item['status'] ?>" style="font-size:14px;">
                        <?= ucfirst($item['status']) ?>
                    </span>
                </div>

                <h1 style="font-size:26px; margin-bottom:16px; color:#222;">
                    <?= htmlspecialchars($item['title']) ?>
                </h1>

                <!-- Details Table -->
                <table style="margin-bottom:20px;">
                    <tr>
                        <td style="width:140px; color:#666; font-weight:600;">Category</td>
                        <td><?= htmlspecialchars($item['category_name'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td style="color:#666; font-weight:600;">Location</td>
                        <td><?= htmlspecialchars($item['location'] ?? 'Not specified') ?></td>
                    </tr>
                    <tr>
                        <td style="color:#666; font-weight:600;">Date</td>
                        <td>
                            <?= $item['date_occurred']
                                ? date('d M Y', strtotime($item['date_occurred']))
                                : 'Not specified' ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="color:#666; font-weight:600;">Posted by</td>
                        <td><?= htmlspecialchars($item['posted_by']) ?></td>
                    </tr>
                    <tr>
                        <td style="color:#666; font-weight:600;">Posted on</td>
                        <td><?= date('d M Y, h:i A', strtotime($item['created_at'])) ?></td>
                    </tr>
                </table>

                <!-- Description -->
                <?php if ($item['description']): ?>
                    <div style="background:#f8f9fa; border-radius:8px;
                                padding:15px; border-left:4px solid #1a73e8;">
                        <h4 style="margin-bottom:8px; color:#444;">Description</h4>
                        <p style="color:#555; line-height:1.7;">
                            <?= nl2br(htmlspecialchars($item['description'])) ?>
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Owner Actions -->
                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $item['user_id']): ?>
                    <div style="margin-top:20px; padding-top:20px;
                                border-top:1px solid #eee; display:flex; gap:10px;">
                        <a href="edit_item.php?id=<?= $item['id'] ?>"
                           class="btn btn-warning">✏️ Edit Item</a>
                        <a href="delete_item.php?id=<?= $item['id'] ?>"
                           class="btn btn-danger"
                           onclick="return confirmDelete()">🗑️ Delete Item</a>
                    </div>
                <?php endif; ?>

            </div>

            <!-- ───── CLAIMS SECTION (owner sees all claims) ───── -->
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $item['user_id'] && count($claims) > 0): ?>
                <div class="card">
                    <h3 style="margin-bottom:20px; color:#333;">
                        Claims Received (<?= count($claims) ?>)
                    </h3>

                    <?php foreach ($claims as $claim): ?>
                        <div style="border:1px solid #e9ecef; border-radius:8px;
                                    padding:15px; margin-bottom:15px;">
                            <div style="display:flex; justify-content:space-between;
                                        align-items:center; margin-bottom:8px;">
                                <div>
                                    <strong><?= htmlspecialchars($claim['claimant_name']) ?></strong>
                                    <span style="color:#666; font-size:13px; margin-left:8px;">
                                        <?= htmlspecialchars($claim['claimant_email']) ?>
                                    </span>
                                </div>
                                <span class="badge badge-<?= $claim['status'] === 'pending' ? 'open' : $claim['status'] ?>">
                                    <?= ucfirst($claim['status']) ?>
                                </span>
                            </div>

                            <?php if ($claim['message']): ?>
                                <p style="color:#555; font-size:14px; margin-bottom:12px;">
                                    "<?= htmlspecialchars($claim['message']) ?>"
                                </p>
                            <?php endif; ?>

                            <div style="font-size:12px; color:#999; margin-bottom:10px;">
                                Submitted: <?= date('d M Y, h:i A', strtotime($claim['created_at'])) ?>
                            </div>

                            <!-- Approve / Reject buttons (only for pending claims) -->
                            <?php if ($claim['status'] === 'pending' && $item['status'] !== 'resolved'): ?>
                                <div style="display:flex; gap:8px;">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action"   value="approve_claim">
                                        <input type="hidden" name="claim_id" value="<?= $claim['id'] ?>">
                                        <button type="submit" class="btn btn-success"
                                                style="font-size:13px; padding:6px 14px;"
                                                onclick="return confirm('Approve this claim and mark item as resolved?')">
                                            ✅ Approve
                                        </button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action"   value="reject_claim">
                                        <input type="hidden" name="claim_id" value="<?= $claim['id'] ?>">
                                        <button type="submit" class="btn btn-danger"
                                                style="font-size:13px; padding:6px 14px;"
                                                onclick="return confirm('Reject this claim?')">
                                            ❌ Reject
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- ───── RIGHT: Sidebar ───── -->
        <div>

            <!-- Contact Card -->
            <div class="card" style="margin-bottom:20px;">
                <h3 style="margin-bottom:15px; color:#333;">Posted By</h3>
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:15px;">
                    <div style="width:48px; height:48px; border-radius:50%;
                                background:#1a73e8; color:white; display:flex;
                                align-items:center; justify-content:center;
                                font-size:20px; font-weight:700;">
                        <?= strtoupper(substr($item['posted_by'], 0, 1)) ?>
                    </div>
                    <div>
                        <div style="font-weight:600;">
                            <?= htmlspecialchars($item['posted_by']) ?>
                        </div>
                        <div style="font-size:13px; color:#666;">
                            <?= htmlspecialchars($item['owner_email']) ?>
                        </div>
                    </div>
                </div>
                <?php if ($item['owner_phone']): ?>
                    <div style="font-size:14px; color:#555;">
                        📞 <?= htmlspecialchars($item['owner_phone']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Claim Form -->
            <?php if (isset($_SESSION['user_id'])
                      && $_SESSION['user_id'] != $item['user_id']
                      && $item['status'] === 'open'): ?>

                <div class="card">
                    <h3 style="margin-bottom:15px; color:#333;">
                        <?= $item['type'] === 'lost' ? '📦 I Found This!' : '🔍 This is Mine!' ?>
                    </h3>
                    <p style="font-size:14px; color:#666; margin-bottom:15px;">
                        <?= $item['type'] === 'lost'
                            ? 'Did you find this item? Submit a claim to connect with the owner.'
                            : 'Is this your lost item? Submit a claim to get it back.' ?>
                    </p>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="claim">
                        <div class="form-group">
                            <label>Your Message</label>
                            <textarea name="message" rows="4"
                                      placeholder="Describe how you found it / prove it's yours..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-success"
                                style="width:100%;"
                                onclick="return confirmClaim()">
                            Submit Claim
                        </button>
                    </form>
                </div>

            <?php elseif ($item['status'] === 'resolved'): ?>
                <div class="card" style="text-align:center; padding:25px;">
                    <div style="font-size:48px; margin-bottom:10px;">✅</div>
                    <h3 style="color:#1e8449;">Resolved!</h3>
                    <p style="color:#666; font-size:14px;">
                        This item has been successfully returned to its owner.
                    </p>
                </div>

            <?php elseif ($item['status'] === 'claimed'): ?>
                <div class="card" style="text-align:center; padding:25px;">
                    <div style="font-size:48px; margin-bottom:10px;">⏳</div>
                    <h3 style="color:#856404;">Claim Pending</h3>
                    <p style="color:#666; font-size:14px;">
                        A claim has been submitted. Waiting for owner to review.
                    </p>
                </div>

            <?php elseif (!isset($_SESSION['user_id'])): ?>
                <div class="card" style="text-align:center; padding:25px;">
                    <div style="font-size:48px; margin-bottom:10px;">🔒</div>
                    <h3 style="margin-bottom:10px;">Login to Claim</h3>
                    <p style="color:#666; font-size:14px; margin-bottom:15px;">
                        You need to be logged in to submit a claim.
                    </p>
                    <a href="login.php" class="btn btn-primary" style="width:100%;">Login</a>
                </div>
            <?php endif; ?>

            <!-- Back Button -->
            <div style="margin-top:15px;">
                <a href="items.php" class="btn btn-secondary" style="width:100%;">
                    ← Back to All Items
                </a>
            </div>

        </div>
    </div>
</div>

<!-- JAVASCRIPT — Confirmations -->
<script>
function confirmDelete() {
    return confirm('Are you sure you want to delete this item? This cannot be undone.');
}

function confirmClaim() {
    return confirm('Submit your claim for this item?');
}
</script>

<?php require_once 'includes/footer.php'; ?>