<?php
session_start();
$pageTitle = 'My Dashboard';
require_once 'config/db.php';
require_once 'includes/header.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Fetch user's own items
$stmt = $pdo->prepare("
    SELECT i.*, c.name AS category_name,
           (SELECT COUNT(*) FROM claims WHERE item_id = i.id) AS claim_count
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    WHERE i.user_id = ?
    ORDER BY i.created_at DESC
");
$stmt->execute([$user_id]);
$myItems = $stmt->fetchAll();

// Fetch claims submitted BY this user
$stmt = $pdo->prepare("
    SELECT cl.*, i.title AS item_title, i.type AS item_type,
           i.status AS item_status, i.id AS item_id,
           u.name AS owner_name
    FROM claims cl
    LEFT JOIN items i ON cl.item_id = i.id
    LEFT JOIN users u ON i.user_id = u.id
    WHERE cl.claimant_id = ?
    ORDER BY cl.created_at DESC
");
$stmt->execute([$user_id]);
$myClaims = $stmt->fetchAll();

// Stats
$totalPosted  = count($myItems);
$totalLost    = count(array_filter($myItems, fn($i) => $i['type'] === 'lost'));
$totalFound   = count(array_filter($myItems, fn($i) => $i['type'] === 'found'));
$totalResolved= count(array_filter($myItems, fn($i) => $i['status'] === 'resolved'));
?>

<div class="container">

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">🗑️ Item deleted successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">✅ Item updated successfully.</div>
    <?php endif; ?>

    <!-- ───── PROFILE HEADER ───── -->
    <div class="card" style="margin-bottom:25px;">
        <div style="display:flex; align-items:center; gap:20px; flex-wrap:wrap;">

            <!-- Avatar -->
            <div style="width:70px; height:70px; border-radius:50%;
                        background:#1a73e8; color:white; display:flex;
                        align-items:center; justify-content:center;
                        font-size:28px; font-weight:700; flex-shrink:0;">
                <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>

            <!-- Info -->
            <div style="flex:1;">
                <h2 style="font-size:22px; margin-bottom:4px;">
                    <?= htmlspecialchars($user['name']) ?>
                </h2>
                <div style="color:#666; font-size:14px;">
                    📧 <?= htmlspecialchars($user['email']) ?>
                    <?php if ($user['phone']): ?>
                        &nbsp;|&nbsp; 📞 <?= htmlspecialchars($user['phone']) ?>
                    <?php endif; ?>
                </div>
                <div style="color:#999; font-size:13px; margin-top:4px;">
                    Member since <?= date('d M Y', strtotime($user['created_at'])) ?>
                </div>
            </div>

            <a href="report.php" class="btn btn-primary">+ Report New Item</a>
        </div>
    </div>

    <!-- ───── STATS CARDS ───── -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px,1fr));
                gap:15px; margin-bottom:25px;">

        <div class="card" style="text-align:center; padding:20px;">
            <div style="font-size:32px; font-weight:700; color:#1a73e8;">
                <?= $totalPosted ?>
            </div>
            <div style="font-size:13px; color:#666; margin-top:4px;">Total Posted</div>
        </div>

        <div class="card" style="text-align:center; padding:20px;">
            <div style="font-size:32px; font-weight:700; color:#c0392b;">
                <?= $totalLost ?>
            </div>
            <div style="font-size:13px; color:#666; margin-top:4px;">Lost Items</div>
        </div>

        <div class="card" style="text-align:center; padding:20px;">
            <div style="font-size:32px; font-weight:700; color:#1e8449;">
                <?= $totalFound ?>
            </div>
            <div style="font-size:13px; color:#666; margin-top:4px;">Found Items</div>
        </div>

        <div class="card" style="text-align:center; padding:20px;">
            <div style="font-size:32px; font-weight:700; color:#8e44ad;">
                <?= $totalResolved ?>
            </div>
            <div style="font-size:13px; color:#666; margin-top:4px;">Resolved</div>
        </div>

        <div class="card" style="text-align:center; padding:20px;">
            <div style="font-size:32px; font-weight:700; color:#f39c12;">
                <?= count($myClaims) ?>
            </div>
            <div style="font-size:13px; color:#666; margin-top:4px;">My Claims</div>
        </div>

    </div>

    <!-- ───── TABS ───── -->
    <div style="display:flex; gap:5px; margin-bottom:20px;
                border-bottom:2px solid #dee2e6;">
        <button class="tab-btn active" onclick="showTab('my-items')"
                id="tab-my-items"
                style="padding:10px 20px; border:none; background:none;
                       font-size:15px; cursor:pointer; font-weight:600;
                       border-bottom:3px solid #1a73e8; color:#1a73e8;
                       margin-bottom:-2px;">
            My Items (<?= $totalPosted ?>)
        </button>
        <button class="tab-btn" onclick="showTab('my-claims')"
                id="tab-my-claims"
                style="padding:10px 20px; border:none; background:none;
                       font-size:15px; cursor:pointer; color:#666;
                       border-bottom:3px solid transparent; margin-bottom:-2px;">
            My Claims (<?= count($myClaims) ?>)
        </button>
    </div>

    <!-- ───── MY ITEMS TAB ───── -->
    <div id="my-items">
        <?php if (empty($myItems)): ?>
            <div class="card" style="text-align:center; padding:40px;">
                <div style="font-size:48px; margin-bottom:12px;">📭</div>
                <h3 style="color:#666; margin-bottom:10px;">No items posted yet</h3>
                <a href="report.php" class="btn btn-primary">Report Your First Item</a>
            </div>

        <?php else: ?>
            <div class="card" style="padding:0; overflow:hidden;">
                <table>
                    <thead>
                        <tr>
                            <th>Items names</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Claims</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myItems as $item): ?>
                            <tr>
                                <!-- Item Title + Category -->
                                <td>
                                    <div style="font-weight:600; color:#222;">
                                        <?= htmlspecialchars($item['title']) ?>
                                    </div>
                                    <div style="font-size:12px; color:#999;">
                                        <?= htmlspecialchars($item['category_name'] ?? 'N/A') ?>
                                    </div>
                                </td>

                                <!-- Type Badge -->
                                <td>
                                    <span class="badge badge-<?= $item['type'] ?>">
                                        <?= ucfirst($item['type']) ?>
                                    </span>
                                </td>

                                <!-- Status Badge -->
                                <td>
                                    <span class="badge badge-<?= $item['status'] ?>">
                                        <?= ucfirst($item['status']) ?>
                                    </span>
                                </td>

                                <!-- Claim Count -->
                                <td style="text-align:center;">
                                    <?php if ($item['claim_count'] > 0): ?>
                                        <span style="background:#fff3cd; color:#856404;
                                                     padding:3px 10px; border-radius:20px;
                                                     font-size:13px; font-weight:600;">
                                            <?= $item['claim_count'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#999; font-size:13px;">0</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Date -->
                                <td style="font-size:13px; color:#666;">
                                    <?= date('d M Y', strtotime($item['created_at'])) ?>
                                </td>

                                <!-- Actions -->
                                <td>
                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <a href="item_detail.php?id=<?= $item['id'] ?>"
                                           class="btn btn-secondary"
                                           style="font-size:12px; padding:5px 10px;">
                                            👁 View
                                        </a>
                                        <a href="edit_item.php?id=<?= $item['id'] ?>"
                                           class="btn btn-warning"
                                           style="font-size:12px; padding:5px 10px;">
                                            ✏️ Edit
                                        </a>
                                        <a href="delete_item.php?id=<?= $item['id'] ?>"
                                           class="btn btn-danger"
                                           style="font-size:12px; padding:5px 10px;"
                                           onclick="return confirm('Delete this item?')">
                                            🗑️ Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- ───── MY CLAIMS TAB ───── -->
    <div id="my-claims" style="display:none;">
        <?php if (empty($myClaims)): ?>
            <div class="card" style="text-align:center; padding:40px;">
                <div style="font-size:48px; margin-bottom:12px;">🤝</div>
                <h3 style="color:#666; margin-bottom:10px;">No claims submitted yet</h3>
                <a href="items.php" class="btn btn-primary">Browse Items to Claim</a>
            </div>

        <?php else: ?>
            <div class="card" style="padding:0; overflow:hidden;">
                <table>
                    <thead>
                        <tr>
                            <th>Items names</th>
                            <th>Type</th>
                            <th>Item Status</th>
                            <th>Claim Status</th>
                            <th>Owner</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myClaims as $claim): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600;">
                                        <?= htmlspecialchars($claim['item_title']) ?>
                                    </div>
                                </td>

                                <td>
                                    <span class="badge badge-<?= $claim['item_type'] ?>">
                                        <?= ucfirst($claim['item_type']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge badge-<?= $claim['item_status'] ?>">
                                        <?= ucfirst($claim['item_status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge
                                        <?php
                                        if ($claim['status'] === 'approved') echo 'badge-resolved';
                                        elseif ($claim['status'] === 'rejected') echo 'badge-lost';
                                        else echo 'badge-open';
                                        ?>">
                                        <?= ucfirst($claim['status']) ?>
                                    </span>
                                </td>

                                <td style="font-size:13px; color:#666;">
                                    <?= htmlspecialchars($claim['owner_name']) ?>
                                </td>

                                <td style="font-size:13px; color:#666;">
                                    <?= date('d M Y', strtotime($claim['created_at'])) ?>
                                </td>

                                <td>
                                    <a href="item_detail.php?id=<?= $claim['item_id'] ?>"
                                       class="btn btn-secondary"
                                       style="font-size:12px; padding:5px 10px;">
                                        👁 View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- JAVASCRIPT — Tab switching -->
<script>
function showTab(tabName) {
    // Hide all tabs
    document.getElementById('my-items').style.display  = 'none';
    document.getElementById('my-claims').style.display = 'none';

    // Remove active style from all buttons
    document.querySelectorAll('.tab-btn').forEach(function(btn) {
        btn.style.borderBottom = '3px solid transparent';
        btn.style.color        = '#666';
    });

    // Show selected tab
    document.getElementById(tabName).style.display = 'block';

    // Set active button style
    var activeBtn = document.getElementById('tab-' + tabName);
    activeBtn.style.borderBottom = '3px solid #1a73e8';
    activeBtn.style.color        = '#1a73e8';
}
</script>

<?php require_once 'includes/footer.php'; ?>