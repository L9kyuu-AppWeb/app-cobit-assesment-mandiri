<?php
session_start();

// Include database configuration from the parent directory
require_once dirname(__DIR__) . '/config.php';

// Function to sanitize input data
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to check if admin is logged in
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_username']);
}

// Function to require login - redirects if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

// Function to check if student is logged in
function isStudentLoggedIn() {
    return isset($_SESSION['student_id']) && isset($_SESSION['student_student_id']);
}

// Function to require student login - redirects if not logged in
function requireStudentLogin() {
    if (!isStudentLoggedIn()) {
        header("Location: ../student_login.php");
        exit();
    }
}

// Function to get logged in admin details
function getLoggedInAdmin() {
    if (isLoggedIn()) {
        global $conn;
        $admin_id = $_SESSION['admin_id'];
        $stmt = $conn->prepare("SELECT id, username FROM admin WHERE id = ?");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    return null;
}

// Function to get logged in student details
function getLoggedInStudent() {
    if (isStudentLoggedIn()) {
        global $conn;
        $student_id = $_SESSION['student_id'];
        $stmt = $conn->prepare("SELECT id, student_id, first_name, last_name, email FROM students WHERE id = ?");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    return null;
}
?>