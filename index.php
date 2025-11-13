<?php
session_start();
// If admin is logged in, redirect to admin dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <header class="bg-gray-800 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Assessment System</h1>
            <div>
                <a href="login.php" class="bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700">
                    Admin Login
                </a>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <div class="container mx-auto p-6">
        <div class="text-center">
            <h2 class="text-3xl font-bold text-gray-800 mb-4">Assessment Management System</h2>
            <p class="text-gray-600 max-w-2xl mx-auto mb-8">
                A comprehensive system for creating, managing, and taking assessments. 
                Designed for educators and students to streamline the testing process.
            </p>
            
            <div class="flex justify-center space-x-4">
                <a href="student_login.php" 
                   class="bg-green-600 text-white py-3 px-6 rounded-lg hover:bg-green-700 text-lg">
                    Student Access
                </a>
                <a href="login.php" 
                   class="bg-blue-600 text-white py-3 px-6 rounded-lg hover:bg-blue-700 text-lg">
                    Admin Login
                </a>
            </div>
        </div>
        
        <!-- Features -->
        <div class="mt-16 grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="bg-white p-6 rounded-lg shadow text-center">
                <h3 class="text-xl font-semibold text-gray-800 mb-3">For Administrators</h3>
                <p class="text-gray-600">
                    Create and manage assessments, questions, and students. 
                    Monitor results and generate reports.
                </p>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow text-center">
                <h3 class="text-xl font-semibold text-gray-800 mb-3">For Students</h3>
                <p class="text-gray-600">
                    Take assessments online with a user-friendly interface. 
                    Receive immediate feedback on multiple choice questions.
                </p>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow text-center">
                <h3 class="text-xl font-semibold text-gray-800 mb-3">Secure & Reliable</h3>
                <p class="text-gray-600">
                    All data is securely stored with proper authentication. 
                    Timer functionality ensures fair assessment taking.
                </p>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="bg-gray-800 text-white p-6 mt-12">
        <div class="container mx-auto text-center">
            <p>&copy; 2025 Assessment Management System. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>