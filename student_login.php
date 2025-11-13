<?php
require_once 'includes/db.php';

// Login functionality
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $student_id = sanitize_input($_POST['student_id']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, student_id, first_name, last_name, password FROM students WHERE student_id = ?");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $student = $result->fetch_assoc();

        if (password_verify($password, $student['password'])) {
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['student_name'] = $student['first_name'] . ' ' . $student['last_name'];
            $_SESSION['student_student_id'] = $student['student_id'];

            header("Location: student_take_assessment.php");
            exit();
        } else {
            $error = "Invalid password";
        }
    } else {
        $error = "Student not found";
    }

    $stmt->close();
}

// Guest login functionality
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guest_login'])) {
    $_SESSION['guest_mode'] = true;
    $_SESSION['student_name'] = 'Guest Student';
    $_SESSION['student_id'] = 0; // Using 0 for guest

    header("Location: student_take_assessment.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - Assessment System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center">
        <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
            <h2 class="text-2xl font-bold text-center text-gray-800 mb-8">Student Login</h2>

            <?php if ($error): ?>
                <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-6">
                <div>
                    <label for="student_id" class="block text-gray-700">Student ID</label>
                    <input type="text" id="student_id" name="student_id" required
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="password" class="block text-gray-700">Password</label>
                    <input type="password" id="password" name="password" required
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <button type="submit" name="login" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
                    Login
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-gray-600">Or access as guest for demo</p>
                <form method="post" style="display: inline;">
                    <input type="hidden" name="guest_login" value="1">
                    <button type="submit" class="mt-2 bg-gray-500 text-white py-2 px-4 rounded-lg hover:bg-gray-600">
                        Continue as Guest
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>