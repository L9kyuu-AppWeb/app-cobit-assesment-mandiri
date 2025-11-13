<?php
require_once '../includes/db.php';
requireLogin();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Assessment System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="bg-gray-100">
    <!-- Sidebar -->
    <div class="flex">
        <div class="w-64 bg-gray-800 text-white min-h-screen">
            <div class="p-4">
                <h1 class="text-xl font-bold">Assessment System</h1>
            </div>
            <nav class="mt-6">
                <a href="dashboard.php" class="block py-3 px-6 bg-blue-600">Dashboard</a>
                <a href="assessments.php" class="block py-3 px-6 hover:bg-gray-700">Manage Assessments</a>
                <a href="questions.php" class="block py-3 px-6 hover:bg-gray-700">Manage Questions</a>
                <a href="students.php" class="block py-3 px-6 hover:bg-gray-700">Manage Students</a>
                <a href="results.php" class="block py-3 px-6 hover:bg-gray-700">Results & Reports</a>
                <a href="logout.php" class="block py-3 px-6 hover:bg-gray-700 mt-4 text-red-400">Logout</a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 p-8">
            <div class="flex justify-between items-center mb-8">
                <h2 class="text-2xl font-bold text-gray-800">Admin Dashboard</h2>
                <div class="text-right">
                    <p class="text-gray-600">Welcome, <?php echo $_SESSION['admin_username']; ?></p>
                </div>
            </div>
            
            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold text-gray-700">Total Assessments</h3>
                    <p class="text-3xl font-bold mt-2">
                        <?php
                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM assessments");
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $row = $result->fetch_assoc();
                        echo $row['count'];
                        ?>
                    </p>
                </div>
                
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold text-gray-700">Total Students</h3>
                    <p class="text-3xl font-bold mt-2">
                        <?php
                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM students");
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $row = $result->fetch_assoc();
                        echo $row['count'];
                        ?>
                    </p>
                </div>
                
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold text-gray-700">Completed Assessments</h3>
                    <p class="text-3xl font-bold mt-2">
                        <?php
                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM results");
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $row = $result->fetch_assoc();
                        echo $row['count'];
                        ?>
                    </p>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-4">Recent Activity</h3>
                <p class="text-gray-600">Dashboard content coming soon...</p>
            </div>
        </div>
    </div>
</body>
</html>