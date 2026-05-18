<?php
$pageTitle = 'Live Search';
require_once 'config/db.php';
require_once 'includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <h1>🔍 Live Search</h1>
    </div>

    <!-- Search Box -->
    <div class="card" style="margin-bottom:25px;">
        <div style="position:relative;">
            <input type="text"
                   id="searchBox"
                   placeholder="Type to search items instantly — by title, location, description..."
                   style="width:100%; padding:15px 50px 15px 18px;
                          font-size:16px; border:2px solid #1a73e8;
                          border-radius:8px; outline:none; font-family:inherit;">

            <!-- Loading Spinner -->
            <div id="spinner"
                 style="display:none; position:absolute; right:15px;
                        top:50%; transform:translateY(-50%);
                        width:22px; height:22px; border:3px solid #f0f0f0;
                        border-top:3px solid #1a73e8; border-radius:50%;
                        animation: spin 0.7s linear infinite;">
            </div>

            <!-- Clear Button -->
            <button id="clearBtn"
                    onclick="clearSearch()"
                    style="display:none; position:absolute; right:15px;
                           top:50%; transform:translateY(-50%);
                           background:none; border:none; font-size:20px;
                           cursor:pointer; color:#999; line-height:1;">
                ✕
            </button>
        </div>

        <!-- Filter Row -->
        <div style="display:flex; gap:12px; margin-top:12px; flex-wrap:wrap;">
            <select id="filterType"
                    onchange="doSearch()"
                    style="padding:8px 12px; border:1px solid #ccc;
                           border-radius:6px; font-size:14px; font-family:inherit;">
                <option value="">All Types</option>
                <option value="lost">Lost</option>
                <option value="found">Found</option>
            </select>

            <select id="filterStatus"
                    onchange="doSearch()"
                    style="padding:8px 12px; border:1px solid #ccc;
                           border-radius:6px; font-size:14px; font-family:inherit;">
                <option value="">All Status</option>
                <option value="open">Open</option>
                <option value="claimed">Claimed</option>
                <option value="resolved">Resolved</option>
            </select>

            <div id="resultCount"
                 style="padding:8px 12px; font-size:14px;
                        color:#666; align-self:center;">
                Start typing to search...
            </div>
        </div>
    </div>

    <!-- Results Container -->
    <div id="searchResults">
        <!-- Initial State -->
        <div style="text-align:center; padding:60px; color:#999;">
            <div style="font-size:64px; margin-bottom:15px;">🔍</div>
            <h3 style="color:#bbb; margin-bottom:8px;">Search anything</h3>
            <p style="font-size:14px;">
                Results appear instantly as you type
            </p>
        </div>
    </div>

</div>

<!-- CSS for spinner animation -->
<style>
@keyframes spin {
    0%   { transform: translateY(-50%) rotate(0deg);   }
    100% { transform: translateY(-50%) rotate(360deg); }
}

.search-item-card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    overflow: hidden;
    transition: transform 0.2s, box-shadow 0.2s;
    text-decoration: none;
    color: inherit;
    display: block;
}

.search-item-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.12);
}
</style>

<!-- JAVASCRIPT — AJAX Live Search -->
<script>
let searchTimer = null;

// Listen for input
document.getElementById('searchBox').addEventListener('input', function() {
    const query = this.value.trim();

    // Show/hide clear button
    document.getElementById('clearBtn').style.display    = query ? 'block' : 'none';
    document.getElementById('spinner').style.display     = 'none';

    // Debounce — wait 400ms after user stops typing
    clearTimeout(searchTimer);

    if (query.length === 0) {
        showInitialState();
        document.getElementById('resultCount').textContent = 'Start typing to search...';
        return;
    }

    if (query.length < 2) {
        document.getElementById('resultCount').textContent = 'Keep typing...';
        return;
    }

    // Show spinner while waiting
    document.getElementById('spinner').style.display = 'block';
    document.getElementById('clearBtn').style.display = 'none';

    searchTimer = setTimeout(function() {
        doSearch();
    }, 400);
});

// Trigger search on filter change too
function doSearch() {
    const query      = document.getElementById('searchBox').value.trim();
    const filterType = document.getElementById('filterType').value;
    const filterStatus = document.getElementById('filterStatus').value;

    if (query.length < 2 && !filterType && !filterStatus) {
        showInitialState();
        return;
    }

    // Show spinner
    document.getElementById('spinner').style.display  = 'block';
    document.getElementById('clearBtn').style.display = 'none';

    // Build URL for AJAX request
    const url = 'ajax_search.php?keyword='    + encodeURIComponent(query)
              + '&type='    + encodeURIComponent(filterType)
              + '&status='  + encodeURIComponent(filterStatus);

    // AJAX fetch request
    fetch(url)
        .then(function(response) {
            return response.text();
        })
        .then(function(html) {
            document.getElementById('spinner').style.display  = 'none';
            document.getElementById('clearBtn').style.display =
                query ? 'block' : 'none';
            document.getElementById('searchResults').innerHTML = html;
        })
        .catch(function(error) {
            document.getElementById('spinner').style.display = 'none';
            document.getElementById('searchResults').innerHTML =
                '<div class="alert alert-danger">Search failed. Please try again.</div>';
        });
}

function clearSearch() {
    document.getElementById('searchBox').value          = '';
    document.getElementById('clearBtn').style.display   = 'none';
    document.getElementById('filterType').value         = '';
    document.getElementById('filterStatus').value       = '';
    document.getElementById('resultCount').textContent  = 'Start typing to search...';
    showInitialState();
}

function showInitialState() {
    document.getElementById('searchResults').innerHTML = `
        <div style="text-align:center; padding:60px; color:#999;">
            <div style="font-size:64px; margin-bottom:15px;">🔍</div>
            <h3 style="color:#bbb; margin-bottom:8px;">Search anything</h3>
            <p style="font-size:14px;">Results appear instantly as you type</p>
        </div>`;
}
</script>

<?php require_once 'includes/footer.php'; ?>