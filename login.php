<?php
session_start();  // Start session to store user data
include('db.php');

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT users.*, shops.shop_approved
                            FROM users
                            LEFT JOIN shops ON users.user_id = shops.shop_user_id
                            WHERE email = ?
                            AND (user_type = 'admin' OR user_type = 'customer' OR user_type = 'shop_user')");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Verify if the user is found and the password is correct
    if ($user && password_verify($password, $user['password_hash'])) {

        // Check if shop_user and not approved
        if ($user['user_type'] === 'shop_user' && (int)$user['shop_approved'] === 0) {
            $error = "Oops... Your registration is successful but you're still waiting for approval. Please contact the administrator at admin@gmail.com";
        } else {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_type'] = $user['user_type'];

            if ($user['user_type'] === 'admin') {
                header("Location: admin_dashboard.php");
            } elseif ($user['user_type'] === 'customer') {
                header("Location: dashboard.php");
            } elseif ($user['user_type'] === 'shop_user') {
                header("Location: shop_dashboard.php");
            }
            exit();
        }
    } else {
        $error = "No user found with this email or password is incorrect.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Login</title>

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

    --shadow: 0 10px 25px rgba(0,0,0,.10);
    --shadow2: 0 16px 35px rgba(0,0,0,.14);
    --radius: 14px;
}

*{ box-sizing:border-box; }

body{
    margin:0;
    font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, "Noto Sans", "Helvetica Neue", sans-serif;

    /* ✅ keep your background image */
    background: url('uploads/admin_uploads/login_bg.jpeg') no-repeat center center fixed;
    background-size: cover;

    min-height: 100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding: 18px;
    color: var(--text);
}

/* subtle overlay so card is readable */
.bg-overlay{
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, .30);
    pointer-events: none;
}

.container{
    width: min(460px, 94%);
    position: relative;
    z-index: 2;
}

.card{
    background: linear-gradient(180deg, rgba(255,255,255,.65) 0%, rgba(251,255,253,.65) 100%);

    border-radius: calc(var(--radius) + 6px);
    border: 1px solid rgba(229,231,235,.85);
    box-shadow: var(--shadow2);
    padding: 22px;
    backdrop-filter: blur(6px);
}

h1{
    text-align:center;
    margin: 6px 0 18px;
    font-size: 28px;
    font-weight: 900;
    letter-spacing: .2px;
    color: var(--green2);
    text-shadow: 0 2px 0 rgba(255,255,255,.85);
}

/* Message banner (same style family as dashboard) */
.message{
    font-size: 14px;
    font-weight: 800;
    text-align: center;
    margin: 10px 0 16px;
    padding: 12px 14px;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: rgba(255,255,255,.95);
    box-shadow: 0 6px 14px rgba(0,0,0,.06);
}
.message.success{
    border-color: rgba(34,197,94,.35);
    background: rgba(34,197,94,.10);
    color: #14532d;
}
.message.error{
    border-color: rgba(239,68,68,.35);
    background: rgba(239,68,68,.10);
    color: #7f1d1d;
}

label{
    font-weight: 900;
    color:#0f172a;
    display:block;
    margin: 10px 0 6px;
}

input{
    width: 100%;
    padding: 11px 12px;
    font-size: 15px;
    border-radius: 12px;
    border: 1px solid rgba(34,197,94,.45);
    background: rgba(255,255,255,.95);
    outline: none;
    transition: box-shadow .18s ease, border-color .18s ease;
}
input:focus{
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
    user-select:none;
    white-space: nowrap;
    width: 100%;
}

.btn-login{
    margin-top: 14px;
    background: linear-gradient(180deg, var(--green) 0%, var(--green2) 100%);
    color: #fff;
    box-shadow: 0 10px 18px rgba(34,197,94,.22);
    transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
}
.btn-login:hover{
    transform: translateY(-2px);
    box-shadow: 0 14px 22px rgba(34,197,94,.28);
    filter: brightness(1.02);
}

.btn-register{
    margin-top: 12px;
    background: #ffffff;
    color: #0f172a;
    border: 1px solid var(--line);
    box-shadow: 0 8px 16px rgba(0,0,0,.06);
    text-decoration:none;
}
.btn-register:hover{
    transform: translateY(-1px);
    box-shadow: 0 12px 22px rgba(0,0,0,.10);
}

/* small footer text */
.note{
    margin-top: 12px;
    text-align:center;
    color: rgba(255,255,255,.85);
    font-weight: 800;
    font-size: 12px;
}

@media (max-width: 420px){
    h1{ font-size: 24px; }
    .card{ padding: 18px; }
}
</style>
</head>

<body>
<div class="bg-overlay"></div>

<div class="container">
    <div class="card">
        <h1>Login</h1>

        <!-- ✅ Show session message (from register/shop_info redirects) -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message <?php echo $_SESSION['message_type'] ?? 'success'; ?>">
                <?php echo htmlspecialchars($_SESSION['message']); ?>
            </div>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>

        <!-- ✅ Normal login error -->
        <?php if (isset($error)) : ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" placeholder="Email" required>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="Password" required>

            <button type="submit" class="btn btn-login">Login</button>
        </form>

        <a href="register.php" class="btn btn-register">Have not registered yet?</a>
    </div>

    <div class="note">Plastic Rewards System</div>
</div>
</body>
</html>
