<?php
session_start();
include('db_connect.php');

// Check login and role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if patient record exists for this user
$sql = "SELECT * FROM patients WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$patient_result = $stmt->get_result();
$patient = $patient_result->fetch_assoc();
$stmt->close();

if (!$patient) {
    echo "<script>alert('No patient record found. Please complete your profile.'); window.location.href='patient_details.php';</script>";
    exit;
}

$patient_id = $patient['id'];

// Fetch doctor details
$doctor = null;
if (!empty($patient['doctor_id'])) {
    $sql = "SELECT * FROM doctors WHERE doctor_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $patient['doctor_id']);
    $stmt->execute();
    $doctor_result = $stmt->get_result();
    $doctor = $doctor_result->fetch_assoc();
    $stmt->close();
}

// Fetch upcoming appointment
$appointment = null;
$sql = "SELECT * FROM appointments WHERE patient_id = ? ORDER BY appointment_date ASC LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$appointment_result = $stmt->get_result();
$appointment = $appointment_result->fetch_assoc();
$stmt->close();

// Fetch recent visits
$sql = "SELECT a.appointment_date, d.name AS doctor_name 
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.doctor_id
        WHERE a.patient_id = ?
        ORDER BY a.appointment_date DESC LIMIT 3";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$visits_result = $stmt->get_result();
$stmt->close();

// Fetch treatments
$sql = "SELECT * FROM treatments WHERE patient_id = ? ORDER BY treatment_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$treatments_result = $stmt->get_result();
$stmt->close();

// Fetch current medications
$sql = "SELECT * FROM medications WHERE patient_id = ? AND CURDATE() BETWEEN start_date AND end_date ORDER BY start_date ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$medications_result = $stmt->get_result();
$stmt->close();

?>

<!-- HTML part is assumed to be correctly structured and uses variables: $patient, $doctor, $appointment, $visits_result, $treatments_result, $medications_result -->
<!-- You can now include your patient_dashboard HTML here using the fetched data -->
