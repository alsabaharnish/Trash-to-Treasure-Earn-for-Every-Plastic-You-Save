
<?php
// Include database connection
include('db.php');
session_start(); // Start session to check the login status

// Ensure the user is logged in as a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'customer') {
    header('Location: login.php');  // Redirect to login page if not logged in
    exit();
}

$user_id = $_SESSION['user_id']; // Get the user ID from the session

// Query to fetch the user's total points and name
$stmt = $conn->prepare("SELECT total_points, name FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$total_points = $user['total_points']; // Store total points in a variable
$customer_name = $user['name']; // Store customer name

// Query to fetch the total redeemed points by the customer (sum of product prices from purchases)
$redeemed_query = "SELECT SUM(p.product_price) AS total_redeemed 
                   FROM product_purchases pp
                   JOIN products p ON pp.product_id = p.product_id
                   WHERE pp.user_id = ?";
$redeemed_stmt = $conn->prepare($redeemed_query);
$redeemed_stmt->bind_param("i", $user_id);
$redeemed_stmt->execute();
$redeemed_result = $redeemed_stmt->get_result();
$redeemed_row = $redeemed_result->fetch_assoc();
$total_redeemed_points = $redeemed_row['total_redeemed'] ? $redeemed_row['total_redeemed'] : 0; // Default to 0 if no redeemed points

// ✅ Query to fetch available products ONLY from approved shops (SORT by product name)
$product_query = "
    SELECT p.*
    FROM products p
    JOIN shops s ON p.shop_id = s.shop_id
    WHERE s.shop_approved = 1
    ORDER BY p.product_name ASC
";
$product_result = $conn->query($product_query);

// Query to fetch the submission history for the user
$submission_query = "SELECT * FROM plastic_submission WHERE user_id = ? ORDER BY submission_id DESC";
$submission_stmt = $conn->prepare($submission_query);
$submission_stmt->bind_param("i", $user_id);
$submission_stmt->execute();
$submission_result = $submission_stmt->get_result();

// Query to fetch purchased products for the user
$purchased_query = "SELECT p.product_name, pp.purchase_date, p.product_price, p.product_image FROM product_purchases pp
                    JOIN products p ON pp.product_id = p.product_id
                    WHERE pp.user_id = ? ORDER BY pp.purchase_date DESC";
$purchased_stmt = $conn->prepare($purchased_query);
$purchased_stmt->bind_param("i", $user_id);
$purchased_stmt->execute();
$purchased_result = $purchased_stmt->get_result();

// ✅ Query to fetch the user's wishlist (SORT by product name)
$wishlist_query = "
           SELECT p.product_name, p.product_price, s.shop_name, w.wishlist_id,
           p.available_stock, p.product_image 
           FROM wishlist w
           JOIN products p ON w.product_id = p.product_id
           JOIN shops s ON p.shop_id = s.shop_id
           WHERE w.user_id = ?
           AND s.shop_approved = 1
           ORDER BY p.product_name ASC
";
$wishlist_stmt = $conn->prepare($wishlist_query);
$wishlist_stmt->bind_param("i", $user_id);
$wishlist_stmt->execute();
$wishlist_result = $wishlist_stmt->get_result();

// Close the statement
$stmt->close();
$submission_stmt->close();
$purchased_stmt->close();
$wishlist_stmt->close();

// Check for any success or error messages in the session
$message = isset($_SESSION['message']) ? $_SESSION['message'] : '';
unset($_SESSION['message']); // Clear the message after displaying it

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy(); // Destroy session to log out the user
    header('Location: login.php'); // Redirect to login page
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard</title>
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
  --shadow2: 0 6px 16px rgba(0,0,0,.10);
  --radius: 14px;
}

*{ box-sizing:border-box; }

body{
  font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, "Noto Sans", "Helvetica Neue", sans-serif;
  margin:0;
  padding:0;
  background:
    radial-gradient(1200px 600px at 20% -10%, rgba(34,197,94,.18), transparent 60%),
    radial-gradient(900px 500px at 90% 0%, rgba(59,130,246,.10), transparent 60%),
    var(--bg);
  color:var(--text);
  line-height:1.45;
}

