<?php
require_once '../includes/db.php';
requireLogin();

// Handle form submissions
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_student'])) {
        $student_id = sanitize_input($_POST['student_id']);
        $first_name = sanitize_input($_POST['first_name']);
        $last_name = sanitize_input($_POST['last_name']);
        $email = sanitize_input($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        // Check if student ID or email already exists
        $stmt = $conn->prepare("SELECT id FROM students WHERE student_id = ? OR email = ?");
        $stmt->bind_param("ss", $student_id, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $message = "Student ID or email already exists!";
        } else {
            $stmt = $conn->prepare("INSERT INTO students (student_id, first_name, last_name, email, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $student_id, $first_name, $last_name, $email, $password);
            
            if ($stmt->execute()) {
                $message = "Student added successfully!";
            } else {
                $message = "Error adding student: " . $conn->error;
            }
        }
        $stmt->close();
    }
    
    if (isset($_POST['update_student'])) {
        $id = (int)$_POST['id'];
        $student_id = sanitize_input($_POST['student_id']);
        $first_name = sanitize_input($_POST['first_name']);
        $last_name = sanitize_input($_POST['last_name']);
        $email = sanitize_input($_POST['email']);
        $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;
        
        // Check if student ID or email already exists (excluding current student)
        $stmt = $conn->prepare("SELECT id FROM students WHERE (student_id = ? OR email = ?) AND id != ?");
        $stmt->bind_param("ssi", $student_id, $email, $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $message = "Student ID or email already exists!";
        } else {
            if ($password) {
                $stmt = $conn->prepare("UPDATE students SET student_id=?, first_name=?, last_name=?, email=?, password=? WHERE id=?");
                $stmt->bind_param("sssssi", $student_id, $first_name, $last_name, $email, $password, $id);
            } else {
                $stmt = $conn->prepare("UPDATE students SET student_id=?, first_name=?, last_name=?, email=? WHERE id=?");
                $stmt->bind_param("ssssi", $student_id, $first_name, $last_name, $email, $id);
            }
            
            if ($stmt->execute()) {
                $message = "Student updated successfully!";
            } else {
                $message = "Error updating student: " . $conn->error;
            }
        }
        $stmt->close();
    }
    
    if (isset($_GET['delete'])) {
        $id = (int)$_GET['delete'];
        
        // Delete related answers and results first (due to foreign key constraints)
        $stmt = $conn->prepare("DELETE FROM student_answers WHERE student_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        $stmt = $conn->prepare("DELETE FROM results WHERE student_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        // Now delete the student
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $message = "Student deleted successfully!";
        } else {
            $message = "Error deleting student: " . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch students
$students = [];
$stmt = $conn->prepare("SELECT * FROM students ORDER BY first_name ASC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}
$stmt->close();

// Fetch specific student if editing
$edit_student = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_student = $result->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Assessment System</title>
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
                <a href="students.php" class="block py-3 px-6 bg-blue-600">Manage Students</a>
                <a href="results.php" class="block py-3 px-6 hover:bg-gray-700">Results & Reports</a>
                <a href="logout.php" class="block py-3 px-6 hover:bg-gray-700 mt-4 text-red-400">Logout</a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 p-8">
            <div class="flex justify-between items-center mb-8">
                <h2 class="text-2xl font-bold text-gray-800">
                    <?php echo isset($edit_student) ? 'Edit Student' : 'Manage Students'; ?>
                </h2>
            </div>
            
            <?php if ($message): ?>
                <div class="bg-<?php echo strpos($message, 'Error') !== false ? 'red' : 'green'; ?>-100 
                     text-<?php echo strpos($message, 'Error') !== false ? 'red' : 'green'; ?>-700 p-3 rounded mb-4">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- Add/Edit Student Form -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <h3 class="text-lg font-semibold text-gray-700 mb-4">
                    <?php echo isset($edit_student) ? 'Edit Student' : 'Add New Student'; ?>
                </h3>
                
                <form method="post" class="space-y-4">
                    <input type="hidden" name="id" value="<?php echo isset($edit_student) ? $edit_student['id'] : ''; ?>">
                    
                    <div>
                        <label for="student_id" class="block text-gray-700">Student ID</label>
                        <input type="text" id="student_id" name="student_id" required 
                               value="<?php echo isset($edit_student) ? htmlspecialchars($edit_student['student_id']) : ''; ?>"
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="first_name" class="block text-gray-700">First Name</label>
                            <input type="text" id="first_name" name="first_name" required 
                                   value="<?php echo isset($edit_student) ? htmlspecialchars($edit_student['first_name']) : ''; ?>"
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="last_name" class="block text-gray-700">Last Name</label>
                            <input type="text" id="last_name" name="last_name" required 
                                   value="<?php echo isset($edit_student) ? htmlspecialchars($edit_student['last_name']) : ''; ?>"
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    
                    <div>
                        <label for="email" class="block text-gray-700">Email</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo isset($edit_student) ? htmlspecialchars($edit_student['email']) : ''; ?>"
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label for="password" class="block text-gray-700">
                            Password <?php echo isset($edit_student) ? '(Leave blank to keep current password)' : ''; ?>
                        </label>
                        <input type="<?php echo isset($edit_student) ? 'password' : 'text'; ?>" 
                               id="password" name="password" 
                               <?php echo !isset($edit_student) ? 'required' : ''; ?>
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" name="<?php echo isset($edit_student) ? 'update_student' : 'add_student'; ?>" 
                            class="bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700">
                        <?php echo isset($edit_student) ? 'Update Student' : 'Add Student'; ?>
                    </button>
                    
                    <?php if (isset($edit_student)): ?>
                    <a href="students.php" class="ml-2 bg-gray-500 text-white py-2 px-4 rounded-lg hover:bg-gray-600">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Students List -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-4">Students List</h3>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white">
                        <thead>
                            <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6 text-left">ID</th>
                                <th class="py-3 px-6 text-left">Name</th>
                                <th class="py-3 px-6 text-left">Email</th>
                                <th class="py-3 px-6 text-left">Created</th>
                                <th class="py-3 px-6 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 text-sm">
                            <?php foreach ($students as $student): ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="py-3 px-6"><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td class="py-3 px-6"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                <td class="py-3 px-6"><?php echo htmlspecialchars($student['email']); ?></td>
                                <td class="py-3 px-6"><?php echo date('M j, Y', strtotime($student['created_at'])); ?></td>
                                <td class="py-3 px-6">
                                    <a href="?edit=<?php echo $student['id']; ?>" 
                                       class="text-yellow-600 hover:text-yellow-900 mr-3">Edit</a>
                                    <a href="?delete=<?php echo $student['id']; ?>" 
                                       onclick="return confirm('Are you sure you want to delete this student?')"
                                       class="text-red-600 hover:text-red-900">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <?php if (empty($students)): ?>
                    <p class="text-gray-500 text-center py-4">No students found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>