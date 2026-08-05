<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include('db.php');
session_start();

$message = '';
$message_type = ''; // 'success' | 'error'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? 'customer';

    // Basic validation
    if ($name === '' || $email === '' || $password === '' || !in_array($user_type, ['customer','shop_user'], true)) {
        $message = "Please fill in all fields correctly.";
        $message_type = "error";
    } else {

        // ✅ Check if email already exists
        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if ($exists) {
            $message = "Already have account with this email";
            $message_type = "error";
        } else {
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, user_type) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $password_hash, $user_type);

            if ($stmt->execute()) {
                $user_id = $stmt->insert_id;
                $stmt->close();

                if ($user_type === 'shop_user') {
                    // ✅ Message for shop_info page
                    $_SESSION['message'] = "Your shop registration have complited , now give some information about your shop";
                    $_SESSION['message_type'] = "success";
                    header("Location: shop_info.php?user_id=" . (int)$user_id);
                    exit();
                } else {
                    // ✅ Message for login page
                    $_SESSION['message'] = "Your registration is sucessfull, Now you can login with your credintial";
                    $_SESSION['message_type'] = "success";
                    header("Location: login.php");
                    exit();
                }
            } else {
                $message = "Error: " . $stmt->error;
                $message_type = "error";
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register</title>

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
      background:
        radial-gradient(1200px 600px at 20% -10%, rgba(34,197,94,.18), transparent 60%),
        radial-gradient(900px 500px at 90% 10%, rgba(59,130,246,.10), transparent 60%),
        linear-gradient(180deg, var(--bg), #ffffff);
      min-height: 100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      padding: 26px 14px;
    }

    .wrap{
      width: min(620px, 96%);
    }

    .card{
      background: linear-gradient(180deg, #ffffff 0%, #fbfffd 100%);
      border-radius: calc(var(--radius) + 2px);
      box-shadow: var(--shadow);
      border: 1px solid var(--line);
      padding: 18px;
    }

    h1{
      text-align:center;
      margin: 8px 0 16px;
      font-size: 28px;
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
      display:grid;
      gap: 12px;
      margin-top: 6px;
    }

    label{
      font-weight: 900;
      color:#0f172a;
      margin-bottom: 6px;
      display:block;
    }

    input, select{
      width:100%;
      padding: 11px 12px;
      border-radius: 12px;
      border: 1px solid rgba(34,197,94,.45);
      outline:none;
      background:#ffffff;
      transition: box-shadow .18s ease, border-color .18s ease;
      font-size: 15px;
    }
    input:focus, select:focus{
      border-color: rgba(34,197,94,.8);
      box-shadow: 0 0 0 4px rgba(34,197,94,.18);
    }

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
    }
    .btn:hover{
      transform: translateY(-2px);
      box-shadow: 0 14px 22px rgba(34,197,94,.28);
      filter: brightness(1.02);
    }

    .btn-secondary{
      background: #ffffff;
      color: #0f172a;
      border: 1px solid var(--line);
      box-shadow: 0 8px 16px rgba(0,0,0,.06);
      width: 100%;
      text-decoration:none;
      padding: 10px 16px;
      border-radius: 12px;
      font-weight: 900;
      text-align:center;
      display:inline-flex;
      justify-content:center;
      align-items:center;
      transition: transform .18s ease, box-shadow .18s ease;
    }
    .btn-secondary:hover{
      transform: translateY(-1px);
      box-shadow: 0 12px 22px rgba(0,0,0,.10);
      text-decoration:none;
    }

    .two-col{
      display:grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }
    @media (max-width: 640px){
      .two-col{ grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

  <div class="wrap">
    <div class="card">
      <h1>Register</h1>

      <?php if (!empty($message)) : ?>
        <div class="message <?php echo $message_type; ?>">
          <?php echo htmlspecialchars($message); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="register.php">
        <div>
          <label for="name">Name</label>
          <input id="name" type="text" name="name" placeholder="Name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
        </div>

        <div>
          <label for="email">Email</label>
          <input id="email" type="email" name="email" placeholder="Email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>

        <div>
          <label for="password">Password</label>
          <input id="password" type="password" name="password" placeholder="Password" required>
        </div>

        <div>
          <label for="user_type">Register as</label>
          <select id="user_type" name="user_type" required>
            <option value="customer" <?php echo (($_POST['user_type'] ?? '') === 'customer') ? 'selected' : ''; ?>>Customer</option>
            <option value="shop_user" <?php echo (($_POST['user_type'] ?? '') === 'shop_user') ? 'selected' : ''; ?>>Shop User</option>
          </select>
        </div>

        <div class="two-col">
          <button class="btn" type="submit">Register</button>
          <!-- ✅ Already Registered button -->
          <a class="btn-secondary" href="login.php">Already Registered?</a>
        </div>
      </form>
    </div>
  </div>

</body>
</html>