.container{
  width:min(1120px, 92%);
  margin:0 auto;
  padding:28px 0 40px;
}

/* =========================
   Top welcome / points card
   ========================= */
.customer-info{
  background: linear-gradient(180deg, #ffffff 0%, #fbfffd 100%);
  border: 1px solid var(--line);
  border-radius: calc(var(--radius) + 6px);
  box-shadow: var(--shadow);
  padding:18px 18px 10px;
  margin-bottom: 14px;
  position: relative;
  overflow: hidden;
}

.customer-info::before{
  content:"";
  position:absolute;
  inset:0;
  background: radial-gradient(700px 250px at 10% 0%, rgba(34,197,94,.16), transparent 60%);
  pointer-events:none;
}

.customer-info p{
  margin: 10px 0;
  position: relative;
  z-index: 1;
}

.customer-info p:first-child{
  text-align:center;
  font-size: 30px;
  font-weight: 800;
  letter-spacing: .2px;
  color: var(--green2);
  margin-top: 6px;
  margin-bottom: 14px;
}

.customer-info p:first-child strong{
  color:#0f172a;
  font-size: 34px;
  font-weight: 900;
}

/* ✅ IMPORTANT FIX:
   After adding User ID line, nth-child styling breaks.
   So we style ALL lines after the welcome line consistently. */
.customer-info p:not(:first-child){
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap: 12px;
  padding: 12px 14px;
  border: 1px solid var(--line);
  background: #ffffff;
  border-radius: 12px;
}

.customer-info p:not(:first-child) strong{
  font-size: 15px;
  font-weight: 800;
  color: #14532d;
}

.customer-info p:not(:first-child) span{
  font-size: 18px;
  font-weight: 900;
  color: #0f172a;
  white-space: nowrap;
}

/* Keep your user-id-line class (works same, but consistent now) */
.user-id-line{
  /* no special overrides needed */
}

/* =========================
   Message banner
   ========================= */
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

/* =========================
   Cards & headings
   ========================= */
.card{
  background: var(--card);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  margin-bottom: 18px;
  padding: 18px;
  border: 1px solid var(--line);
  overflow-x: auto; /* allow table scroll if needed on small screens */
}

.card h2{
  margin: 2px 0 14px;
  color: #0f172a;
  font-size: 20px;
  font-weight: 900;
  letter-spacing: .2px;
  display:flex;
  align-items:center;
  gap:10px;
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

h3{
  margin: 14px 0 10px;
  font-size: 16px;
  color: #111827;
  font-weight: 900;
}

/* =========================
   Tabs
   ========================= */
.tabs{
  display:flex;
  gap:10px;
  background: rgba(255,255,255,.7);
  border: 1px solid var(--line);
  padding: 10px;
  border-radius: 14px;
  box-shadow: 0 8px 18px rgba(0,0,0,.06);
  margin: 14px 0 18px;
  backdrop-filter: blur(6px);
}

.tabs button{
  flex: 1;
  border-radius: 12px;
  padding: 10px 14px;
  border: 1px solid transparent;
  background: #eef2ff;
  color: #111827;
  font-weight: 900;
  cursor: pointer;
  box-shadow: none;
  transition: transform .18s ease, background .18s ease, box-shadow .18s ease;
}

.tabs button:hover{
  transform: translateY(-1px);
  box-shadow: var(--shadow2);
}

.tabs button.active{
  background: linear-gradient(180deg, rgba(34,197,94,.18), rgba(34,197,94,.08));
  border-color: rgba(34,197,94,.35);
  color: #14532d;
}

/* Tab content */
.tab-content{ display:none; }
.tab-content.active{ display:block; }

/* =========================
   Logout button
   ========================= */
.logout-button{
  background: linear-gradient(180deg, var(--red) 0%, var(--red2) 100%);
  color:#fff;
  padding: 10px 16px;
  border:none;
  border-radius: 12px;
  cursor:pointer;
  position: fixed;
  top: 18px;
  right: 18px;
  font-size: 14px;
  font-weight: 900;
  text-decoration:none;
  box-shadow: 0 12px 22px rgba(239,68,68,.28);
  transition: transform .18s ease, box-shadow .18s ease;
  z-index: 999;
}
.logout-button:hover{
  transform: translateY(-2px);
  box-shadow: 0 16px 26px rgba(239,68,68,.32);
}

/* =========================
   Forms layout
   ========================= */
.row{
  display:flex;
  flex-wrap: wrap;
  gap: 12px;
  justify-content: space-between;
  align-items: flex-start;
}
.column{
  flex: 1 1 260px;
  width:auto;
  margin-bottom: 10px;
}

label{
  font-weight: 900;
  color:#0f172a;
  display:block;
  margin-bottom: 6px;
}

/* Equal size for weight + select */
input[type="number"],
select{
  width: 100%;
  padding: 11px 12px;
  font-size: 15px;
  border-radius: 12px;
  border: 1px solid rgba(34,197,94,.45);
  background: #ffffff;
  outline: none;
  transition: box-shadow .18s ease, border-color .18s ease;
}
input[type="number"]:focus,
select:focus{
  border-color: rgba(34,197,94,.8);
  box-shadow: 0 0 0 4px rgba(34,197,94,.18);
}

input[type="file"]{
  width: 100%;
  padding: 10px;
  border-radius: 12px;
  border: 1px dashed rgba(17,24,39,.25);
  background: rgba(255,255,255,.8);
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
  box-shadow: none;
  transform: none;
  color: #334155;
}

/* Remove button */
button.remove-btn{
  background: linear-gradient(180deg, var(--red) 0%, var(--red2) 100%);
  box-shadow: 0 10px 18px rgba(239,68,68,.22);
  margin: 0 auto;
  display: inline-block;
}
button.remove-btn:hover{
  box-shadow: 0 14px 22px rgba(239,68,68,.28);
}

/* =========================
   Tables (clean + consistent)
   ========================= */
table{
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  margin: 10px 0 0;
  min-width: 780px;
}

table th, table td{
  padding: 12px 12px;
  text-align: left;
  border-bottom: 1px solid var(--line);
  vertical-align: middle;
  font-size: 14px;
}

table th{
  background: #f8fafc;
  color: #111827;
  font-weight: 900;
}

/* zebra + hover */
table tr:nth-child(even) td{
  background: rgba(15,23,42,.02);
}
table tr:hover td{
  background: rgba(34,197,94,.06);
}

/* Images inside tables */
table img{
  border-radius: 10px;
  border: 1px solid rgba(17,24,39,.12);
  background: #fff;
  object-fit: cover;
}

/* ✅ FIX: Alignment rules scoped so other tables don't break */

/* Wishlist table (2nd card under #submit-plastic) */
#submit-plastic .card:nth-of-type(2) table td:nth-child(4){
  text-align: center;
  font-weight: 900;
  color:#0f172a;
}
#submit-plastic .card:nth-of-type(2) table td:nth-child(7){
  text-align: center;
}

