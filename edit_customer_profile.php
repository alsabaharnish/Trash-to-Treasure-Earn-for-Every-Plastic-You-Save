<?php
session_start();
include('db.php');

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Check if the customer ID is passed in the URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "No customer ID provided.";
    exit();
}

$customer_id = $_GET['id']; // Get the customer ID from the URL

// Fetch the customer details from the database
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();

// If no customer is found, redirect to the admin dashboard
if ($result->num_rows == 0) {
    echo "Customer not found.";
    exit();
}

$customer = $result->fetch_assoc();

// Handle form submission to update customer info
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $total_points = $_POST['total_points'];

    // Update the customer details in the database
    $update_stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, total_points = ? WHERE user_id = ?");
    $update_stmt->bind_param("ssii", $name, $email, $total_points, $customer_id);

    if ($update_stmt->execute()) {
        $_SESSION['message'] = "Customer updated successfully!";
        header('Location: admin_dashboard.php');
        exit();
    } else {
        echo "Error updating customer.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer</title>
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

    /* Message banner */
    .message{
        font-size: 14px;
        font-weight: 800;
        text-align: center;
        margin: 12px 0 18px;
        padding: 12px 14px;
        border-radius: 12px;
        border: 1px solid var(--line);
        background: rgba(34,197,94,.08);
        color: #14532d;
        box-shadow: 0 6px 14px rgba(0,0,0,.06);
    }

    /* Card */
    .card{
        background: linear-gradient(180deg, #ffffff 0%, #fbfffd 100%);
        border-radius: calc(var(--radius) + 2px);
        box-shadow: var(--shadow);
        border: 1px solid var(--line);
        padding: 18px;
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .card:hover{
        transform: translateY(-2px);
        box-shadow: var(--shadow2);
    }

    .card h2{
        margin: 6px 0 14px;
        text-align:center;
        color:#0f172a;
        font-size: 22px;
        font-weight: 900;
        letter-spacing: .2px;
    }

    /* Form groups */
    .form-group{
        margin-bottom: 14px;
    }

    .form-group label{
        display:block;
        margin: 10px 0 6px;
        font-weight: 900;
        color:#0f172a;
        font-size: 14px;
    }

    .form-group input{
        width: 100%;
        padding: 11px 12px;
        font-size: 15px;
        border-radius: 12px;
        border: 1px solid rgba(34,197,94,.45);
        background: #ffffff;
        outline: none;
        transition: box-shadow .18s ease, border-color .18s ease;
    }

    .form-group input:focus{
        border-color: rgba(34,197,94,.8);
        box-shadow: 0 0 0 4px rgba(34,197,94,.18);
    }

    /* Primary button */
    .form-group button{
        width: 100%;
        margin-top: 6px;
        background: linear-gradient(180deg, var(--green) 0%, var(--green2) 100%);
        color: #fff;
        padding: 11px 16px;
        border: none;
        border-radius: 12px;
        cursor: pointer;
        font-weight: 900;
        font-size: 15px;
        box-shadow: 0 10px 18px rgba(34,197,94,.22);
        transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
        white-space: nowrap;
    }
    .form-group button:hover{
        transform: translateY(-2px);
        box-shadow: 0 14px 22px rgba(34,197,94,.28);
        filter: brightness(1.02);
    }

    /* Back button */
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

    @media (max-width: 560px){
        .card{ padding: 16px; }
        .card h2{ font-size: 20px; }
    }
</style>

</head>
<body>

<div class="container">
    <!-- Display message from session if any -->
    <?php if (isset($_SESSION['message'])) : ?>
        <p class="message"><?php echo $_SESSION['message']; ?></p>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <div class="card">
        <h2>Edit Customer: <?php echo $customer['name']; ?></h2>

        <form action="edit_customer_profile.php?id=<?php echo $customer['user_id']; ?>" method="POST">
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" name="name" value="<?php echo $customer['name']; ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" value="<?php echo $customer['email']; ?>" required>
            </div>

            <div class="form-group">
                <label for="total_points">Total Points</label>
                <input type="number" name="total_points" value="<?php echo $customer['total_points']; ?>" required>
            </div>

            <div class="form-group">
                <button type="submit">Update Customer</button>
            </div>
        </form>

        <a href="admin_dashboard.php" class="back-button">Back to Dashboard</a>
    </div>
</div>

</body>
</html>
