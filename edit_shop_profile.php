<?php
session_start();
include('db.php');

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Initialize
$shop = null;
$shop_user_id = null;

// Fetch shop + user details
if (isset($_GET['id'])) {
    $shop_user_id = (int) $_GET['id'];

    $query = "SELECT users.*, shops.shop_name, shops.shop_location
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

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shop_name = trim($_POST['shop_name'] ?? '');
    $shop_location = trim($_POST['shop_location'] ?? '');
    $user_name = trim($_POST['user_name'] ?? '');
    $user_email = trim($_POST['user_email'] ?? '');

    // Update shop
    $update_shop_query = "UPDATE shops SET shop_name = ?, shop_location = ? WHERE shop_user_id = ?";
    $stmt = $conn->prepare($update_shop_query);
    $stmt->bind_param("ssi", $shop_name, $shop_location, $shop_user_id);

    // Update user
    $update_user_query = "UPDATE users SET name = ?, email = ? WHERE user_id = ?";
    $stmt2 = $conn->prepare($update_user_query);
    $stmt2->bind_param("ssi", $user_name, $user_email, $shop_user_id);

    if ($stmt->execute() && $stmt2->execute()) {
        $_SESSION['message'] = "Shop profile updated successfully!";
        $_SESSION['message_type'] = "success";

        // ✅ Redirect to view page
        header('Location: view_shop_profile.php?id=' . $shop_user_id);
        exit();
    } else {
        $_SESSION['message'] = "Error updating profiles.";
        $_SESSION['message_type'] = "error";
    }

    $stmt->close();
    $stmt2->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Shop Profile</title>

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

    /* ✅ Message banner (same style) */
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

    /* ✅ Form as card */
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
    input[type="email"]{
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
    input[type="email"]:focus{
        border-color: rgba(34,197,94,.8);
        box-shadow: 0 0 0 4px rgba(34,197,94,.18);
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
        width: 100%;
    }
    button:hover{
        transform: translateY(-2px);
        box-shadow: 0 14px 22px rgba(34,197,94,.28);
        filter: brightness(1.02);
    }

    /* ✅ Back link like your reset-link style */
    .back-link{
        display:inline-block;
        margin-top: 14px;
        width: 100%;
        text-align:center;
        font-weight: 900;
        color: #0f172a;
        text-decoration:none;
        border: 1px solid var(--line);
        padding: 11px 16px;
        border-radius: 12px;
        background: #ffffff;
        box-shadow: 0 8px 16px rgba(0,0,0,.06);
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .back-link:hover{
        transform: translateY(-1px);
        box-shadow: 0 12px 22px rgba(0,0,0,.10);
        text-decoration:none;
    }

    @media (max-width: 560px){
        h1{ font-size: 22px; }
        form{ padding: 16px; }
        button{ border-radius: 11px; }
        .back-link{ border-radius: 11px; }
    }
</style>
</head>
<body>

<div class="container">
    <h1>Edit Shop Profile</h1>

    <?php if (isset($_SESSION['message'])) : ?>
        <p class="message <?php echo $_SESSION['message_type'] ?? 'success'; ?>">
            <?php echo htmlspecialchars($_SESSION['message']); ?>
        </p>
        <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
    <?php endif; ?>

    <form action="edit_shop_profile.php?id=<?php echo (int)$shop['user_id']; ?>" method="POST">
        <label for="shop_name">Shop Name</label>
        <input type="text" id="shop_name" name="shop_name" value="<?php echo htmlspecialchars($shop['shop_name']); ?>" required>

        <label for="shop_location">Shop Location</label>
        <input type="text" id="shop_location" name="shop_location" value="<?php echo htmlspecialchars($shop['shop_location']); ?>" required>

        <label for="user_name">User Name</label>
        <input type="text" id="user_name" name="user_name" value="<?php echo htmlspecialchars($shop['name']); ?>" required>

        <label for="user_email">User Email</label>
        <input type="email" id="user_email" name="user_email" value="<?php echo htmlspecialchars($shop['email']); ?>" required>

        <button type="submit">Update Profile</button>

        <a class="back-link" href="view_shop_profile.php?id=<?php echo (int)$shop['user_id']; ?>">
            Back to Shop Profile
        </a>
    </form>
</div>

</body>
</html>