/* Shop Products table */
#shopProductsTable td:nth-child(2),
#shopProductsTable td:nth-child(3),
#shopProductsTable td:nth-child(4){
  white-space: nowrap;
}
#shopProductsTable td:nth-child(2){
  text-align:center;
  font-weight:900;
  color:#0f172a;
}

/* =========================
   Shop Products Search box
   ========================= */
.shop-search-wrap{
  display:flex;
  justify-content:flex-start;
  align-items:center;
  margin-bottom: 12px;
  gap: 10px;
  flex-wrap: wrap;
}
.shop-search-wrap input{
  width: 340px;
  max-width: 100%;
  padding: 11px 12px;
  font-size: 15px;
  border-radius: 12px;
  border: 1px solid rgba(34,197,94,.45);
  outline:none;
  background: #ffffff;
  transition: box-shadow .18s ease, border-color .18s ease;
}
.shop-search-wrap input:focus{
  border-color: rgba(34,197,94,.8);
  box-shadow: 0 0 0 4px rgba(34,197,94,.18);
}
.shop-search-wrap small{
  color: var(--muted);
  font-weight: 800;
}

/* =========================
   Mobile tweaks + card-table mode
   ========================= */
@media (max-width: 768px){
  .logout-button{ top: 12px; right: 12px; }
  .customer-info p:first-child{ font-size: 24px; }
  .customer-info p:first-child strong{ font-size: 28px; }
  table{ min-width: 0 !important; }
}

