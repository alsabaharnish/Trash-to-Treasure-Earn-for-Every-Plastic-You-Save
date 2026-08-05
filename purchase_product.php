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

// Query to fetch the user's total points
$stmt = $conn->prepare("SELECT total_points FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$total_points = $user['total_points']; // Store total points in a variable

// Query to fetch available products
$product_query = "SELECT * FROM products";
$product_result = $conn->query($product_query);

// Query to fetch the submission history for the user
$submission_query = "SELECT * FROM plastic_submission WHERE user_id = ?";
$submission_stmt = $conn->prepare($submission_query);
$submission_stmt->bind_param("i", $user_id);
$submission_stmt->execute();
$submission_result = $submission_stmt->get_result();

// Query to fetch purchased products for the user
$purchased_query = "SELECT p.product_name, pp.purchase_date, pp.product_price FROM product_purchases pp
                    JOIN products p ON pp.product_id = p.product_id
                    WHERE pp.user_id = ?";
$purchased_stmt = $conn->prepare($purchased_query);
$purchased_stmt->bind_param("i", $user_id);
$purchased_stmt->execute();
$purchased_result = $purchased_stmt->get_result();

// Query to fetch the user's wishlist (with quantities and shops)
$wishlist_query = "SELECT p.product_name, p.product_price, s.shop_name, w.wishlist_id, p.available_stock 
                   FROM wishlist w
                   JOIN products p ON w.product_id = p.product_id
                   JOIN shops s ON p.shop_id = s.shop_id
                   WHERE w.user_id = ?";
$wishlist_stmt = $conn->prepare($wishlist_query);
$wishlist_stmt->bind_param("i", $user_id);
$wishlist_stmt->execute();
$wishlist_result = $wishlist_stmt->get_result();

// Close the statement
$stmt->close();
$submission_stmt->close();
$purchased_stmt->close();
$wishlist_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard</title>
</head>
<body>
    <h1>Welcome to Your Dashboard!</h1>
    <p><strong>Total Points: </strong><?php echo $total_points; ?></p>

    <!-- Display Products -->
    <h2>Shop Products</h2>
    <table border="1">
        <tr>
            <th>Product Name</th>
            <th>Quantity</th>
            <th>Price</th>
            <th>Shop</th>
            <th>Buy</th>
            <th>Add to Wishlist</th>
        </tr>

        <?php 
        if ($product_result && $product_result->num_rows > 0) :
            while ($product = $product_result->fetch_assoc()) : 
                $product_name = isset($product['product_name']) ? htmlspecialchars($product['product_name']) : 'N/A';
                $quantity = isset($product['available_stock']) ? $product['available_stock'] : 'N/A';        
                $product_price = isset($product['product_price']) ? $product['product_price'] : 'N/A';
                
                // Get the shop information for the product from the shops table
                $shop_query = $conn->prepare("SELECT shop_name FROM shops WHERE shop_id = ?");
                $shop_query->bind_param("i", $product['shop_id']);
                $shop_query->execute();
                $shop_result = $shop_query->get_result();
                $shop_data = $shop_result->fetch_assoc();
                $shop_name = isset($shop_data['shop_name']) ? htmlspecialchars($shop_data['shop_name']) : 'Unknown Shop';
        ?>
            <tr>
                <td><?php echo $product_name; ?></td>
                <td><?php echo $quantity; ?></td>
                <td><?php echo $product_price; ?></td>
                <td><?php echo $shop_name; ?></td>
                <td>
                    <?php if ($total_points >= $product_price) : ?>
                        <!-- Purchase form -->
                        <form action="purchase_product.php" method="POST">
                            <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                            <button type="submit">Buy</button>
                        </form>
                    <?php else : ?>
                        <button disabled>Not enough points</button>
                    <?php endif; ?>
                </td>
                <td>
                    <!-- Add to Wishlist -->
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
                <td colspan="6">No products available.</td>
            </tr>
        <?php endif; ?>
    </table>

    <!-- Submit Plastic Form -->
    <h2>Submit Plastic</h2>
    <form action="submit_plastic.php" method="POST" enctype="multipart/form-data">
        <input type="number" name="weight" placeholder="Weight (kg)" required><br><br>
        <select name="plastic_type" required>
            <option value="Bottle">Bottle</option>
            <option value="Bag">Bag</option>
            <option value="Can">Can</option>
        </select><br><br>
        <label for="image">Attach Image (optional): </label>
        <input type="file" name="image" accept="image/*"><br><br>
        <button type="submit">Submit Plastic</button>
    </form>

    <!-- View Submission History -->
    <h2>Your Plastic Submission History</h2>
    <table border="1">
        <tr>
            <th>Submission ID</th>
            <th>Plastic Type</th>
            <th>Weight (kg)</th>
            <th>Points Earned</th>
            <th>Image</th> <!-- New column for image -->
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

    <!-- View Purchased Products -->
    <h2>Your Purchased Products</h2>
    <table border="1">
        <tr>
            <th>Product Name</th>
            <th>Price</th>
            <th>Purchase Date</th>
        </tr>
        <?php while ($purchased = $purchased_result->fetch_assoc()) : ?>
            <tr>
                <td><?php echo $purchased['product_name']; ?></td>
                <td><?php echo $purchased['product_price']; ?></td>
                <td><?php echo $purchased['purchase_date']; ?></td>
            </tr>
        <?php endwhile; ?>
    </table>

    <!-- View Wishlist -->
    <h2>Your Wishlist</h2>
    <table border="1">
        <tr>
            <th>Product Name</th>
            <th>Price</th>
            <th>Shop</th>
            <th>Quantity Available</th>
            <th>Buy</th>
            <th>Remove from Wishlist</th>
        </tr>
        <?php while ($wishlist = $wishlist_result->fetch_assoc()) : ?>
            <tr>
                <td><?php echo $wishlist['product_name']; ?></td>
                <td><?php echo $wishlist['product_price']; ?></td>
                <td><?php echo $wishlist['shop_name']; ?></td>
                <td><?php echo $wishlist['available_stock']; ?></td>
                <td>
                    <?php if ($total_points >= $wishlist['product_price']) : ?>
                        <!-- Purchase form for wishlist product -->
                        <form action="purchase_from_wishlist.php" method="POST">
                            <input type="hidden" name="wishlist_id" value="<?php echo $wishlist['wishlist_id']; ?>">
                            <button type="submit">Buy</button>
                        </form>
                    <?php else : ?>
                        <button disabled>Not enough points</button>
                    <?php endif; ?>
                </td>
                <td>
                    <!-- Remove from Wishlist -->
                    <form action="remove_from_wishlist.php" method="POST">
                        <input type="hidden" name="wishlist_id" value="<?php echo $wishlist['wishlist_id']; ?>">
                        <button type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>

</body>
</html>
