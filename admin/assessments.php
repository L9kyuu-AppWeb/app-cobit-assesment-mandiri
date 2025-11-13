<?php
require_once '../includes/db.php';
requireLogin();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_assessment'])) {
        $title = sanitize_input($_POST['title']);
        $description = sanitize_input($_POST['description']);
        $duration = (int)$_POST['duration'];
        
        $stmt = $conn->prepare("INSERT INTO assessments (title, description, duration_minutes) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $title, $description, $duration);
        
        if ($stmt->execute()) {
            $success = "Assessment added successfully!";
        } else {
            $error = "Error adding assessment: " . $conn->error;
        }
        $stmt->close();
    }
    
    if (isset($_POST['update_assessment'])) {
        $id = (int)$_POST['id'];
        $title = sanitize_input($_POST['title']);
        $description = sanitize_input($_POST['description']);
        $duration = (int)$_POST['duration'];
        $is_active = (int)$_POST['is_active'];
        
        $stmt = $conn->prepare("UPDATE assessments SET title=?, description=?, duration_minutes=?, is_active=? WHERE id=?");
        $stmt->bind_param("ssiii", $title, $description, $duration, $is_active, $id);
        
        if ($stmt->execute()) {
            $success = "Assessment updated successfully!";
        } else {
            $error = "Error updating assessment: " . $conn->error;
        }
        $stmt->close();
    }
    
    if (isset($_GET['delete'])) {
        $id = (int)$_GET['delete'];
        
        $stmt = $conn->prepare("DELETE FROM assessments WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $success = "Assessment deleted successfully!";
        } else {
            $error = "Error deleting assessment: " . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch assessments
$assessments = [];
$stmt = $conn->prepare("SELECT * FROM assessments ORDER BY created_at DESC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $assessments[] = $row;
}
$stmt->close();

// Fetch specific assessment if editing
$edit_assessment = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM assessments WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_assessment = $result->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Assessments - Assessment System</title>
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
                <a href="assessments.php" class="block py-3 px-6 bg-blue-600">Manage Assessments</a>
                <a href="questions.php" class="block py-3 px-6 hover:bg-gray-700">Manage Questions</a>
                <a href="students.php" class="block py-3 px-6 hover:bg-gray-700">Manage Students</a>
                <a href="results.php" class="block py-3 px-6 hover:bg-gray-700">Results & Reports</a>
                <a href="logout.php" class="block py-3 px-6 hover:bg-gray-700 mt-4 text-red-400">Logout</a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 p-8">
            <div class="flex justify-between items-center mb-8">
                <h2 class="text-2xl font-bold text-gray-800">
                    <?php echo isset($edit_assessment) ? 'Edit Assessment' : 'Manage Assessments'; ?>
                </h2>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($success)): ?>
                <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <!-- Add/Edit Assessment Form -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <h3 class="text-lg font-semibold text-gray-700 mb-4">
                    <?php echo isset($edit_assessment) ? 'Edit Assessment' : 'Add New Assessment'; ?>
                </h3>
                
                <form method="post" class="space-y-4">
                    <input type="hidden" name="id" value="<?php echo isset($edit_assessment) ? $edit_assessment['id'] : ''; ?>">
                    
                    <div>
                        <label for="title" class="block text-gray-700">Title</label>
                        <input type="text" id="title" name="title" required 
                               value="<?php echo isset($edit_assessment) ? htmlspecialchars($edit_assessment['title']) : ''; ?>"
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label for="description" class="block text-gray-700">Description</label>
                        <textarea id="description" name="description" rows="3"
                                  class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <?php echo isset($edit_assessment) ? htmlspecialchars($edit_assessment['description']) : ''; ?>
                        </textarea>
                    </div>
                    
                    <div>
                        <label for="duration" class="block text-gray-700">Duration (minutes)</label>
                        <input type="number" id="duration" name="duration" min="1" required 
                               value="<?php echo isset($edit_assessment) ? $edit_assessment['duration_minutes'] : '60'; ?>"
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <?php if (isset($edit_assessment)): ?>
                    <div>
                        <label class="block text-gray-700">Status</label>
                        <div class="flex items-center">
                            <input type="checkbox" id="is_active" name="is_active" value="1" 
                                   <?php echo (isset($edit_assessment) && $edit_assessment['is_active']) ? 'checked' : ''; ?>
                                   class="mr-2">
                            <label for="is_active">Active Assessment</label>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <button type="submit" name="<?php echo isset($edit_assessment) ? 'update_assessment' : 'add_assessment'; ?>" 
                            class="bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700">
                        <?php echo isset($edit_assessment) ? 'Update Assessment' : 'Add Assessment'; ?>
                    </button>
                    
                    <?php if (isset($edit_assessment)): ?>
                    <a href="assessments.php" class="ml-2 bg-gray-500 text-white py-2 px-4 rounded-lg hover:bg-gray-600">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Assessments List -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-4">Assessments List</h3>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white">
                        <thead>
                            <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6 text-left">Title</th>
                                <th class="py-3 px-6 text-left">Description</th>
                                <th class="py-3 px-6 text-left">Duration</th>
                                <th class="py-3 px-6 text-left">Status</th>
                                <th class="py-3 px-6 text-left">Created</th>
                                <th class="py-3 px-6 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 text-sm">
                            <?php foreach ($assessments as $assessment): ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="py-3 px-6"><?php echo htmlspecialchars($assessment['title']); ?></td>
                                <td class="py-3 px-6"><?php echo htmlspecialchars(substr($assessment['description'], 0, 50)) . (strlen($assessment['description']) > 50 ? '...' : ''); ?></td>
                                <td class="py-3 px-6"><?php echo $assessment['duration_minutes']; ?> min</td>
                                <td class="py-3 px-6">
                                    <span class="px-2 py-1 rounded-full text-xs 
                                        <?php echo $assessment['is_active'] ? 'bg-green-200 text-green-800' : 'bg-red-200 text-red-800'; ?>">
                                        <?php echo $assessment['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td class="py-3 px-6"><?php echo date('M j, Y', strtotime($assessment['created_at'])); ?></td>
                                <td class="py-3 px-6">
                                    <a href="questions.php?assessment_id=<?php echo $assessment['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900 mr-3">Questions</a>
                                    <a href="?edit=<?php echo $assessment['id']; ?>" 
                                       class="text-yellow-600 hover:text-yellow-900 mr-3">Edit</a>
                                    <a href="?delete=<?php echo $assessment['id']; ?>" 
                                       onclick="return confirm('Are you sure you want to delete this assessment?')"
                                       class="text-red-600 hover:text-red-900">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <?php if (empty($assessments)): ?>
                    <p class="text-gray-500 text-center py-4">No assessments found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>