/* ✅ Mobile: Convert tables to card-style (no horizontal scroll) */
@media (max-width: 768px){

  table thead,
  table th{
    display:none !important;
  }

  table, tbody, tr, td{
    display:block !important;
    width:100% !important;
  }

  table tbody tr{
    background:#fff;
    border:1px solid var(--line, #e5e7eb);
    border-radius: 14px;
    box-shadow: 0 8px 18px rgba(0,0,0,.06);
    margin: 12px 0;
    overflow:hidden;
  }

  table tbody td{
    display:flex !important;
    justify-content:space-between;
    align-items:center;
    gap: 12px;
    padding: 10px 12px;
    border-bottom:1px solid var(--line, #e5e7eb) !important;
    text-align:left !important;
  }

  table tbody td:last-child{
    border-bottom:none !important;
  }

  table tbody td::before{
    content:"";
    font-weight:900;
    color: var(--muted, #6b7280);
    flex: 0 0 45%;
  }

  table tbody td > *{
    flex: 1 1 auto;
  }

  table tbody td img{
    width: 64px !important;
    height: 64px !important;
    border-radius: 12px;
    object-fit: cover;
  }

  table tbody td form{
    margin:0 !important;
    display:flex;
    justify-content:flex-end;
    width:100%;
  }

  /* Labels: Wishlist */
  #submit-plastic .card:nth-of-type(2) table tbody td:nth-child(1)::before{ content:"Product Name"; }
  #submit-plastic .card:nth-of-type(2) table tbody td:nth-child(2)::before{ content:"Price"; }
  #submit-plastic .card:nth-of-type(2) table tbody td:nth-child(3)::before{ content:"Shop"; }
  #submit-plastic .card:nth-of-type(2) table tbody td:nth-child(4)::before{ content:"Quantity"; }
  #submit-plastic .card:nth-of-type(2) table tbody td:nth-child(5)::before{ content:"Image"; }
  #submit-plastic .card:nth-of-type(2) table tbody td:nth-child(6)::before{ content:"Buy"; }
  #submit-plastic .card:nth-of-type(2) table tbody td:nth-child(7)::before{ content:"Remove"; }

  /* Labels: Shop Products */
  #shopProductsTable tbody td:nth-child(1)::before{ content:"Product Name"; }
  #shopProductsTable tbody td:nth-child(2)::before{ content:"Quantity"; }
  #shopProductsTable tbody td:nth-child(3)::before{ content:"Price"; }
  #shopProductsTable tbody td:nth-child(4)::before{ content:"Shop"; }
  #shopProductsTable tbody td:nth-child(5)::before{ content:"Image"; }
  #shopProductsTable tbody td:nth-child(6)::before{ content:"Buy"; }
  #shopProductsTable tbody td:nth-child(7)::before{ content:"Wishlist"; }

  /* Labels: Purchased Products (1st table in history card) */
  #your-history .card table:nth-of-type(1) tbody td:nth-child(1)::before{ content:"Product Name"; }
  #your-history .card table:nth-of-type(1) tbody td:nth-child(2)::before{ content:"Price"; }
  #your-history .card table:nth-of-type(1) tbody td:nth-child(3)::before{ content:"Purchase Date"; }
  #your-history .card table:nth-of-type(1) tbody td:nth-child(4)::before{ content:"Image"; }

  /* Labels: Plastic Submission (2nd table in history card) */
  #your-history .card table:nth-of-type(2) tbody td:nth-child(1)::before{ content:"Submission ID"; }
  #your-history .card table:nth-of-type(2) tbody td:nth-child(2)::before{ content:"Plastic Type"; }
  #your-history .card table:nth-of-type(2) tbody td:nth-child(3)::before{ content:"Weight (kg)"; }
  #your-history .card table:nth-of-type(2) tbody td:nth-child(4)::before{ content:"Points"; }
  #your-history .card table:nth-of-type(2) tbody td:nth-child(5)::before{ content:"Image"; }
}
</style>
</head>

<body>

<div class="container">
    <div class="customer-info">
        <p>Welcome, <strong><?php echo $customer_name; ?></strong></p>
        <p class="user-id-line"><strong>User ID:</strong> <span><?php echo $user_id; ?></span></p>

        <p>
          <strong>&nbsp Total Points:</strong>
          <span><?php echo $total_points; ?></span>
        </p>

        <p>
           <strong> &nbsp Total Redeemed Points:</strong>
           <span><?php echo $total_redeemed_points; ?></span>
        </p>
    </div>

    <?php if ($message) : ?>
        <p class="message <?php echo strpos($message, 'success') !== false ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
        </p>
    <?php endif; ?>

    <a href="?logout=true" class="logout-button">Logout</a>

    <div class="tabs">
        <button class="tab-link active" data-tab="submit-plastic">Home</button>
        <button class="tab-link" data-tab="your-history">Your History</button>
    </div>

    <div class="tab-content active" id="submit-plastic">
        <div class="card">
            <h2>Submit Plastic</h2>
            <form action="submit_plastic.php" method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="column">
                        <input type="number" name="weight" placeholder="Input Weight (kg)" required>
                    </div>
                    <div class="column">
                        <select name="plastic_type" required>
                            <option value="" disabled selected>Select Plastic Type</option>
                            <option value="Bottle">Bottle</option>
                            <option value="Bag">Bag</option>
                            <option value="Can">Can</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="column">
                        <label for="image">Attach Image: </label>
                        <input type="file" name="image" accept="image/*" required>
                    </div>
                </div>
                <button type="submit">Submit Plastic</button>
            </form>
        </div>

        <div class="card">
            <h2>Your Wishlist</h2>
            <table>
                <tr>
                    <th>Product Name</th>
                    <th>Price</th>
                    <th>Shop</th>
                    <th>Quantity Available</th>
                    <th>Product Image</th>
                    <th>Buy</th>
                    <th>Remove from Wishlist</th>
                </tr>
                <?php while ($wishlist = $wishlist_result->fetch_assoc()) : ?>
                    <tr>
                        <td><?php echo $wishlist['product_name']; ?></td>
                        <td><?php echo $wishlist['product_price']; ?></td>
                        <td><?php echo $wishlist['shop_name']; ?></td>
                        <td><?php echo $wishlist['available_stock']; ?></td>
                        <td><img src="<?php echo $wishlist['product_image']; ?>" width="50" height="50" alt="Product Image"></td>
                        <td>
                            <?php if ($total_points >= $wishlist['product_price'] && $wishlist['available_stock'] > 0) : ?>
                                <form action="purchase_from_wishlist.php" method="POST">
                                    <input type="hidden" name="wishlist_id" value="<?php echo $wishlist['wishlist_id']; ?>">
                                    <button type="submit">Buy</button>
                                </form>
                            <?php else : ?>
                                <button disabled>Not enough points or out of stock</button>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form action="remove_from_wishlist.php" method="POST">
                                <input type="hidden" name="wishlist_id" value="<?php echo $wishlist['wishlist_id']; ?>">
                                <button type="submit" class="remove-btn">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <div class="card">
            <h2>Shop Products</h2>

            <!-- ✅ Search box -->
            <div class="shop-search-wrap">
                <label for="product_search">Search by Product or Shop Name: </label>
                <input
                    type="text"
                    id="shopProductSearch"
                    placeholder="Type to search... (e.g. Bag/Aarong)"
                    autocomplete="off"
                >
                <small id="shopSearchCount"></small>
            </div>

            <table id="shopProductsTable">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Shop</th>
                        <th>Product Image</th>
                        <th>Buy</th>
                        <th>Add to Wishlist</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                if ($product_result && $product_result->num_rows > 0) :
                    while ($product = $product_result->fetch_assoc()) :
                        $product_name = htmlspecialchars($product['product_name']);
                        $quantity = $product['available_stock'];
                        $product_price = $product['product_price'];
                        $product_image = $product['product_image'];

                        $shop_query = $conn->prepare("SELECT shop_name FROM shops WHERE shop_id = ?");
                        $shop_query->bind_param("i", $product['shop_id']);
                        $shop_query->execute();
                        $shop_result = $shop_query->get_result();
                        $shop_data = $shop_result->fetch_assoc();
                        $shop_name = htmlspecialchars($shop_data['shop_name']);
                ?>
                    <tr>
                        <td><?php echo $product_name; ?></td>
                        <td><?php echo $quantity; ?></td>
                        <td><?php echo $product_price; ?></td>
                        <td><?php echo $shop_name; ?></td>
                        <td><img src="<?php echo $product_image; ?>" width="50" height="50" alt="Product Image"></td>
                        <td>
                            <?php if ($total_points >= $product_price && $quantity > 0) : ?>
                                <form action="purchase_product.php" method="POST">
                                    <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                    <button type="submit">Buy</button>
                                </form>
                            <?php else : ?>
                                <button disabled>Not enough points or out of stock</button>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form action="add_to_wishlist.php" method="POST">
                                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                <button type="submit">Add to Wishlist</button>
                            </form>
                        </td>
                    </tr>
                <?php
                    endwhile;
                else :
                ?>
                    <tr>
                        <td colspan="7">No products available.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="tab-content" id="your-history">
        <div class="card">
            <h2>Your History</h2>

            <h3>Your Purchased Products</h3>
            <table>
                <tr>
                    <th>Product Name</th>
                    <th>Price</th>
                    <th>Purchase Date</th>
                    <th>Product Image</th>
                </tr>
                <?php while ($purchased = $purchased_result->fetch_assoc()) : ?>
                    <tr>
                        <td><?php echo $purchased['product_name']; ?></td>
                        <td><?php echo $purchased['product_price']; ?></td>
                        <td><?php echo $purchased['purchase_date']; ?></td>
                        <td><img src="<?php echo $purchased['product_image']; ?>" width="50" height="50" alt="Product Image"></td>
                    </tr>
                <?php endwhile; ?>
            </table>

            <h3>Your Plastic Submission History</h3>
            <table>
                <tr>
                    <th>Submission ID</th>
                    <th>Plastic Type</th>
                    <th>Weight (kg)</th>
                    <th>Points Earned</th>
                    <th>Image</th>
                </tr>
                <?php while ($submission = $submission_result->fetch_assoc()) : ?>
                    <tr>
                        <td><?php echo $submission['submission_id']; ?></td>
                        <td><?php echo $submission['plastic_type']; ?></td>
                        <td><?php echo $submission['weight']; ?></td>
                        <td><?php echo $submission['points']; ?></td>
                        <td>
                            <?php if ($submission['image_path']) : ?>
                                <img src="<?php echo $submission['image_path']; ?>" alt="Image" width="100" />
                            <?php else : ?>
                                No image attached.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>

</div>

<script>
    // Tab functionality
    const tabs = document.querySelectorAll('.tab-link');
    const tabContents = document.querySelectorAll('.tab-content');

    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            tabs.forEach(tab => tab.classList.remove('active'));
            this.classList.add('active');
            tabContents.forEach(content => content.classList.remove('active'));
            const activeTab = this.getAttribute('data-tab');
            document.getElementById(activeTab).classList.add('active');
        });
    });

    // Search / Filter in Shop Products (client-side)
    const searchInput = document.getElementById('shopProductSearch');
    const shopTable = document.getElementById('shopProductsTable');
    const shopRows = shopTable ? shopTable.querySelectorAll('tbody tr') : [];
    const countEl = document.getElementById('shopSearchCount');

    function filterShopProducts() {
        const q = (searchInput.value || '').trim().toLowerCase();
        let visible = 0;

        shopRows.forEach(row => {
            const productName = (row.cells[0]?.innerText || '').toLowerCase();
            const shopName = (row.cells[3]?.innerText || '').toLowerCase();
            const match = productName.includes(q) || shopName.includes(q);

            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        if (countEl) {
            countEl.textContent = q ? `Showing ${visible} result(s)` : '';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', filterShopProducts);
        filterShopProducts();
    }
</script>

</body>
</html>

