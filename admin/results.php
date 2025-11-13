<?php
require_once '../includes/db.php';
requireLogin();

// Get selected assessment for filtering
$selected_assessment = isset($_GET['assessment']) ? (int)$_GET['assessment'] : 0;

// Get all assessments for the filter dropdown
$assessments = [];
$stmt = $conn->prepare("SELECT id, title FROM assessments ORDER BY title ASC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $assessments[] = $row;
}
$stmt->close();

// Get results based on filter
$results = [];
if ($selected_assessment > 0) {
    $stmt = $conn->prepare("
        SELECT r.*, s.student_id, s.first_name, s.last_name, a.title as assessment_title 
        FROM results r 
        JOIN students s ON r.student_id = s.id 
        JOIN assessments a ON r.assessment_id = a.id 
        WHERE r.assessment_id = ? 
        ORDER BY r.completed_at DESC
    ");
    $stmt->bind_param("i", $selected_assessment);
} else {
    $stmt = $conn->prepare("
        SELECT r.*, s.student_id, s.first_name, s.last_name, a.title as assessment_title 
        FROM results r 
        JOIN students s ON r.student_id = s.id 
        JOIN assessments a ON r.assessment_id = a.id 
        ORDER BY r.completed_at DESC
    ");
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $results[] = $row;
}
$stmt->close();

// Get assessment details if selected
$assessment_details = null;
if ($selected_assessment > 0) {
    $stmt = $conn->prepare("SELECT * FROM assessments WHERE id = ?");
    $stmt->bind_param("i", $selected_assessment);
    $stmt->execute();
    $result = $stmt->get_result();
    $assessment_details = $result->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results & Reports - Assessment System</title>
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
                <a href="dashboard.php" class="block py-3 px-6 hover:bg-gray-700">Dashboard</a>
                <a href="assessments.php" class="block py-3 px-6 hover:bg-gray-700">Manage Assessments</a>
                <a href="questions.php" class="block py-3 px-6 hover:bg-gray-700">Manage Questions</a>
                <a href="students.php" class="block py-3 px-6 hover:bg-gray-700">Manage Students</a>
                <a href="results.php" class="block py-3 px-6 bg-blue-600">Results & Reports</a>
                <a href="logout.php" class="block py-3 px-6 hover:bg-gray-700 mt-4 text-red-400">Logout</a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 p-8">
            <div class="flex justify-between items-center mb-8">
                <h2 class="text-2xl font-bold text-gray-800">Results & Reports</h2>
            </div>
            
            <!-- Filter Section -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                    <div class="mb-4 md:mb-0">
                        <h3 class="text-lg font-semibold text-gray-700">Filter Results</h3>
                    </div>
                    
                    <div>
                        <form method="get" class="flex space-x-4">
                            <select name="assessment" onchange="this.form.submit()" 
                                    class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Assessments</option>
                                <?php foreach ($assessments as $assessment): ?>
                                <option value="<?php echo $assessment['id']; ?>" 
                                        <?php echo ($selected_assessment == $assessment['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($assessment['title']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Assessment Stats (if specific assessment selected) -->
            <?php if ($assessment_details): ?>
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <h3 class="text-lg font-semibold text-gray-700 mb-4"><?php echo htmlspecialchars($assessment_details['title']); ?> - Statistics</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div class="bg-blue-100 p-4 rounded-lg text-center">
                        <p class="text-2xl font-bold text-blue-800">
                            <?php
                            $total_taken = count($results);
                            echo $total_taken;
                            ?>
                        </p>
                        <p class="text-blue-600">Total Attempts</p>
                    </div>
                    
                    <div class="bg-green-100 p-4 rounded-lg text-center">
                        <p class="text-2xl font-bold text-green-800">
                            <?php
                            $total_score = 0;
                            $max_score = 0;
                            foreach ($results as $result) {
                                $total_score += $result['total_score'];
                                $max_score += $result['max_score'];
                            }
                            $avg_score = ($total_taken > 0) ? round($total_score / $total_taken, 2) : 0;
                            echo $avg_score;
                            ?>
                        </p>
                        <p class="text-green-600">Average Score</p>
                    </div>
                    
                    <div class="bg-yellow-100 p-4 rounded-lg text-center">
                        <p class="text-2xl font-bold text-yellow-800">
                            <?php
                            $highest_score = 0;
                            foreach ($results as $result) {
                                if ($result['total_score'] > $highest_score) {
                                    $highest_score = $result['total_score'];
                                }
                            }
                            echo $highest_score;
                            ?>
                        </p>
                        <p class="text-yellow-600">Highest Score</p>
                    </div>
                    
                    <div class="bg-red-100 p-4 rounded-lg text-center">
                        <p class="text-2xl font-bold text-red-800">
                            <?php
                            $lowest_score = $assessment_details['duration_minutes'] > 0 ? $assessment_details['duration_minutes'] : 100; // Assume max possible if unknown
                            foreach ($results as $result) {
                                if ($result['total_score'] < $lowest_score) {
                                    $lowest_score = $result['total_score'];
                                }
                            }
                            if ($lowest_score == ($assessment_details['duration_minutes'] > 0 ? $assessment_details['duration_minutes'] : 100)) {
                                $lowest_score = 0;
                            }
                            echo $lowest_score;
                            ?>
                        </p>
                        <p class="text-red-600">Lowest Score</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Results Table -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-4">
                    <?php echo $selected_assessment ? 'Results for: ' . htmlspecialchars($assessment_details['title']) : 'All Assessment Results'; ?>
                </h3>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white">
                        <thead>
                            <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6 text-left">Student</th>
                                <th class="py-3 px-6 text-left">Assessment</th>
                                <th class="py-3 px-6 text-left">Score</th>
                                <th class="py-3 px-6 text-left">Percentage</th>
                                <th class="py-3 px-6 text-left">Date</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 text-sm">
                            <?php foreach ($results as $result): ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="py-3 px-6">
                                    <div>
                                        <span class="font-medium"><?php echo htmlspecialchars($result['first_name'] . ' ' . $result['last_name']); ?></span>
                                        <div class="text-gray-500 text-xs"><?php echo $result['student_id']; ?></div>
                                    </div>
                                </td>
                                <td class="py-3 px-6"><?php echo htmlspecialchars($result['assessment_title']); ?></td>
                                <td class="py-3 px-6"><?php echo $result['total_score']; ?> / <?php echo $result['max_score']; ?></td>
                                <td class="py-3 px-6">
                                    <span class="px-2 py-1 rounded-full text-xs 
                                        <?php 
                                        $percentage = $result['percentage'];
                                        if ($percentage >= 80) echo 'bg-green-200 text-green-800';
                                        elseif ($percentage >= 60) echo 'bg-yellow-200 text-yellow-800';
                                        else echo 'bg-red-200 text-red-800';
                                        ?>">
                                        <?php echo $percentage; ?>%
                                    </span>
                                </td>
                                <td class="py-3 px-6"><?php echo date('M j, Y g:i A', strtotime($result['completed_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <?php if (empty($results)): ?>
                    <p class="text-gray-500 text-center py-4">
                        <?php echo $selected_assessment ? 'No results found for this assessment.' : 'No results found.'; ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>