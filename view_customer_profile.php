<?php
session_start();
include('db.php');

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Get the customer ID from the URL
if (isset($_GET['id'])) {
    $customer_id = $_GET['id'];

    // Fetch customer details
    $customer_query = "SELECT * FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($customer_query);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $customer_result = $stmt->get_result();
    $customer = $customer_result->fetch_assoc();

    // Fetch customer's purchase history along with product image
    $purchases_query = "SELECT p.product_name, pp.purchase_date, pp.product_price, p.product_image 
                        FROM product_purchases pp
                        JOIN products p ON pp.product_id = p.product_id
                        WHERE pp.user_id = ?";
    $purchases_stmt = $conn->prepare($purchases_query);
    $purchases_stmt->bind_param("i", $customer_id);
    $purchases_stmt->execute();
    $purchases_result = $purchases_stmt->get_result();

    // Fetch customer's plastic submission history
    $submissions_query = "SELECT * FROM plastic_submission WHERE user_id = ?";
    $submissions_stmt = $conn->prepare($submissions_query);
    $submissions_stmt->bind_param("i", $customer_id);
    $submissions_stmt->execute();
    $submissions_result = $submissions_stmt->get_result();

    // Fetch customer's wishlist
    $wishlist_query = "SELECT p.product_name, p.product_price, s.shop_name, w.wishlist_id, p.available_stock, p.product_image 
                       FROM wishlist w
                       JOIN products p ON w.product_id = p.product_id
                       JOIN shops s ON p.shop_id = s.shop_id
                       WHERE w.user_id = ?";
    $wishlist_stmt = $conn->prepare($wishlist_query);
    $wishlist_stmt->bind_param("i", $customer_id);
    $wishlist_stmt->execute();
    $wishlist_result = $wishlist_stmt->get_result();

    // Calculate total redeemed points (sum of product prices in purchases)
    $redeemed_query = "SELECT SUM(p.product_price) AS total_redeemed 
                       FROM product_purchases pp
                       JOIN products p ON pp.product_id = p.product_id
                       WHERE pp.user_id = ?";
    $redeemed_stmt = $conn->prepare($redeemed_query);
    $redeemed_stmt->bind_param("i", $customer_id);
    $redeemed_stmt->execute();
    $redeemed_result = $redeemed_stmt->get_result();
    $redeemed_row = $redeemed_result->fetch_assoc();
    $total_redeemed_points = $redeemed_row['total_redeemed'] ? $redeemed_row['total_redeemed'] : 0;

} else {
    $_SESSION['message'] = "Invalid customer ID.";
    header('Location: admin_dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Profile</title>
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

    .top-spacer{ height: 60px; }

    h1{
        text-align:center;
        margin: 10px 0 22px;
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

    /* Meta details */
    .meta p{
        margin: 10px 0;
        font-size: 14.5px;
        color:#111827;
        display:flex;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid var(--line);
        background: #ffffff;
        border-radius: 12px;
    }
    .meta p strong{
        color:#14532d;
        font-weight: 900;
        white-space: nowrap;
    }

    .muted{ color: var(--muted); font-weight: 700; }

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
    }
    table tr:nth-child(even) td{
        background: rgba(15,23,42,.02);
    }
    table tr:hover td{
        background: rgba(34,197,94,.06);
    }

    /* Image wrapper (keep your structure) */
    .img-wrap{
        width: 56px;
        height: 56px;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid rgba(17,24,39,.12);
        background: #fff;
        box-shadow: 0 10px 18px rgba(0,0,0,.10);
    }
    .img-wrap img{
        width: 100%;
        height: 100%;
        object-fit: cover;
        display:block;
        transition: transform .18s ease;
    }
    .img-wrap:hover img{
        transform: scale(1.10);
    }

    /* Back button (same theme) */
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
        text-align: center;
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
        .img-wrap{ width: 50px; height: 50px; border-radius: 11px; }
        table{ min-width: 720px; }
        .meta p{ flex-direction: column; align-items:flex-start; }
    }
</style>

</head>
<body>

<a href="admin_dashboard.php" class="back-button">Back to Dashboard</a>

<div class="container">
    <div class="top-spacer"></div>

    <h1>Customer Profile: <?php echo $customer['name']; ?></h1>

    <div class="card meta">
        <h2>Customer Details</h2>
        <p><strong>Name:</strong> <?php echo $customer['name']; ?></p>
        <p><strong>Email:</strong> <?php echo $customer['email']; ?></p>
        <p><strong>User Type:</strong> <?php echo $customer['user_type']; ?></p>
        <p><strong>Total Points:</strong> <?php echo $customer['total_points']; ?></p>
        <p><strong>Total Redeemed Points:</strong> <?php echo $total_redeemed_points; ?></p>
    </div>
    <div class="card">
        <h2>Wishlist</h2>
        <table>
            <tr>
                <th>Product Name</th>
                <th>Price</th>
                <th>Shop</th>
                <th>Quantity Available</th>
                <th>Product Image</th>
            </tr>
            <?php while ($wishlist = $wishlist_result->fetch_assoc()) : ?>
                <tr>
                    <td><?php echo $wishlist['product_name']; ?></td>
                    <td><?php echo $wishlist['product_price']; ?></td>
                    <td><?php echo $wishlist['shop_name']; ?></td>
                    <td><?php echo $wishlist['available_stock']; ?></td>
                    <td>
                        <?php if ($wishlist['product_image']) : ?>
                            <div class="img-wrap">
                                <img src="<?php echo $wishlist['product_image']; ?>" alt="Product Image">
                            </div>
                        <?php else : ?>
                            <span class="muted">No image available</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
    <div class="card">
        <h2>Purchase History</h2>
        <table>
            <tr>
                <th>Product Name</th>
                <th>Price</th>
                <th>Purchase Date</th>
                <th>Product Image</th>
            </tr>
            <?php while ($purchase = $purchases_result->fetch_assoc()) : ?>
                <tr>
                    <td><?php echo $purchase['product_name']; ?></td>
                    <td><?php echo $purchase['product_price']; ?></td>
                    <td><?php echo $purchase['purchase_date']; ?></td>
                    <td>
                        <?php if ($purchase['product_image']) : ?>
                            <div class="img-wrap">
                                <img src="<?php echo $purchase['product_image']; ?>" alt="Product Image">
                            </div>
                        <?php else : ?>
                            <span class="muted">No image available</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="card">
        <h2>Plastic Submission History</h2>
        <table>
            <tr>
                <th>Submission ID</th>
                <th>Plastic Type</th>
                <th>Weight (kg)</th>
                <th>Points Earned</th>
                <th>Image</th>
            </tr>
            <?php while ($submission = $submissions_result->fetch_assoc()) : ?>
                <tr>
                    <td><?php echo $submission['submission_id']; ?></td>
                    <td><?php echo $submission['plastic_type']; ?></td>
                    <td><?php echo $submission['weight']; ?></td>
                    <td><?php echo $submission['points']; ?></td>
                    <td>
                        <?php if ($submission['image_path']) : ?>
                            <div class="img-wrap">
                                <img src="<?php echo $submission['image_path']; ?>" alt="Image">
                            </div>
                        <?php else : ?>
                            <span class="muted">No image attached.</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>

</body>
</html>
