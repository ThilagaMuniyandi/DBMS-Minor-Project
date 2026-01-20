<?php
session_start();
include('db_connect.php'); // your DB connection script

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? '');

    if (empty($email) || empty($password) || empty($role)) {
        echo "Please fill all fields.";
        exit;
    }

    $sql = "SELECT id, name, email, password, role FROM users WHERE email = ? AND role = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("SQL error: " . $conn->error);
    }
    $stmt->bind_param("ss", $email, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Password check (plaintext, since you're not using hash)
        if ($password === $user['password']) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Redirect based on role
            if ($user['role'] === 'doctor') {
                header("Location: doctor_dashboard.php");
                exit;
            } elseif ($user['role'] === 'patient') {
                $stmt2 = $conn->prepare("SELECT COUNT(*) as count FROM patients WHERE user_id = ?");
                $stmt2->bind_param("i", $user['id']);
                $stmt2->execute();
                $result2 = $stmt2->get_result()->fetch_assoc();
                $stmt2->close();

                if ($result2['count'] > 0) {
                    header("Location: patient_dashboard.php");
                } else {
                    header("Location: patient_details.html");
                }
                exit;
            }
        } else {
            echo "Incorrect password.";
        }
    } else {
        echo "User not found or role mismatch.";
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: doctor_dashboard.php");
    exit;
}
?>
