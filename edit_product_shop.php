<?php
session_start();
include('db.php');

// Ensure the user is logged in as shop user
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'shop_user') {
    header('Location: login.php');
    exit();
}

// Check if 'id' is passed in the URL
if (isset($_GET['id'])) {
    $product_id = $_GET['id'];

    // Fetch the product details based on the product_id
    $product_query = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
    $product_query->bind_param("i", $product_id);
    $product_query->execute();
    $product_result = $product_query->get_result();
    $product = $product_result->fetch_assoc();

    if (!$product) {
        echo "Product not found.";
        exit();
    }
} else {
    echo "Invalid product ID.";
    exit();
}

// Check if the form is submitted to update the product
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['product_name'], $_POST['product_price'], $_POST['available_stock'])) {

    $product_name = $_POST['product_name'];
    $product_price = $_POST['product_price'];
    $available_stock = $_POST['available_stock'];

    // ✅ If a new image is uploaded, update it too
    $new_image_uploaded = (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0 && !empty($_FILES['product_image']['name']));

    if ($new_image_uploaded) {
        $image_name = $_FILES['product_image']['name'];
        $image_tmp  = $_FILES['product_image']['tmp_name'];

        $image_extension = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($image_extension, $allowed_extensions)) {
            $_SESSION['message'] = "Invalid image format. Only JPG, PNG, and GIF are allowed.";
            $_SESSION['message_type'] = "error";
        } else {

            // Ensure the directory exists
            if (!is_dir('uploads/products')) {
                mkdir('uploads/products', 0777, true);
            }

            $new_image_name = uniqid('product_', true) . '.' . $image_extension;
            $image_path = 'uploads/products/' . $new_image_name;

            if (move_uploaded_file($image_tmp, $image_path)) {

                // ✅ Update including product_image
                $update_query = "UPDATE products 
                                SET product_name = ?, product_price = ?, available_stock = ?, product_image = ? 
                                WHERE product_id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("sdisi", $product_name, $product_price, $available_stock, $image_path, $product_id);

                if ($update_stmt->execute()) {
                    $_SESSION['message'] = "You have updated the product: " . $product_name;
                    $_SESSION['message_type'] = "success";
                    header('Location: shop_dashboard.php');
                    exit();
                } else {
                    $_SESSION['message'] = "Error updating product.";
                    $_SESSION['message_type'] = "error";
                }

            } else {
                $_SESSION['message'] = "Image upload failed. Please check folder permission: uploads/products/";
                $_SESSION['message_type'] = "error";
            }
        }

    } else {
        // ✅ Update without changing image
        $update_query = "UPDATE products SET product_name = ?, product_price = ?, available_stock = ? WHERE product_id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("sdii", $product_name, $product_price, $available_stock, $product_id);

        if ($update_stmt->execute()) {
            $_SESSION['message'] = "You have updated the product: " . $product_name;
            $_SESSION['message_type'] = "success";
            header('Location: shop_dashboard.php');
            exit();
        } else {
            $_SESSION['message'] = "Error updating product.";
            $_SESSION['message_type'] = "error";
        }
    }

    // Re-fetch product (so the form shows latest values if error happens)
    $product_query = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
    $product_query->bind_param("i", $product_id);
    $product_query->execute();
    $product_result = $product_query->get_result();
    $product = $product_result->fetch_assoc();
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

        form{
            background: linear-gradient(180deg, #ffffff 0%, #fbfffd 100%);
            border-radius: calc(var(--radius) + 2px);
            box-shadow: var(--shadow);
            border: 1px solid var(--line);
            padding: 18px;
            transition: transform .18s ease, box-shadow .18s ease;
        }
        form:hover{
            transform: translateY(-2px);
            box-shadow: var(--shadow2);
        }

        label{
            display:block;
            margin: 12px 0 6px;
            font-weight: 900;
            color:#0f172a;
            font-size: 14px;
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
            background: rgba(255,255,255,.85);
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

        .back-button{
            display:inline-block;
            margin-top: 14px;
            width: 100%;
            text-align:center;
            background: #ffffff;
            color: #0f172a;
            padding: 11px 16px;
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

        @media (max-width: 560px){
            h1{ font-size: 22px; }
            form{ padding: 16px; }
        }
    </style>
</head>
<body>

    <button class="logout-button" onclick="window.location.href='logout.php'">Logout</button>

    <div class="container">
        <h1>Edit Product</h1>

        <?php if (isset($_SESSION['message'])) : ?>
            <p class="message <?php echo $_SESSION['message_type'] ?? ''; ?>">
                <?php echo htmlspecialchars($_SESSION['message']); ?>
            </p>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>

        <form action="edit_product_shop.php?id=<?php echo $product['product_id']; ?>" method="POST" enctype="multipart/form-data">
            <label for="product_name">Product Name:</label>
            <input type="text" name="product_name" id="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>" required>

            <label for="product_price">Product Price:</label>
            <input type="number" name="product_price" id="product_price" value="<?php echo htmlspecialchars($product['product_price']); ?>" required>

            <label for="available_stock">Available Stock:</label>
            <input type="number" name="available_stock" id="available_stock" value="<?php echo htmlspecialchars($product['available_stock']); ?>" required>

            <label for="product_image">Product Image:</label>
            <input type="file" name="product_image" id="product_image" accept="image/*">

            <button type="submit">Update Product</button>

            <a href="shop_dashboard.php" class="back-button">Back to Dashboard</a>
        </form>
    </div>

</body>
</html>
