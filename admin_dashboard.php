<?php
session_start();
include('db.php');

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Fetch admin details
$admin_stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$admin_stmt->bind_param("i", $_SESSION['user_id']);
$admin_stmt->execute();
$admin = $admin_stmt->get_result()->fetch_assoc();

// Search filters
$customerSearch = $_GET['customer_id'] ?? '';
$shopSearch = $_GET['shop_user_id'] ?? '';

// Fetch customers (with optional ID filter)
if ($customerSearch !== '') {
    $customers_stmt = $conn->prepare("SELECT * FROM users WHERE user_type = 'customer' AND user_id = ?");
    $customers_stmt->bind_param("i", $customerSearch);
} else {
    $customers_stmt = $conn->prepare("SELECT * FROM users WHERE user_type = 'customer'");
}
$customers_stmt->execute();
$customers_result = $customers_stmt->get_result();

// Fetch shop users (with optional ID filter)
if ($shopSearch !== '') {
    $shops_stmt = $conn->prepare(
        "SELECT users.*, shops.shop_name,shops.shop_approved
         FROM users
         JOIN shops ON users.user_id = shops.shop_user_id
         WHERE users.user_type = 'shop_user' AND users.user_id = ?"
    );
    $shops_stmt->bind_param("i", $shopSearch);
} else {
    $shops_stmt = $conn->prepare(
        "SELECT users.*, shops.shop_name,shops.shop_approved
         FROM users
         JOIN shops ON users.user_id = shops.shop_user_id
         WHERE users.user_type = 'shop_user'"
    );
}
$shops_stmt->execute();
$shops_result = $shops_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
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
    }

    .container{
        width:min(1120px, 92%);
        margin:0 auto;
        padding: 26px 0 60px;
    }

    .top-spacer{ height: 60px; }

    h1{
        text-align:center;
        margin: 8px 0 22px;
        font-size: 28px;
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
        overflow-x: auto; /* tables scroll on small screens */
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

    /* Admin details */
    .card p{
        margin: 8px 0;
        font-size: 14.5px;
        color:#111827;
    }
    .card p strong{
        color:#14532d;
        font-weight: 900;
    }

    /* Message banner */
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

    /* Links */
    a{
        color: var(--green2);
        font-weight: 900;
        text-decoration: none;
    }
    a:hover{ text-decoration: underline; }

    /* ✅ Make ONLY these links red (no extra effect) */
    a.action-danger{
        color: var(--red2) !important;
        font-weight: 900;
    }

    /* Buttons */
    .btn{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:8px;
        padding: 10px 16px;
        border: none;
        border-radius: 12px;
        cursor: pointer;
        font-weight: 900;
        background: linear-gradient(180deg, var(--green) 0%, var(--green2) 100%);
        color: #fff;
        box-shadow: 0 10px 18px rgba(34,197,94,.22);
        transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
        user-select:none;
        white-space: nowrap;
    }
    .btn:hover{
        transform: translateY(-2px);
        box-shadow: 0 14px 22px rgba(34,197,94,.28);
        filter: brightness(1.02);
    }
    .btn:disabled{
        background: #cbd5e1 !important;
        color: #334155 !important;
        cursor: not-allowed;
        box-shadow: none;
        transform: none;
        opacity: .95;
    }

    .btn-red{
        background: linear-gradient(180deg, var(--red) 0%, var(--red2) 100%) !important;
        box-shadow: 0 12px 22px rgba(239,68,68,.28) !important;
    }
    .btn-red:hover{
        box-shadow: 0 16px 26px rgba(239,68,68,.32) !important;
    }

    /* Logout fixed */
    .logout-button{
        position: fixed;
        top: 14px;
        right: 14px;
        z-index: 9999;
    }

    /* Search box */
    .search-box{
        margin: 8px 0 12px;
        display:flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding: 12px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: rgba(255,255,255,.75);
        box-shadow: 0 8px 18px rgba(0,0,0,.06);
        backdrop-filter: blur(6px);
    }
    .search-box label{
        font-weight: 900;
        color:#0f172a;
    }
    .search-box input{
        padding: 11px 12px;
        width: 260px;
        max-width: 100%;
        border-radius: 12px;
        border: 1px solid rgba(34,197,94,.45);
        outline:none;
        background: #ffffff;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .search-box input:focus{
        border-color: rgba(34,197,94,.8);
        box-shadow: 0 0 0 4px rgba(34,197,94,.18);
    }

    .search-actions{
        display:inline-flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }
    .reset-link{
        font-weight: 900;
        color: #0f172a;
        text-decoration:none;
        border: 1px solid var(--line);
        padding: 10px 14px;
        border-radius: 12px;
        background: #ffffff;
        box-shadow: 0 8px 16px rgba(0,0,0,.06);
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .reset-link:hover{
        transform: translateY(-1px);
        box-shadow: 0 12px 22px rgba(0,0,0,.10);
        text-decoration:none;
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
        min-width: 820px; /* keeps columns readable; scroll on small screens */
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

    /* Center actions columns */
    .customer-actions-th,
    .customer-actions-td,
    .shop-actions-th,
    .shop-actions-td{
        text-align:center !important;
        white-space: nowrap;
    }

    /* Pending highlight */
    .row-pending td{
        background: rgba(239,68,68,.10) !important;
    }
    .row-pending:hover td{
        background: rgba(239,68,68,.14) !important;
    }

    /* Mobile tweaks */
    @media (max-width: 560px){
        h1{ font-size: 24px; }
        .btn{ padding: 9px 12px; border-radius: 11px; }
        table{ min-width: 720px; }
    }
</style>

</head>
<body>

    <!-- Logout Button -->
    <button class="btn btn-red logout-button" onclick="window.location.href='login.php'">Logout</button>

    <div class="container">
        <div class="top-spacer"></div>

        <h1>Welcome, Admin</h1>

        <!-- Admin Details -->
        <div class="card">
            <h2>Admin Details</h2>
            <p><strong>Admin ID: </strong><?php echo htmlspecialchars($admin['user_id']); ?></p>
            <p><strong>Admin Name: </strong><?php echo htmlspecialchars($admin['name']); ?></p>
            <p><strong>Admin Email: </strong><?php echo htmlspecialchars($admin['email']); ?></p>
        </div>

        <!-- Display message from session if any -->
        <?php if (isset($_SESSION['message'])) : ?>
            <p class="message <?php echo $_SESSION['message_type'] ?? ''; ?>">
                <?php echo htmlspecialchars($_SESSION['message']); ?>
            </p>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>

        <!-- Customer Profiles Section -->
        <div class="card">
            <h2>Customer Profiles</h2>

            <form method="get" class="search-box">
                <label>Search by Customer ID:</label>
                <input type="number" name="customer_id" value="<?php echo htmlspecialchars($customerSearch); ?>" placeholder="e.g. 17">
                <div class="search-actions">
                    <button class="btn" type="submit">Search</button>
                    <a class="reset-link" href="admin_dashboard.php">Reset</a>
                </div>
            </form>

            <table>
                <tr>
                    <th>User ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Total Points</th>
                    <th class="customer-actions-th">Actions</th>
                </tr>
                <?php while ($customer = $customers_result->fetch_assoc()) : ?>
                    <tr>
                        <td><?php echo htmlspecialchars($customer['user_id']); ?></td>
                        <td><?php echo htmlspecialchars($customer['name']); ?></td>
                        <td><?php echo htmlspecialchars($customer['email']); ?></td>
                        <td><?php echo htmlspecialchars($customer['total_points']); ?></td>
                        <td class="customer-actions-td">
                            <a href="view_customer_profile.php?id=<?php echo $customer['user_id']; ?>">View</a> |
                            <a href="edit_customer_profile.php?id=<?php echo $customer['user_id']; ?>">Edit</a> |
                            <a class="action-danger"
                               href="delete_customer.php?id=<?php echo $customer['user_id']; ?>"
                               onclick="return confirm('Delete this customer?')">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <!-- Shop Users and Shop Details Section -->
        <div class="card">
            <h2>Shop Users and Shop Details</h2>

            <form method="get" class="search-box">
                <label>Search by Shop User ID:</label>
                <input type="number" name="shop_user_id" value="<?php echo htmlspecialchars($shopSearch); ?>" placeholder="e.g. 8">
                <div class="search-actions">
                    <button class="btn" type="submit">Search</button>
                    <a class="reset-link" href="admin_dashboard.php">Reset</a>
                </div>
            </form>

            <table>
                <tr>
                    <th>Shop User ID</th>
                    <th>Shop Name</th>
                    <th>Owner</th>
                    <th>Status</th>
                    <th class="shop-actions-th">Actions</th>
                </tr>
                <?php while ($shop = $shops_result->fetch_assoc()) : ?>
                    <tr class="<?php echo ($shop['shop_approved'] == 0) ? 'row-pending' : ''; ?>">
                        <td><?php echo htmlspecialchars($shop['user_id']); ?></td>
                        <td><?php echo htmlspecialchars($shop['shop_name']); ?></td>
                        <td><?php echo htmlspecialchars($shop['name']); ?></td>
                        <td><?php echo ($shop['shop_approved'] == 1) ? 'Approved' : 'Pending'; ?></td>
                        <td class="shop-actions-td">
                            <a href="view_shop_profile.php?id=<?php echo $shop['user_id']; ?>">View</a> |
                            <?php if ($shop['shop_approved'] == 0) : ?>
                                <a href="approve_shop.php?id=<?php echo $shop['user_id']; ?>&action=approve">Approve</a> |
                            <?php else : ?>
                                <button class="btn" disabled>Approved</button> |
                            <?php endif; ?>
                            <a class="action-danger"
                               href="shop_withdraw.php?id=<?php echo $shop['user_id']; ?>"
                               onclick="return confirm('Withdraw approval?')">Withdraw</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>

    </div>

</body>
</html>

