<?php

session_start();
$_SESSION['doctor_email'] = $doctor_email_from_db;  // The logged-in doctor’s email
header("Location: doctor_dashboard.php");
exit();

if (!isset($_SESSION['doctor_email'])) {
    die("Access denied. Please login first.");
}

$email = $_SESSION['doctor_email'];

$conn = new mysqli('localhost', 'root', '', 'phr_system');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$stmt = $conn->prepare("SELECT doctor_id, name, age, dob, qualification, specialization, email FROM doctor WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $doctor = $result->fetch_assoc();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8" />
      <meta name="viewport" content="width=device-width, initial-scale=1" />
      <title>Doctor Dashboard</title>
      <style>
        /* Base styles */
        body {
          background: linear-gradient(135deg, #667eea, #764ba2);
          font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
          color: #f0f0f0;
          margin: 0;
          padding: 40px 20px;
          display: flex;
          justify-content: center;
          min-height: 100vh;
          align-items: center;
        }
        .dashboard {
          background: rgba(0, 0, 0, 0.6);
          padding: 40px 50px;
          border-radius: 15px;
          box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
          max-width: 600px;
          width: 100%;
          text-align: center;
        }
        h1 {
          font-size: 2.8rem;
          margin-bottom: 15px;
          font-weight: 700;
          color: #ffd700;
          text-shadow: 0 2px 6px rgba(0, 0, 0, 0.5);
        }
        p {
          font-size: 1.25rem;
          margin: 12px 0;
          line-height: 1.6;
          color: #e0e0e0;
        }
        p strong {
          color: #ffcc00;
        }
        /* Responsive for small screens */
        @media (max-width: 480px) {
          body {
            padding: 20px 10px;
          }
          .dashboard {
            padding: 30px 20px;
          }
          h1 {
            font-size: 2rem;
          }
          p {
            font-size: 1.1rem;
          }
        }
      </style>
    </head>
    <body>
      <div class="dashboard">
        <h1>Welcome Dr. <?php echo htmlspecialchars($doctor['name']); ?></h1>
        <p><strong>Doctor ID:</strong> <?php echo htmlspecialchars($doctor['doctor_id']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($doctor['email']); ?></p>
        <p><strong>Age:</strong> <?php echo htmlspecialchars($doctor['age']); ?></p>
        <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($doctor['dob']); ?></p>
        <p><strong>Qualification:</strong> <?php echo htmlspecialchars($doctor['qualification']); ?></p>
        <p><strong>Specialization:</strong> <?php echo htmlspecialchars($doctor['specialization']); ?></p>
      </div>
    </body>
    </html>
    <?php
} else {
    echo "Doctor details not found.";
}

$stmt->close();
$conn->close();
?>
