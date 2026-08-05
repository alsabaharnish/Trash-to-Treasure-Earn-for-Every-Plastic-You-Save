<?php
session_start();
include('db.php');

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Fetch product data if ID is passed in the URL
if (isset($_GET['id'])) {
    $product_id = $_GET['id'];

    // Query to fetch the product data
    $product_query = "SELECT * FROM products WHERE product_id = ?";
    $stmt = $conn->prepare($product_query);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product_result = $stmt->get_result();

    if ($product_result->num_rows > 0) {
        $product = $product_result->fetch_assoc();
    } else {
        $_SESSION['message'] = "Product not found.";
        $_SESSION['message_type'] = "error";
        header('Location: admin_dashboard.php');
        exit();
    }
} else {
    $_SESSION['message'] = "Invalid product ID.";
    $_SESSION['message_type'] = "error";
    header('Location: admin_dashboard.php');
    exit();
}

// Update product data on form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_name = $_POST['product_name'];
    $product_price = $_POST['product_price'];
    $available_stock = $_POST['available_stock'];

    // Handle the image upload if a new image is provided
    $product_image = $_FILES['product_image'];
    $image_name = $product_image['name'];
    $image_tmp = $product_image['tmp_name'];
    $image_error = $product_image['error'];

    // If image is provided, upload it and update product image path
    if ($image_error === 0) {
        // Define the file upload path and allowed file types
        $image_extension = pathinfo($image_name, PATHINFO_EXTENSION);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array(strtolower($image_extension), $allowed_extensions)) {
            $new_image_name = uniqid('product_', true) . '.' . $image_extension;
            $image_path = 'uploads/products/' . $new_image_name;

            // Move the image to the upload folder
            if (move_uploaded_file($image_tmp, $image_path)) {
                // Update the product details in the database
                $update_product_query = "UPDATE products SET product_name = ?, product_price = ?, available_stock = ?, product_image = ? WHERE product_id = ?";
                $update_product_stmt = $conn->prepare($update_product_query);
                $update_product_stmt->bind_param("sdiss", $product_name, $product_price, $available_stock, $image_path, $product_id);
            }
        }
    } else {
        // If no new image is uploaded, update product data without changing the image
        $update_product_query = "UPDATE products SET product_name = ?, product_price = ?, available_stock = ? WHERE product_id = ?";
        $update_product_stmt = $conn->prepare($update_product_query);
        $update_product_stmt->bind_param("sdii", $product_name, $product_price, $available_stock, $product_id);
    }

    // Execute the update
    if ($update_product_stmt->execute()) {
        $_SESSION['message'] = "Product updated successfully!";
        $_SESSION['message_type'] = "success";
        header('Location: view_shop_profile.php?id=' . $product['shop_user_id']);  // Redirect back to shop profile page
        exit();
    } else {
        $_SESSION['message'] = "Error updating the product.";
        $_SESSION['message_type'] = "error";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product</title>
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
        width:min(760px, 92%);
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

    /* message banner (your page prints .message) */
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

    /* turn the form into a card without changing HTML */
    form{
        background: linear-gradient(180deg, #ffffff 0%, #fbfffd 100%);
        border-radius: calc(var(--radius) + 2px);
        box-shadow: var(--shadow);
        border: 1px solid var(--line);
        padding: 18px;
    }

    label{
        display:block;
        margin: 12px 0 6px;
        font-weight: 900;
        color:#0f172a;
    }

    input[type="text"],
    input[type="number"]{
        width: 100%;
        padding: 11px 12px;
        font-size: 15px;
        border-radius: 12px;
        border: 1px solid rgba(34,197,94,.45);
        background: #ffffff;
        outline: none;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    input[type="text"]:focus,
    input[type="number"]:focus{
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

    button{
        margin-top: 14px;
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

    /* Back link button */
    .back-button{
        display:inline-block;
        margin-top: 14px;
        background: #ffffff;
        color: #0f172a;
        padding: 10px 16px;
        border: 1px solid var(--line);
        border-radius: 12px;
        text-decoration:none;
        font-weight: 900;
        box-shadow: 0 8px 16px rgba(0,0,0,.06);
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .back-button:hover{
        transform: translateY(-1px);
        box-shadow: 0 12px 22px rgba(0,0,0,.10);
        text-decoration:none;
    }

    @media (max-width: 560px){
        h1{ font-size: 22px; }
        form{ padding: 16px; }
    }
</style>

</head>
<body>

    <div class="container">
        <h1>Edit Product: <?php echo htmlspecialchars($product['product_name']); ?></h1>

        <?php if (isset($_SESSION['message'])) : ?>
            <p class="message <?php echo $_SESSION['message_type']; ?>"><?php echo $_SESSION['message']; ?></p>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <form action="edit_product.php?id=<?php echo $product['product_id']; ?>" method="POST" enctype="multipart/form-data">
            <label for="product_name">Product Name:</label>
            <input type="text" name="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>" required><br><br>

            <label for="product_price">Product Price:</label>
            <input type="number" name="product_price" value="<?php echo htmlspecialchars($product['product_price']); ?>" required><br><br>

            <label for="available_stock">Available Stock:</label>
            <input type="number" name="available_stock" value="<?php echo htmlspecialchars($product['available_stock']); ?>" required><br><br>

            <label for="product_image">Product Image:</label>
            <input type="file" name="product_image" accept="image/*"><br><br>

            <button type="submit">Update Product</button>
        </form>

        <br><br>

        <!-- Back to Shop Profile Button -->
        <a href="view_shop_profile.php?id=<?php echo $product['shop_user_id']; ?>" class="back-button">Back to Shop Profile</a>
    </div>

</body>
</html>
