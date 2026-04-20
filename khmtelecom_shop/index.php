<?php
if (!session_id()) {
    session_start();
}
require_once 'includes/db.php';


$stmt_categories = $pdo->query("SELECT * FROM categories");
$categories = $stmt_categories->fetchAll();
?>
<?php include 'includes/header.php'; ?>
<div class="container mt-4">
    <h1>Каталог товарів та послуг</h1>
    
    <div class="row mb-4">
        <div class="col-md-6">
            <input type="text" id="searchInput" class="form-control" placeholder="Пошук товарів та послуг...">
        </div>
        <div class="col-md-3">
            <select id="categoryFilter" class="form-control">
                <option value="">Усі категорії</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select id="priceFilter" class="form-control">
                
                <option value="asc">Від дешевих до дорогих</option>
                <option value="desc">Від дорогих до дешевих</option>
            </select>
        </div>
    </div>

    
    <h2>Товари</h2>
    <div class="row" id="productsList">
        
    </div>

    
    <h2>Послуги</h2>
    <div class="row" id="servicesList">
        
    </div>
</div>
<?php include 'includes/footer.php'; ?>
<script>
function loadCatalog() {
    $.ajax({
        url: 'fetch_catalog.php',
        type: 'GET',
        data: {
            search: $('#searchInput').val(),
            category: $('#categoryFilter').val(),
            price: $('#priceFilter').val()
        },
        success: function(response) {
            $('#productsList').html(response.products);
            $('#servicesList').html(response.services);
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', status, error, xhr.responseText);
        }
    });
}

$(document).ready(function() {
    loadCatalog();
    $('#searchInput, #categoryFilter, #priceFilter').on('input change', loadCatalog);
});
</script>