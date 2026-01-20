<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "phr_system";  // Change to your DB name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if form submitted via POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize inputs
    $name = $conn->real_escape_string($_POST['name']);
    $age = (int)$_POST['age'];
    $dob = $conn->real_escape_string($_POST['dob']);
    $address = $conn->real_escape_string($_POST['address']);
    $health_issues = $conn->real_escape_string($_POST['health_issues']);

    // Initialize filename for medical report
    $filename = NULL;

    // Handle file upload if exists
    if (isset($_FILES['medical_report']) && $_FILES['medical_report']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        $file_ext = pathinfo($_FILES["medical_report"]["name"], PATHINFO_EXTENSION);
        $unique_name = uniqid('medreport_') . '.' . $file_ext;
        $filename = $target_dir . $unique_name;

        if (!move_uploaded_file($_FILES["medical_report"]["tmp_name"], $filename)) {
            die("Error uploading medical report.");
        }
    }

    // Prepare statement
    $sql = "INSERT INTO patients (name, age, dob, address, health_issues, medical_report) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("sissss", $name, $age, $dob, $address, $health_issues, $filename);

    if ($stmt->execute()) {
        // Redirect to patient dashboard on success
        header("Location: patient_dashboard.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
}

$conn->close();
?>
