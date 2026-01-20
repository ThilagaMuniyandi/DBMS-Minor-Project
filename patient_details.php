<?php
session_start();
include('db_connect.php');

if (isset($_POST['submit'])) {
    $patient_code = $_POST['patient_code'];
    $name = $_POST['name'];
    $age = $_POST['age'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $health_issues = $_POST['health_issues'];
    $diagnosis = $_POST['diagnosis'];
    $treatment = $_POST['treatment']; // Not saved currently (you can extend it to another table)
    $medications = $_POST['medications']; // Same here
    $next_appointment = $_POST['next_appointment'];
    $doctor_id = $_POST['doctor_id'];
    $user_id = $_POST['user_id'];
    $password = $_POST['password'];

    // File upload
    $medical_report_path = '';
    if (!empty($_FILES['medical_report']['name'])) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_name = basename($_FILES["medical_report"]["name"]);
        $target_file = $target_dir . time() . "_" . $file_name;
        if (move_uploaded_file($_FILES["medical_report"]["tmp_name"], $target_file)) {
            $medical_report_path = $target_file;
        }
    }

    // Create user if not exists
    $check_user = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $check_user->bind_param("i", $user_id);
    $check_user->execute();
    $check_user->store_result();
    if ($check_user->num_rows == 0) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $email = $patient_code . "@phr.com";
        $insert_user = $conn->prepare("INSERT INTO users (id, email, password, role) VALUES (?, ?, ?, 'patient')");
        $insert_user->bind_param("iss", $user_id, $email, $hashed_password);
        $insert_user->execute();
        $insert_user->close();
    }
    $check_user->close();

    // Check if patient exists (by user_id)
    $check_patient = $conn->prepare("SELECT id FROM patients WHERE user_id = ?");
    $check_patient->bind_param("i", $user_id);
    $check_patient->execute();
    $check_patient->store_result();

    // Validate patient_code uniqueness only if inserting
    if ($check_patient->num_rows == 0) {
        $check_code = $conn->prepare("SELECT id FROM patients WHERE patient_code = ?");
        $check_code->bind_param("s", $patient_code);
        $check_code->execute();
        $check_code->store_result();
        if ($check_code->num_rows > 0) {
            echo "<script>alert('Patient Code already exists. Please use a different code.'); window.history.back();</script>";
            exit;
        }
        $check_code->close();
    }

    // Insert or update
    if ($check_patient->num_rows > 0) {
        // UPDATE
        $stmt = $conn->prepare("UPDATE patients SET patient_code=?, name=?, age=?, dob=?, gender=?, health_issues=?, diagnosis=?, medical_report=?, doctor_id=? WHERE user_id=?");
        $stmt->bind_param("ssissssssi", $patient_code, $name, $age, $dob, $gender, $health_issues, $diagnosis, $medical_report_path, $doctor_id, $user_id);
    } else {
        // INSERT
        $stmt = $conn->prepare("INSERT INTO patients (patient_code, name, age, dob, gender, health_issues, diagnosis, medical_report, doctor_id, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssissssssi", $patient_code, $name, $age, $dob, $gender, $health_issues, $diagnosis, $medical_report_path, $doctor_id, $user_id);
    }

    // Save data
    if ($stmt->execute()) {
        echo "<script>alert('Patient data saved successfully!'); window.location.href='patient_dashboard.php';</script>";
    } else {
        echo "<script>alert('Error saving patient: " . addslashes($stmt->error) . "'); window.history.back();</script>";
    }

    $stmt->close();
    $check_patient->close();
    $conn->close();
}
?>
