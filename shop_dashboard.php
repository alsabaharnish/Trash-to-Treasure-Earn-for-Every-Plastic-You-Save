<?php
session_start();
include('db.php');

// Ensure the user is logged in as shop user
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'shop_user') {
    header('Location: login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];  // Get the shop user ID from the session

// Fetch shop information based on the user_id
$stmt = $conn->prepare("SELECT * FROM shops WHERE shop_user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$shop_result = $stmt->get_result();
$shop = $shop_result->fetch_assoc();

// Safety check
if (!$shop) {
    die("Shop does not exist. Please check your shop data.");
}

$shop_name = $shop['shop_name'];
$shop_location = $shop['shop_location'];
$shop_approved = $shop['shop_approved'];
$shop_id = (int)$shop['shop_id'];  // The ID of the shop

// Check if shop exists before inserting product
if (!$shop_id) {
    die("Shop does not exist. Please check your shop data.");
}

// ✅ Add New Product
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['product_name'], $_POST['product_price'], $_POST['available_stock'], $_FILES['product_image'])) {

    $product_name = trim($_POST['product_name']);
    $product_price = (float)$_POST['product_price'];
    $available_stock = (int)$_POST['available_stock'];

    // Handle the image upload
    $product_image = $_FILES['product_image'];
    $image_name = $product_image['name'] ?? '';
    $image_tmp = $product_image['tmp_name'] ?? '';
    $image_error = $product_image['error'] ?? 999;

    if ($image_error === 0) {

        $image_extension = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($image_extension, $allowed_extensions)) {

            $new_image_name = uniqid('product_', true) . '.' . $image_extension;
            $image_path = 'uploads/products/' . $new_image_name;

            // Ensure the directory exists
            if (!is_dir('uploads/products')) {
                mkdir('uploads/products', 0777, true);
            }

            // Move upload
            if (move_uploaded_file($image_tmp, $image_path)) {

                // Insert product
                $insert_product_query = "INSERT INTO products (product_name, product_price, available_stock, shop_user_id, shop_id, product_image)
                                         VALUES (?, ?, ?, ?, ?, ?)";
                $insert_product_stmt = $conn->prepare($insert_product_query);
                $insert_product_stmt->bind_param("sdiiis", $product_name, $product_price, $available_stock, $user_id, $shop_id, $image_path);

                if ($insert_product_stmt->execute()) {
                    $_SESSION['message'] = "You have added " . $product_name . " to your product list successfully";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = "Error adding product: " . $insert_product_stmt->error;
                    $_SESSION['message_type'] = "error";
                }

                header("Location: shop_dashboard.php");
                exit();

            } else {
                $_SESSION['message'] = "Error uploading the image.";
                $_SESSION['message_type'] = "error";
                header("Location: shop_dashboard.php");
                exit();
            }

        } else {
            $_SESSION['message'] = "Invalid image format. Only JPG, PNG, and GIF are allowed.";
            $_SESSION['message_type'] = "error";
            header("Location: shop_dashboard.php");
            exit();
        }

    } else {
        $_SESSION['message'] = "Error with the image upload. Error code: " . $image_error;
        $_SESSION['message_type'] = "error";
        header("Location: shop_dashboard.php");
        exit();
    }
}

// Query to fetch products for this shop
$product_query = $conn->prepare("SELECT * FROM products WHERE shop_user_id = ?");
$product_query->bind_param("i", $user_id);
$product_query->execute();
$product_result = $product_query->get_result();

// Calculate the total sales for the shop (sum of product prices of sold products)
$total_sales_query = "
    SELECT SUM(p.product_price) AS total_sales
    FROM product_purchases pp
    JOIN products p ON pp.product_id = p.product_id
    WHERE p.shop_id = ?
";
$total_sales_stmt = $conn->prepare($total_sales_query);
$total_sales_stmt->bind_param("i", $shop_id);
$total_sales_stmt->execute();
$total_sales_result = $total_sales_stmt->get_result();
$total_sales_data = $total_sales_result->fetch_assoc();
$total_sales = $total_sales_data['total_sales'] ?: 0; // Default to 0 if no sales

// Close only the shop stmt (others needed later)
$stmt->close();
$total_sales_stmt->close();
// NOTE: do not close $product_query until after HTML uses $product_result
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop Dashboard</title>

