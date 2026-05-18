<?php
$pageTitle = 'Home';
require_once 'config/db.php';
require_once 'includes/header.php';

// Fetch 6 most recent items
$stmt = $pdo->query("
    SELECT i.*, c.name AS category_name, u.name AS posted_by
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    LEFT JOIN users u ON i.user_id = u.id
    ORDER BY i.created_at DESC
    LIMIT 6
");
$recentItems = $stmt->fetchAll();

// Count stats
$totalLost    = $pdo->query("SELECT COUNT(*) FROM items WHERE type='lost'")->fetchColumn();
$totalFound   = $pdo->query("SELECT COUNT(*) FROM items WHERE type='found'")->fetchColumn();
$totalResolved= $pdo->query("SELECT COUNT(*) FROM items WHERE status='resolved'")->fetchColumn();
?>

<!-- ───── HERO SECTION ───── -->
<div style="background: linear-gradient(135deg, #1a73e8, #0d47a1);
            color: white; padding: 60px 20px; text-align: center;">
    <h1 style="font-size:36px; margin-bottom:12px;">
        Smart Lost &amp; Found Portal
    </h1>
    <p style="font-size:18px; opacity:0.9; margin-bottom:30px;">
        Lost something? Found something? We connect people.
    </p>
    <div style="display:flex; gap:15px; justify-content:center; flex-wrap:wrap;">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="report.php" class="btn btn-warning" style="font-size:16px; padding:12px 28px;">
                + Report an Item
            </a>
        <?php else: ?>
            <a href="register.php" class="btn btn-warning" style="font-size:16px; padding:12px 28px;">
                Get Started
            </a>
        <?php endif; ?>
        <a href="items.php" class="btn btn-secondary" style="font-size:16px; padding:12px 28px; background:rgba(255,255,255,0.2);">
            Browse All Items
        </a>
    </div>
</div>

<!-- ───── STATS BAR ───── -->
<div style="background:white; padding:20px; box-shadow:0 2px 6px rgba(0,0,0,0.08);">
    <div style="max-width:1100px; margin:0 auto;
                display:flex; justify-content:center; gap:60px; flex-wrap:wrap;">
        <div style="text-align:center;">
            <div style="font-size:32px; font-weight:700; color:#c0392b;">
                <?= $totalLost ?>
            </div>
            <div style="font-size:14px; color:#666;">Items Reported Lost</div>
        </div>
        <div style="text-align:center;">
            <div style="font-size:32px; font-weight:700; color:#1e8449;">
                <?= $totalFound ?>
            </div>
            <div style="font-size:14px; color:#666;">Items Reported Found</div>
        </div>
        <div style="text-align:center;">
            <div style="font-size:32px; font-weight:700; color:#1a73e8;">
                <?= $totalResolved ?>
            </div>
            <div style="font-size:14px; color:#666;">Successfully Resolved</div>
        </div>
    </div>
</div>

<!-- ───── RECENT ITEMS ───── -->
<div class="container">

    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="alert alert-info">
            Welcome back, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>!
            <a href="report.php">Report a lost or found item</a> or
            <a href="items.php">browse all items</a>.
        </div>
    <?php endif; ?>

    <div class="page-header">
        <h1>Recent Items</h1>
        <a href="items.php" class="btn btn-primary">View All Items</a>
    </div>

    <?php if (empty($recentItems)): ?>
        <div class="card" style="text-align:center; padding:50px;">
            <div style="font-size:60px; margin-bottom:15px;">📭</div>
            <h3 style="color:#666; margin-bottom:10px;">No items posted yet</h3>
            <p style="color:#999; margin-bottom:20px;">Be the first to report a lost or found item!</p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="report.php" class="btn btn-primary">Report an Item</a>
            <?php else: ?>
                <a href="register.php" class="btn btn-primary">Register to Post</a>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <div class="items-grid">
            <?php foreach ($recentItems as $item): ?>
                <a href="item_detail.php?id=<?= $item['id'] ?>" class="item-card">

                    <?php if ($item['image'] && file_exists('uploads/' . $item['image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($item['image']) ?>"
                             alt="<?= htmlspecialchars($item['title']) ?>">
                    <?php else: ?>
                        <div class="no-image">
                            <?= $item['type'] === 'lost' ? '🔍' : '📦' ?>
                        </div>
                    <?php endif; ?>

                    <div class="item-body">
                        <div style="display:flex; gap:6px; margin-bottom:8px;">
                            <span class="badge badge-<?= $item['type'] ?>">
                                <?= ucfirst($item['type']) ?>
                            </span>
                            <span class="badge badge-<?= $item['status'] ?>">
                                <?= ucfirst($item['status']) ?>
                            </span>
                        </div>
                        <div class="item-title">
                            <?= htmlspecialchars($item['title']) ?>
                        </div>
                        <div class="item-meta">
                            📂 <?= htmlspecialchars($item['category_name'] ?? 'Uncategorized') ?>
                        </div>
                        <div class="item-meta">
                            📍 <?= htmlspecialchars($item['location'] ?? 'Location not specified') ?>
                        </div>
                        <div class="item-meta">
                            🕒 <?= date('d M Y', strtotime($item['created_at'])) ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- ───── HOW IT WORKS ───── -->
    <div style="margin-top:50px;">
        <h2 style="text-align:center; margin-bottom:30px; color:#333;">How It Works</h2>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px,1fr)); gap:20px;">

            <div class="card" style="text-align:center; padding:30px;">
                <div style="font-size:48px; margin-bottom:12px;">📝</div>
                <h3 style="margin-bottom:8px; color:#1a73e8;">1. Report</h3>
                <p style="color:#666; font-size:14px;">
                    Post a lost or found item with photo, location, and description.
                </p>
            </div>

            <div class="card" style="text-align:center; padding:30px;">
                <div style="font-size:48px; margin-bottom:12px;">🔎</div>
                <h3 style="margin-bottom:8px; color:#1a73e8;">2. Search</h3>
                <p style="color:#666; font-size:14px;">
                    Browse and search all reported items by category or keyword.
                </p>
            </div>

            <div class="card" style="text-align:center; padding:30px;">
                <div style="font-size:48px; margin-bottom:12px;">🤝</div>
                <h3 style="margin-bottom:8px; color:#1a73e8;">3. Claim</h3>
                <p style="color:#666; font-size:14px;">
                    Found your item? Submit a claim and get reunited with it!
                </p>
            </div>

            <div class="card" style="text-align:center; padding:30px;">
                <div style="font-size:48px; margin-bottom:12px;">✅</div>
                <h3 style="margin-bottom:8px; color:#1a73e8;">4. Resolve</h3>
                <p style="color:#666; font-size:14px;">
                    Owner confirms and marks the item as resolved. Done!
                </p>
            </div>

        </div>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>