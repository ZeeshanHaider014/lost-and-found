<?php
$pageTitle = 'Layout Test';
require_once 'includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Layout Test Page</h1>
    </div>

    <div class="card">
        <h2 style="margin-bottom:15px;">Badges</h2>
        <span class="badge badge-lost">Lost</span>
        <span class="badge badge-found">Found</span>
        <span class="badge badge-open">Open</span>
        <span class="badge badge-claimed">Claimed</span>
        <span class="badge badge-resolved">Resolved</span>
    </div>

    <div class="card">
        <h2 style="margin-bottom:15px;">Buttons</h2>
        <a href="#" class="btn btn-primary">Primary</a>
        <a href="#" class="btn btn-success">Success</a>
        <a href="#" class="btn btn-danger">Danger</a>
        <a href="#" class="btn btn-warning">Warning</a>
        <a href="#" class="btn btn-secondary">Secondary</a>
    </div>

    <div class="card">
        <h2 style="margin-bottom:15px;">Alerts</h2>
        <div class="alert alert-success">This is a success message!</div>
        <div class="alert alert-danger">This is an error message!</div>
        <div class="alert alert-info">This is an info message!</div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>