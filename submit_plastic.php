<?php
// Include database connection
include('db.php');
session_start(); // Start session to check the login status

// Ensure the user is logged in as a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'customer') {
    header('Location: login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$weight = isset($_POST['weight']) ? (float)$_POST['weight'] : 0;
$plastic_type = $_POST['plastic_type'] ?? '';
$image_path = ''; // Default to an empty string if no image is uploaded

// Check if an image is uploaded
if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
    $image_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

    if (!in_array($image_extension, $allowed_extensions)) {
        $_SESSION['message'] = "Invalid image format. Only JPG, PNG, and GIF are allowed.";
        $_SESSION['message_type'] = "error";
        header('Location: dashboard.php');
        exit();
    }

    // Generate a unique name for the image and move it to the upload directory
    $image_name = uniqid('plastic_', true) . '.' . $image_extension;
    $image_tmp = $_FILES['image']['tmp_name'];
    $image_path = 'uploads/' . $image_name;

    // Ensure the upload directory exists
    if (!is_dir('uploads')) {
        mkdir('uploads', 0777, true);
    }

    // Move the image to the uploads directory
    if (!move_uploaded_file($image_tmp, $image_path)) {
        $_SESSION['message'] = "Failed to upload the image.";
        $_SESSION['message_type'] = "error";
        header('Location: dashboard.php');
        exit();
    }
}

// Calculate points based on weight
$points = (int)round($weight * 10);  // Assuming 10 points per kg of plastic

// Insert the plastic submission into the database
$stmt = $conn->prepare("INSERT INTO plastic_submission (user_id, weight, plastic_type, points, image_path) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("idsis", $user_id, $weight, $plastic_type, $points, $image_path);

if ($stmt->execute()) {
    // Update the user's total points
    $stmt2 = $conn->prepare("UPDATE users SET total_points = total_points + ? WHERE user_id = ?");
    $stmt2->bind_param("ii", $points, $user_id);

    if ($stmt2->execute()) {
        // ✅ Success message for dashboard
        $_SESSION['message'] = "Your plastic submission is successful and {$points} points have been added to your account.";
        $_SESSION['message_type'] = "success";

        header('Location: dashboard.php');
        exit();
    } else {
        $_SESSION['message'] = "Error updating points.";
        $_SESSION['message_type'] = "error";
        header('Location: dashboard.php');
        exit();
    }

    $stmt2->close();
} else {
    $_SESSION['message'] = "Error submitting plastic: " . $stmt->error;
    $_SESSION['message_type'] = "error";
    header('Location: dashboard.php');
    exit();
}

$stmt->close();
?>
