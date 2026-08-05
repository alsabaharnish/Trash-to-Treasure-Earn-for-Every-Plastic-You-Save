<?php
session_start();
include('db.php');

// Ensure the user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Fetch the shop profile details
if (isset($_GET['id'])) {
    $shop_user_id = (int) $_GET['id'];

    // Query to get shop and user details
    $query = "SELECT users.*, shops.shop_name, shops.shop_location, shops.shop_approved 
              FROM users 
              JOIN shops ON users.user_id = shops.shop_user_id 
              WHERE users.user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $shop_user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $shop = $result->fetch_assoc();
    } else {
        $_SESSION['message'] = "Shop not found.";
        $_SESSION['message_type'] = "error";
        header('Location: admin_dashboard.php');
        exit();
    }
    $stmt->close();
} else {
    $_SESSION['message'] = "Invalid Shop ID.";
    $_SESSION['message_type'] = "error";
    header('Location: admin_dashboard.php');
    exit();
}

// Fetch the products for the shop using shop_user_id
$products_query = "SELECT * FROM products WHERE shop_user_id = ?";
$products_stmt = $conn->prepare($products_query);
$products_stmt->bind_param("i", $shop['user_id']);
$products_stmt->execute();
$products_result = $products_stmt->get_result();

// Calculate the total sales (sum of the price of all products sold)
$total_sales_query = "
    SELECT SUM(p.product_price) AS total_sales
    FROM product_purchases pp
    JOIN products p ON pp.product_id = p.product_id
    WHERE p.shop_user_id = ?";
$total_sales_stmt = $conn->prepare($total_sales_query);
$total_sales_stmt->bind_param("i", $shop['user_id']);
$total_sales_stmt->execute();
$total_sales_result = $total_sales_stmt->get_result();
$total_sales_data = $total_sales_result->fetch_assoc();
$total_sales = $total_sales_data['total_sales'] ?: 0;  // Default to 0 if no sales

// Close statements (connection can stay open, but it's fine to close at end too)
$total_sales_stmt->close();
$products_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop Profile</title>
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
        margin: 10px 0 22px;
        font-size: 26px;
        font-weight: 900;
        letter-spacing: .2px;
        color: var(--green2);
        text-shadow: 0 2px 0 rgba(255,255,255,.85);
    }

    /* Messages */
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

    /* Images */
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

    /* Back Button (fixed) */
    .back-button{
        position: fixed;
        top: 14px;
        right: 14px;
        z-index: 9999;
        background: linear-gradient(180deg, var(--green) 0%, var(--green2) 100%);
        color: white;
        padding: 10px 16px;
        border: none;
        border-radius: 12px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 900;
        box-shadow: 0 12px 22px rgba(34,197,94,.22);
        transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
        user-select:none;
        white-space: nowrap;
    }
    .back-button:hover{
        transform: translateY(-2px);
        box-shadow: 0 16px 26px rgba(34,197,94,.28);
        filter: brightness(1.02);
        text-decoration:none;
    }

    @media (max-width: 560px){
        h1{ font-size: 22px; }
        .back-button{ padding: 9px 12px; border-radius: 11px; }
        img{ width: 50px; height: 50px; border-radius: 11px; }
        table{ min-width: 720px; }
    }
</style>
</head>
<body>

    <div class="container">
        <h1>Shop Profile: <?php echo htmlspecialchars($shop['shop_name']); ?></h1>

        <!-- ✅ Message from session shows here (after edit redirect) -->
        <?php if (isset($_SESSION['message'])) : ?>
            <p class="message <?php echo $_SESSION['message_type'] ?? 'success'; ?>">
                <?php echo htmlspecialchars($_SESSION['message']); ?>
            </p>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>

        <!-- Shop Details -->
        <div class="card">
            <h2>Shop Details</h2>
            <table>
                <tr>
                    <th>Shop Name</th>
                    <td><?php echo htmlspecialchars($shop['shop_name']); ?></td>
                </tr>
                <tr>
                    <th>Shop Location</th>
                    <td><?php echo htmlspecialchars($shop['shop_location']); ?></td>
                </tr>
                <tr>
                    <th>Shop User</th>
                    <td><?php echo htmlspecialchars($shop['name']); ?></td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td><?php echo htmlspecialchars($shop['email']); ?></td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td><?php echo ($shop['shop_approved'] == 1) ? 'Approved' : 'Pending'; ?></td>
                </tr>
            </table>
        </div>

        <!-- Display Total Sales -->
        <div class="card">
            <h2>Total Sales</h2>
            <p><strong>Total Sales: </strong> <?php echo number_format($total_sales, 2); ?></p>
        </div>

        <!-- Edit Shop Profile Button -->
        <a href="edit_shop_profile.php?id=<?php echo (int)$shop['user_id']; ?>">
            <button>Edit Shop Profile</button>
        </a>

        <br><br>

        <!-- Products List -->
        <div class="card">
            <h2>Products List</h2>
            <?php if ($products_result->num_rows > 0) : ?>
                <table>
                    <tr>
                        <th>Product Name</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Product Image</th>
                        <th>Actions</th>
                    </tr>
                    <?php while ($product = $products_result->fetch_assoc()) : ?>
                        <tr>
                            <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($product['product_price']); ?></td>
                            <td><?php echo htmlspecialchars($product['available_stock']); ?></td>
                            <td>
                                <?php if (!empty($product['product_image'])) : ?>
                                    <img src="<?php echo htmlspecialchars($product['product_image']); ?>" alt="Product Image">
                                <?php else : ?>
                                    No image available
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="edit_product.php?id=<?php echo (int)$product['product_id']; ?>">Edit</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            <?php else : ?>
                <p>No products found for this shop.</p>
            <?php endif; ?>
        </div>

        <br><br>

        <a href="admin_dashboard.php" class="back-button">Back to Dashboard</a>
    </div>

</body>
</html>
<?php
// Optional: close connection at the end
$conn->close();
?>
