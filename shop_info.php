<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

include('db.php');

// ✅ Validate user_id
if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    echo "Invalid user";
    exit();
}

$user_id = (int) $_GET['user_id'];

// Handle POST (submit shop info)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shop_name = trim($_POST['shop_name'] ?? '');
    $shop_location = trim($_POST['shop_location'] ?? '');

    if ($shop_name === '' || $shop_location === '') {
        $_SESSION['message'] = "Please fill all fields.";
        $_SESSION['message_type'] = "error";
        header("Location: shop_info.php?user_id=" . $user_id);
        exit();
    }

    // ✅ Prevent duplicate shop info for same shop_user_id
    $check = $conn->prepare("SELECT shop_id FROM shops WHERE shop_user_id = ?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;
    $check->close();

    if ($exists) {
        $_SESSION['message'] = "Shop information already submitted.";
        $_SESSION['message_type'] = "error";
        header("Location: login.php");
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO shops (shop_name, shop_location, shop_user_id) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $shop_name, $shop_location, $user_id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Your shop registration information is saved. Now wait for admin approval and then login.";
        $_SESSION['message_type'] = "success";
        $stmt->close();
        header("Location: login.php");
        exit();
    } else {
        $_SESSION['message'] = "Error: " . $stmt->error;
        $_SESSION['message_type'] = "error";
        $stmt->close();
        header("Location: shop_info.php?user_id=" . $user_id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shop Information</title>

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
    width:min(900px, 92%);
    margin:0 auto;
    padding: 26px 0 60px;
}

h1{
    text-align:center;
    margin: 18px 0 18px;
    font-size: 28px;
    font-weight: 900;
    letter-spacing: .2px;
    color: var(--green2);
    text-shadow: 0 2px 0 rgba(255,255,255,.85);
}

.card{
    background: linear-gradient(180deg, #ffffff 0%, #fbfffd 100%);
    border-radius: calc(var(--radius) + 2px);
    box-shadow: var(--shadow);
    border: 1px solid var(--line);
    padding: 18px;
    margin-top: 16px;
}

.card h2{
    margin: 2px 0 14px;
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

label{
    font-weight: 900;
    color:#0f172a;
    display:block;
    margin: 12px 0 6px;
}

input[type="text"]{
    width:100%;
    padding: 11px 12px;
    font-size: 15px;
    border-radius: 12px;
    border: 1px solid rgba(34,197,94,.45);
    background: #ffffff;
    outline: none;
    transition: box-shadow .18s ease, border-color .18s ease;
}
input[type="text"]:focus{
    border-color: rgba(34,197,94,.8);
    box-shadow: 0 0 0 4px rgba(34,197,94,.18);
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
    width: 100%;
    margin-top: 14px;
}
.btn:hover{
    transform: translateY(-2px);
    box-shadow: 0 14px 22px rgba(34,197,94,.28);
    filter: brightness(1.02);
}

.link-btn{
    display:block;
    text-align:center;
    margin-top: 14px;
    font-weight: 900;
    color: var(--green2);
    text-decoration: none;
}
.link-btn:hover{ text-decoration: underline; }

.note{
    margin-top: 10px;
    color: var(--muted);
    font-weight: 800;
    font-size: 13px;
    text-align: center;
}

@media (max-width: 560px){
    h1{ font-size: 24px; }
}
</style>
</head>

<body>
<div class="container">
    <h1>Shop Registration</h1>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="message <?php echo $_SESSION['message_type'] ?? 'success'; ?>">
            <?php echo htmlspecialchars($_SESSION['message']); ?>
        </div>
        <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
    <?php endif; ?>

    <div class="card">
        <h2>Shop Information</h2>

        <form method="POST" action="shop_info.php?user_id=<?php echo $user_id; ?>">
            <label for="shop_name">Shop Name</label>
            <input type="text" id="shop_name" name="shop_name" placeholder="Enter your shop name" required>

            <label for="shop_location">Shop Location</label>
            <input type="text" id="shop_location" name="shop_location" placeholder="Enter your shop location" required>

            <button type="submit" class="btn">Submit Shop Information</button>
        </form>

        <div class="note">
            After submitting, you will be redirected to login. Admin approval is required for shop access.
        </div>
    </div>
</div>
</body>
</html>
