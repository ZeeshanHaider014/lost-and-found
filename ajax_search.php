<?php
require_once 'config/db.php';

$keyword = trim($_GET['keyword'] ?? '');
$type    = $_GET['type']         ?? '';
$status  = $_GET['status']       ?? '';

$where  = [];
$params = [];

// Keyword search
if ($keyword) {
    $where[]  = "(i.title LIKE ? OR i.description LIKE ? OR i.location LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

// Type filter
if ($type) {
    $where[]  = "i.type = ?";
    $params[] = $type;
}

// Status filter
if ($status) {
    $where[]  = "i.status = ?";
    $params[] = $status;
}

$whereSQL = count($where) ? "WHERE " . implode(" AND ", $where) : "WHERE 1=1";

$sql = "
    SELECT i.*, c.name AS category_name, u.name AS posted_by
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    LEFT JOIN users u      ON i.user_id = u.id
    $whereSQL
    ORDER BY i.created_at DESC
    LIMIT 20
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Update result count via JS
$count = count($items);

// Return HTML
if ($count === 0) {
    echo "
    <div style='text-align:center; padding:50px;'>
        <div style='font-size:56px; margin-bottom:15px;'>😕</div>
        <h3 style='color:#666; margin-bottom:8px;'>No results found</h3>
        <p style='color:#999; font-size:14px;'>
            Try different keywords or clear the filters.
        </p>
    </div>";

} else {
    // Result count header
    echo "<div style='margin-bottom:15px; font-size:14px; color:#666;'>
            Found <strong style='color:#1a73e8;'>$count</strong> result" . ($count > 1 ? 's' : '') . "
          </div>";

    // Items grid
    echo "<div class='items-grid'>";

    foreach ($items as $item) {
        $title    = htmlspecialchars($item['title']);
        $type_val = htmlspecialchars($item['type']);
        $status_v = htmlspecialchars($item['status']);
        $cat      = htmlspecialchars($item['category_name'] ?? 'Uncategorized');
        $loc      = htmlspecialchars($item['location']      ?? 'Location not specified');
        $by       = htmlspecialchars($item['posted_by']);
        $date     = date('d M Y', strtotime($item['created_at']));
        $id       = $item['id'];

        // Image or placeholder
        if ($item['image'] && file_exists('uploads/' . $item['image'])) {
            $imgHtml = "<img src='uploads/" . htmlspecialchars($item['image']) . "'
                            alt='$title'
                            style='width:100%; height:180px; object-fit:cover;'>";
        } else {
            $icon    = $item['type'] === 'lost' ? '🔍' : '📦';
            $imgHtml = "<div style='width:100%; height:180px; background:#e9ecef;
                                    display:flex; align-items:center;
                                    justify-content:center; font-size:48px;'>
                            $icon
                        </div>";
        }

        // Highlight keyword in title
        if ($keyword) {
            $highlighted = preg_replace(
                '/(' . preg_quote($keyword, '/') . ')/i',
                '<mark style="background:#fff176; padding:0 2px; border-radius:2px;">$1</mark>',
                $title
            );
        } else {
            $highlighted = $title;
        }

        echo "
        <a href='item_detail.php?id=$id' class='search-item-card'>
            $imgHtml
            <div style='padding:15px;'>
                <div style='display:flex; gap:6px; margin-bottom:8px; flex-wrap:wrap;'>
                    <span class='badge badge-$type_val'>" . ucfirst($type_val) . "</span>
                    <span class='badge badge-$status_v'>" . ucfirst($status_v) . "</span>
                </div>
                <div style='font-size:16px; font-weight:600; margin-bottom:6px; color:#222;'>
                    $highlighted
                </div>
                <div style='font-size:13px; color:#666; margin-bottom:4px;'>
                    📂 $cat
                </div>
                <div style='font-size:13px; color:#666; margin-bottom:4px;'>
                    📍 $loc
                </div>
                <div style='font-size:13px; color:#666; margin-bottom:4px;'>
                    👤 $by
                </div>
                <div style='font-size:13px; color:#999;'>
                    🕒 $date
                </div>
            </div>
        </a>";
    }

    echo "</div>";
}
?>