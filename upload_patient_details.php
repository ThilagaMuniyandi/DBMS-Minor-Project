<?php
// upload_patient_details.php

$servername = "localhost";
$username = "root";  // your MySQL username
$password = "";      // your MySQL password
$dbname = "your_database_name"; // your DB name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle file upload
$target_dir = "uploads/";
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

$patientName = $_POST['patient_name'];
$age = intval($_POST['age']);
$symptoms = $_POST['symptoms'];

$reportFile = $_FILES['medical_report'];
$target_file = $target_dir . basename($reportFile["name"]);

if (move_uploaded_file($reportFile["tmp_name"], $target_file)) {
    // File uploaded successfully, now save details in DB
    
    $stmt = $conn->prepare("INSERT INTO patients (name, age, symptoms, report_path) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siss", $patientName, $age, $symptoms, $target_file);
    
    if ($stmt->execute()) {
        echo "Patient details and report uploaded successfully!";
        // Redirect to dashboard or any page
        header("Location: patient_dashboard.php?patient_name=" . urlencode($patientName));
        exit();
    } else {
        echo "Error saving data: " . $stmt->error;
    }
    
    $stmt->close();
} else {
    echo "Sorry, there was an error uploading your file.";
}

$conn->close();
?>