<style>
    :root{
        --bg:#f3f6fb;
        --card:#ffffff;
        --text:#1f2937;
        --muted:#6b7280;
        --line:#e5e7eb;

        --green:#22c55e;
        --green2:#16a34a;

        --red:#ef4444;
        --red2:#dc2626;

        --shadow: 0 10px 25px rgba(0,0,0,.08);
        --shadow2: 0 16px 35px rgba(0,0,0,.12);
        --radius: 14px;
    }

    *{ box-sizing:border-box; }

    body{
        font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, "Noto Sans", "Helvetica Neue", sans-serif;
        margin:0;
        padding:0;
        color: var(--text);
        background: radial-gradient(1200px 600px at 20% -10%, rgba(34,197,94,.18), transparent 60%),
                    radial-gradient(900px 500px at 90% 10%, rgba(59,130,246,.10), transparent 60%),
                    linear-gradient(180deg, var(--bg), #ffffff);
        line-height: 1.45;
    }

    .container{
        width:min(1120px, 92%);
        margin:0 auto;
        padding: 22px 0 70px;
    }

    h1{
        text-align:center;
        margin: 10px 0 18px;
        font-size: 26px;
        font-weight: 900;
        letter-spacing: .2px;
        color: var(--green2);
        text-shadow: 0 2px 0 rgba(255,255,255,.85);
    }

    /* Cards */
    .card{
        background: linear-gradient(180deg, #ffffff 0%, #fbfffd 100%);
        border-radius: calc(var(--radius) + 2px);
        box-shadow: var(--shadow);
        border: 1px solid var(--line);
        margin-bottom: 18px;
        padding: 18px;
        transition: transform .18s ease, box-shadow .18s ease;
        overflow-x: auto;
        position: relative;
    }
    .card:hover{
        transform: translateY(-2px);
        box-shadow: var(--shadow2);
    }

    .card h2{
        margin: 2px 0 12px;
        color:#0f172a;
        font-size: 20px;
        font-weight: 900;
        display:flex;
        align-items:center;
        gap:10px;
        letter-spacing: .2px;
    }
    .card h2::before{
        content:"";
        width:10px;
        height:10px;
        border-radius:999px;
        background: var(--green);
        box-shadow: 0 0 0 4px rgba(34,197,94,.15);
        flex: 0 0 auto;
    }

    .card p{
        margin: 10px 0;
        font-size: 14.5px;
        color:#111827;
    }
    .card p strong{
        color:#14532d;
        font-weight: 900;
    }

    /* Logout fixed */
    .logout-button{
        position: fixed;
        top: 14px;
        right: 14px;
        z-index: 9999;
        background: linear-gradient(180deg, var(--red) 0%, var(--red2) 100%);
        color: #fff;
        padding: 10px 16px;
        border: none;
        border-radius: 12px;
        cursor: pointer;
        font-weight: 900;
        box-shadow: 0 12px 22px rgba(239,68,68,.28);
        transition: transform .18s ease, box-shadow .18s ease;
        white-space: nowrap;
    }
    .logout-button:hover{
        transform: translateY(-2px);
        box-shadow: 0 16px 26px rgba(239,68,68,.32);
    }

    /* Form container -> same card style */
    .form-container{
        background: linear-gradient(180deg, #ffffff 0%, #fbfffd 100%);
        border-radius: calc(var(--radius) + 2px);
        box-shadow: var(--shadow);
        border: 1px solid var(--line);
        padding: 18px;
        margin-top: 0;
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .form-container:hover{
        transform: translateY(-2px);
        box-shadow: var(--shadow2);
    }

    .form-container h2{
        margin: 2px 0 12px;
        color:#0f172a;
        font-size: 20px;
        font-weight: 900;
        display:flex;
        align-items:center;
        gap:10px;
        letter-spacing: .2px;
    }
    .form-container h2::before{
        content:"";
        width:10px;
        height:10px;
        border-radius:999px;
        background: var(--green);
        box-shadow: 0 0 0 4px rgba(34,197,94,.15);
        flex: 0 0 auto;
    }

    .form-container label{
        display:block;
        margin: 12px 0 6px;
        font-weight: 900;
        color:#0f172a;
        font-size: 14px;
    }

    .form-container input[type="text"],
    .form-container input[type="number"]{
        width: 100%;
        padding: 11px 12px;
        font-size: 15px;
        border-radius: 12px;
        border: 1px solid rgba(34,197,94,.45);
        background: #ffffff;
        outline: none;
        transition: box-shadow .18s ease, border-color .18s ease;
        margin-bottom: 10px;
    }
    .form-container input[type="text"]:focus,
    .form-container input[type="number"]:focus{
        border-color: rgba(34,197,94,.8);
        box-shadow: 0 0 0 4px rgba(34,197,94,.18);
    }

    .form-container input[type="file"]{
        width: 100%;
        padding: 10px;
        border-radius: 12px;
        border: 1px dashed rgba(17,24,39,.25);
        background: rgba(255,255,255,.8);
        margin-bottom: 10px;
    }

    /* Buttons */
    button{
        background: linear-gradient(180deg, var(--green) 0%, var(--green2) 100%);
        color: white;
        padding: 10px 16px;
        border: none;
        border-radius: 12px;
        cursor: pointer;
        font-weight: 900;
        box-shadow: 0 10px 18px rgba(34,197,94,.22);
        transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
        white-space: nowrap;
    }
    button:hover{
        transform: translateY(-2px);
        box-shadow: 0 14px 22px rgba(34,197,94,.28);
        filter: brightness(1.02);
    }
    button:disabled{
        background: #cbd5e1;
        cursor: not-allowed;
        box-shadow:none;
        transform:none;
        color:#334155;
    }

    /* Tables */
    table{
        width:100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-top: 10px;
        background:#fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        overflow:hidden;
        box-shadow: 0 10px 20px rgba(0,0,0,.05);
        min-width: 820px;
    }
    table[border="1"]{ border: 1px solid var(--line) !important; }
    table th, table td{
        padding: 12px 12px;
        text-align:left;
        border-bottom: 1px solid var(--line);
        vertical-align: middle;
        font-size: 14px;
    }
    table th{
        background: #f8fafc;
        color:#111827;
        font-weight: 900;
        position: sticky;
        top: 0;
        z-index: 1;
        white-space: nowrap;
    }
    table tr:nth-child(even) td{
        background: rgba(15,23,42,.02);
    }
    table tr:hover td{
        background: rgba(34,197,94,.06);
    }

    /* Images in table */
    img{
        width: 56px;
        height: 56px;
        border-radius: 12px;
        border: 1px solid rgba(17,24,39,.12);
        background:#fff;
        object-fit: cover;
        box-shadow: 0 10px 18px rgba(0,0,0,.08);
        transition: transform .18s ease;
    }
    img:hover{ transform: scale(1.06); }

    /* Links */
    a{
        color: var(--green2);
        font-weight: 900;
        text-decoration: none;
    }
    a:hover{ text-decoration: underline; }

    @media (max-width: 560px){
        h1{ font-size: 22px; }
        .logout-button{ padding: 9px 12px; border-radius: 11px; }
        img{ width: 50px; height: 50px; border-radius: 11px; }
        table{ min-width: 720px; }
    }

    /* ✅ Session message (same style) */
    .message{
        font-size: 14px;
        font-weight: 800;
        text-align: center;
        margin: 12px 0 18px;
        padding: 12px 14px;
        border-radius: 12px;
        border: 1px solid var(--line);
        background: #ffffff;
        box-shadow: 0 6px 14px rgba(0,0,0,.06);
    }
    .message.success{
        border-color: rgba(34,197,94,.35);
        background: rgba(34,197,94,.08);
        color: #14532d;
    }
    .message.error{
        border-color: rgba(239,68,68,.35);
        background: rgba(239,68,68,.08);
        color: #7f1d1d;
    }

    /* ✅ Search box (same theme) */
    .search-box{
        margin: 10px 0 12px;
        display:flex;
        flex-wrap:wrap;
        gap:10px;
        align-items:center;
    }
    .search-box label{
        font-weight: 900;
        color:#0f172a;
        font-size: 14px;
    }
    .search-box input{
        padding: 11px 12px;
        width: 260px;
        border-radius: 12px;
        border: 1px solid rgba(34,197,94,.45);
        outline: none;
        background: #fff;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .search-box input:focus{
        border-color: rgba(34,197,94,.8);
        box-shadow: 0 0 0 4px rgba(34,197,94,.18);
    }
    .reset-link{
        font-weight: 900;
        color: var(--green2);
    }
</style>

</head>
<body>

<div class="container">
    <h1>Welcome to Your Shop Dashboard!</h1>

    <!-- Logout Button -->
    <button class="logout-button" onclick="window.location.href='login.php'">Logout</button>

    <!-- ✅ Session message -->
    <?php if (isset($_SESSION['message'])) : ?>
        <p class="message <?php echo $_SESSION['message_type'] ?? 'success'; ?>">
            <?php echo htmlspecialchars($_SESSION['message']); ?>
        </p>
        <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
    <?php endif; ?>

    <!-- Shop Details -->
    <div class="card">
        <h2>Shop Details</h2>
        <p><strong>Shop Name:</strong> <?php echo htmlspecialchars($shop_name); ?></p>
        <p><strong>Shop Location:</strong> <?php echo htmlspecialchars($shop_location); ?></p>
        <p><strong>Approval Status:</strong> <?php echo $shop_approved ? "Approved" : "Pending"; ?></p>

        <h2>Total Sales: <?php echo number_format($total_sales, 2); ?> </h2>
    </div>

    <!-- Form to Add a New Product -->
    <div class="form-container">
        <h2>Add a New Product</h2>
        <form action="shop_dashboard.php" method="POST" enctype="multipart/form-data">
            <label for="product_name">Product Name:</label>
            <input type="text" name="product_name" id="product_name" required>

            <label for="product_price">Product Price:</label>
            <input type="number" name="product_price" id="product_price" required>

            <label for="available_stock">Available Stock:</label>
            <input type="number" name="available_stock" id="available_stock" required>

            <label for="product_image">Product Image:</label>
            <input type="file" name="product_image" id="product_image" required>

            <button type="submit">Add Product</button>
        </form>
    </div>

    <br>

    <!-- Products List -->
    <div class="card">
        <h2>Your Products</h2>

        <!-- ✅ Live Search (no button) -->
        <div class="search-box">
            <label for="product_search">Search by Product Name:</label>
            <input type="text" id="product_search" placeholder="Type to search... (e.g. soap)" autocomplete="off">
            <a href="#" class="reset-link" id="resetSearch">Reset</a>
        </div>

        <p id="noMatchMsg" class="message error" style="display:none; margin-top:10px;">
            No matching products found.
        </p>

        <table border="1" id="productsTable">
            <tr>
                <th>Product Name</th>
                <th>Price</th>
                <th>Available Stock</th>
                <th>Image</th>
                <th>Actions</th>
            </tr>

            <?php if ($product_result && $product_result->num_rows > 0) : ?>
                <?php while ($product = $product_result->fetch_assoc()) : ?>
                    <tr class="product-row">
                        <td class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></td>
                        <td><?php echo htmlspecialchars($product['product_price']); ?></td>
                        <td><?php echo htmlspecialchars($product['available_stock']); ?></td>
                        <td>
                            <?php if (!empty($product['product_image'])) : ?>
                                <img src="<?php echo htmlspecialchars($product['product_image']); ?>" alt="Product Image">
                            <?php else : ?>
                                <span style="color:var(--muted); font-weight:800;">No image</span>
                            <?php endif; ?>
                        </td>
                        <td><a href="edit_product_shop.php?id=<?php echo (int)$product['product_id']; ?>">Edit</a></td>
                    </tr>
                <?php endwhile; ?>
            <?php else : ?>
                <tr>
                    <td colspan="5">No products available.</td>
                </tr>
            <?php endif; ?>
        </table>
    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("product_search");
    const resetBtn = document.getElementById("resetSearch");
    const noMatchMsg = document.getElementById("noMatchMsg");
    const rows = Array.from(document.querySelectorAll("#productsTable .product-row"));

    function filterProducts() {
        const q = (searchInput.value || "").trim().toLowerCase();
        let visible = 0;

        rows.forEach(row => {
            const name = (row.querySelector(".product-name")?.textContent || "").trim().toLowerCase();
            const show = name.includes(q);
            row.style.display = show ? "" : "none";
            if (show) visible++;
        });

        if (noMatchMsg) {
            noMatchMsg.style.display = (q !== "" && visible === 0) ? "block" : "none";
        }
    }

    if (searchInput) searchInput.addEventListener("input", filterProducts);

    if (resetBtn) {
        resetBtn.addEventListener("click", function (e) {
            e.preventDefault();
            searchInput.value = "";
            filterProducts();
            searchInput.focus();
        });
    }
});
</script>

<?php
// Close remaining resources
$product_query->close();
$conn->close();
?>

</body>
</html>
