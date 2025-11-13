<?php
require_once 'includes/db.php';

// If student is not logged in and not using guest mode, redirect to login
if (!isset($_SESSION['student_id']) && !isset($_SESSION['guest_mode'])) {
    header("Location: student_login.php");
    exit();
}

// Set guest mode if not already set
if (!isset($_SESSION['student_id']) && !isset($_SESSION['guest_mode'])) {
    $_SESSION['guest_mode'] = true;
    $_SESSION['student_name'] = 'Guest Student';
    $_SESSION['student_id'] = 0; // Using 0 for guest
}

// Get active assessments
$assessments = [];
$stmt = $conn->prepare("SELECT * FROM assessments WHERE is_active = 1 ORDER BY created_at DESC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $assessments[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Assessment - Assessment System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <header class="bg-gray-800 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Assessment System</h1>
            <div class="flex items-center space-x-4">
                <span>Welcome, <?php echo $_SESSION['student_name']; ?></span>
                <?php if (isset($_SESSION['student_id']) && $_SESSION['student_id'] != 0): ?>
                    <a href="student_logout.php" class="bg-red-600 text-white py-1 px-3 rounded hover:bg-red-700">Logout</a>
                <?php else: ?>
                    <a href="student_login.php" class="bg-gray-600 text-white py-1 px-3 rounded hover:bg-gray-700">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <div class="container mx-auto p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-8">Available Assessments</h2>
        
        <?php if (empty($assessments)): ?>
            <div class="bg-white p-6 rounded-lg shadow text-center">
                <p class="text-gray-600">No active assessments available at the moment.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($assessments as $assessment): ?>
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($assessment['title']); ?></h3>
                    <p class="text-gray-600 mt-2"><?php echo htmlspecialchars(substr($assessment['description'], 0, 100)) . (strlen($assessment['description']) > 100 ? '...' : ''); ?></p>
                    <div class="mt-4 text-sm text-gray-500">
                        <p>Duration: <?php echo $assessment['duration_minutes']; ?> minutes</p>
                        <p>Created: <?php echo date('M j, Y', strtotime($assessment['created_at'])); ?></p>
                    </div>
                    <div class="mt-6">
                        <a href="take_assessment.php?assessment_id=<?php echo $assessment['id']; ?>" 
                           class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 inline-block text-center">
                            Take Assessment
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>