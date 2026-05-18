<?php
$pageTitle = 'Browse Items';
require_once 'config/db.php';
require_once 'includes/header.php';

// Fetch categories for filter dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get filter values from URL
$filter_type     = $_GET['type']        ?? '';
$filter_category = $_GET['category_id'] ?? '';
$filter_status   = $_GET['status']      ?? '';
$search_keyword  = trim($_GET['keyword'] ?? '');

// Build dynamic query based on filters
$where      = [];
$params     = [];

if ($filter_type) {
    $where[]  = "i.type = ?";
    $params[] = $filter_type;
}

if ($filter_category) {
    $where[]  = "i.category_id = ?";
    $params[] = $filter_category;
}

if ($filter_status) {
    $where[]  = "i.status = ?";
    $params[] = $filter_status;
}

if ($search_keyword) {
    $where[]  = "(i.title LIKE ? OR i.description LIKE ? OR i.location LIKE ?)";
    $params[] = "%$search_keyword%";
    $params[] = "%$search_keyword%";
    $params[] = "%$search_keyword%";
}

$whereSQL = count($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "
    SELECT i.*, c.name AS category_name, u.name AS posted_by
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    LEFT JOIN users u      ON i.user_id = u.id
    $whereSQL
    ORDER BY i.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
?>

<div class="container">

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">
            🗑️ Item has been successfully deleted.
        </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="page-header">
        <h1>Browse All Items
            <span style="font-size:16px; color:#666; font-weight:400;">
                (<?= count($items) ?> found)
            </span>
        </h1>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="report.php" class="btn btn-primary">+ Report Item</a>
        <?php endif; ?>
    </div>

    <!-- ───── FILTER & SEARCH BAR ───── -->
    <div class="card" style="margin-bottom:25px;">
        <form method="GET" action="" id="filterForm">
            <div style="display:grid;
                        grid-template-columns: 2fr 1fr 1fr 1fr auto;
                        gap:12px; align-items:end;">

                <!-- Keyword Search -->
                <div class="form-group" style="margin:0;">
                    <label>Search</label>
                    <input type="text" name="keyword"
                           placeholder="Search by title, description, location..."
                           value="<?= htmlspecialchars($search_keyword) ?>"
                           id="keywordInput">
                </div>

                <!-- Type Filter -->
                <div class="form-group" style="margin:0;">
                    <label>Type</label>
                    <select name="type" onchange="document.getElementById('filterForm').submit()">
                        <option value="">All Types</option>
                        <option value="lost"  <?= $filter_type === 'lost'  ? 'selected' : '' ?>>Lost</option>
                        <option value="found" <?= $filter_type === 'found' ? 'selected' : '' ?>>Found</option>
                    </select>
                </div>

                <!-- Category Filter -->
                <div class="form-group" style="margin:0;">
                    <label>Category</label>
                    <select name="category_id" onchange="document.getElementById('filterForm').submit()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"
                                <?= $filter_category == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="form-group" style="margin:0;">
                    <label>Status</label>
                    <select name="status" onchange="document.getElementById('filterForm').submit()">
                        <option value="">All Status</option>
                        <option value="open"     <?= $filter_status === 'open'     ? 'selected' : '' ?>>Open</option>
                        <option value="claimed"  <?= $filter_status === 'claimed'  ? 'selected' : '' ?>>Claimed</option>
                        <option value="resolved" <?= $filter_status === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                    </select>
                </div>

                <!-- Search Button -->
                <div style="display:flex; gap:8px;">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="items.php" class="btn btn-secondary">Reset</a>
                </div>

            </div>
        </form>
    </div>

    <!-- Active Filters Display -->
    <?php if ($filter_type || $filter_category || $filter_status || $search_keyword): ?>
        <div style="margin-bottom:15px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <span style="font-size:13px; color:#666;">Active filters:</span>
            <?php if ($search_keyword): ?>
                <span class="badge badge-open">
                    Keyword: "<?= htmlspecialchars($search_keyword) ?>"
                </span>
            <?php endif; ?>
            <?php if ($filter_type): ?>
                <span class="badge badge-<?= $filter_type ?>">
                    Type: <?= ucfirst($filter_type) ?>
                </span>
            <?php endif; ?>
            <?php if ($filter_status): ?>
                <span class="badge badge-<?= $filter_status ?>">
                    Status: <?= ucfirst($filter_status) ?>
                </span>
            <?php endif; ?>
            <a href="items.php" style="font-size:13px; color:#c0392b;">✕ Clear all</a>
        </div>
    <?php endif; ?>

    <!-- ───── ITEMS GRID ───── -->
    <?php if (empty($items)): ?>
        <div class="card" style="text-align:center; padding:50px;">
            <div style="font-size:60px; margin-bottom:15px;">🔍</div>
            <h3 style="color:#666; margin-bottom:10px;">No items found</h3>
            <p style="color:#999; margin-bottom:20px;">
                Try different filters or be the first to report an item!
            </p>
            <a href="items.php" class="btn btn-secondary">Clear Filters</a>
        </div>

    <?php else: ?>
        <div class="items-grid">
            <?php foreach ($items as $item): ?>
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
                        <div style="display:flex; gap:6px; margin-bottom:8px; flex-wrap:wrap;">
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
                            👤 Posted by <?= htmlspecialchars($item['posted_by']) ?>
                        </div>

                        <div class="item-meta">
                            🕒 <?= date('d M Y', strtotime($item['created_at'])) ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<!-- JAVASCRIPT -->
<script>
document.getElementById('keywordInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        document.getElementById('filterForm').submit();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>