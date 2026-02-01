<?php
include('db.php');
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Hubi in username-ka sax yahay
    $sql = "SELECT * FROM admins WHERE username = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("ERROR in SQL prepare: " . $conn->error);
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();

        if (password_verify($password, $row['password'])) {
            $_SESSION['admin_id'] = $row['admin_id'];
            $_SESSION['username'] = $row['username'];

            echo "<script>alert('Ku soo dhawoow, $username!'); window.location.href = 'dashboard.php';</script>";
            exit();
        } else {
            echo "<script>alert('Password-ka waa khaldan.'); window.location.href = 'login.php';</script>";
        }
    } else {
        echo "<script>alert('Username lama helin.'); window.location.href = 'login.php';</script>";
    }

    $stmt->close();
    $conn->close();
}
?>
