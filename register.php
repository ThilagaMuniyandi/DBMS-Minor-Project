<?php
// register.php
session_start();
include('db_connect.php');  // Make sure this file is in the same folder and working

// Check connection before anything
if (!$conn) {
    die("Database connection failed");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize input
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];

    // Basic server-side validation
    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        echo "Please fill in all required fields.";
        exit;
    }

    // Check if email already exists
    $check_sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $conn->prepare($check_sql);
    if ($stmt === false) {
        die("Prepare failed for check_sql: (" . $conn->errno . ") " . $conn->error);
    }
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        echo "This email is already registered.";
        exit;
    }
    $stmt->close();

    // Insert user into users table
    $insert_sql = "INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    if ($stmt === false) {
        die("Prepare failed for insert_sql: (" . $conn->errno . ") " . $conn->error);
    }
    $created_at = date('Y-m-d H:i:s');
    $stmt->bind_param("sssss", $name, $email, $password, $role, $created_at);

    if ($stmt->execute()) {
        header("Location: login.html");
        exit;
    } else {
        echo "Error occurred during insert: " . $stmt->error;
    }
    $stmt->close();
    $conn->close();

} else {
    header("Location: register.html");
    exit;
}
?>
