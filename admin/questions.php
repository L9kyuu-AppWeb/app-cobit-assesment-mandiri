<?php
require_once '../includes/db.php';
requireLogin();

// Get assessment ID from URL parameter
$assessment_id = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;

// Validate assessment exists
$assessment = null;
if ($assessment_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM assessments WHERE id = ?");
    $stmt->bind_param("i", $assessment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $assessment = $result->fetch_assoc();
    $stmt->close();
    
    if (!$assessment) {
        header("Location: assessments.php");
        exit();
    }
} else {
    header("Location: assessments.php");
    exit();
}

// Handle form submissions
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_question'])) {
        $question_text = sanitize_input($_POST['question_text']);
        $question_type = sanitize_input($_POST['question_type']);
        $points = (int)$_POST['points'];
        
        $stmt = $conn->prepare("INSERT INTO questions (assessment_id, question_text, question_type, points) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issi", $assessment_id, $question_text, $question_type, $points);
        
        if ($stmt->execute()) {
            $question_id = $conn->insert_id;
            
            // Handle options for multiple choice questions
            if ($question_type === 'multiple_choice') {
                $options = $_POST['options'];
                $correct_option = (int)$_POST['correct_option'];
                
                for ($i = 0; $i < count($options); $i++) {
                    if (!empty(trim($options[$i]))) {
                        $option_text = sanitize_input($options[$i]);
                        $is_correct = ($i + 1 == $correct_option) ? 1 : 0;
                        
                        $opt_stmt = $conn->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                        $opt_stmt->bind_param("isi", $question_id, $option_text, $is_correct);
                        $opt_stmt->execute();
                        $opt_stmt->close();
                    }
                }
            }
            
            $message = "Question added successfully!";
        } else {
            $message = "Error adding question: " . $conn->error;
        }
        $stmt->close();
    }
    
    if (isset($_GET['delete'])) {
        $question_id = (int)$_GET['delete'];
        
        // Delete options first (due to foreign key constraint)
        $stmt = $conn->prepare("DELETE FROM options WHERE question_id = ?");
        $stmt->bind_param("i", $question_id);
        $stmt->execute();
        $stmt->close();
        
        // Delete question
        $stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->bind_param("i", $question_id);
        
        if ($stmt->execute()) {
            $message = "Question deleted successfully!";
        } else {
            $message = "Error deleting question: " . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch questions for this assessment
$questions = [];
$stmt = $conn->prepare("SELECT * FROM questions WHERE assessment_id = ? ORDER BY id ASC");
$stmt->bind_param("i", $assessment_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $questions[] = $row;
}
$stmt->close();

// For each question, fetch its options
foreach ($questions as $key => $question) {
    $options = [];
    $stmt = $conn->prepare("SELECT * FROM options WHERE question_id = ? ORDER BY id ASC");
    $stmt->bind_param("i", $question['id']);
    $stmt->execute();
    $opt_result = $stmt->get_result();
    while ($opt_row = $opt_result->fetch_assoc()) {
        $options[] = $opt_row;
    }
    $stmt->close();
    $questions[$key]['options'] = $options;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Questions - <?php echo htmlspecialchars($assessment['title']); ?></title>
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
                <a href="questions.php<?php echo $assessment_id ? '?assessment_id=' . $assessment_id : ''; ?>" class="block py-3 px-6 bg-blue-600">Manage Questions</a>
                <a href="students.php" class="block py-3 px-6 hover:bg-gray-700">Manage Students</a>
                <a href="results.php" class="block py-3 px-6 hover:bg-gray-700">Results & Reports</a>
                <a href="logout.php" class="block py-3 px-6 hover:bg-gray-700 mt-4 text-red-400">Logout</a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 p-8">
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Manage Questions</h2>
                    <p class="text-gray-600"><?php echo htmlspecialchars($assessment['title']); ?></p>
                </div>
                <a href="assessments.php" class="bg-gray-500 text-white py-2 px-4 rounded-lg hover:bg-gray-600">Back to Assessments</a>
            </div>
            
            <?php if ($message): ?>
                <div class="bg-<?php echo strpos($message, 'Error') !== false ? 'red' : 'green'; ?>-100 
                     text-<?php echo strpos($message, 'Error') !== false ? 'red' : 'green'; ?>-700 p-3 rounded mb-4">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- Add Question Form -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <h3 class="text-lg font-semibold text-gray-700 mb-4">Add New Question</h3>
                
                <form method="post" class="space-y-4" id="questionForm">
                    <div>
                        <label for="question_type" class="block text-gray-700">Question Type</label>
                        <select id="question_type" name="question_type" required 
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                onchange="toggleOptions()">
                            <option value="multiple_choice">Multiple Choice</option>
                            <option value="true_false">True/False</option>
                            <option value="short_answer">Short Answer</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="question_text" class="block text-gray-700">Question</label>
                        <textarea id="question_text" name="question_text" rows="3" required
                                  class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                    
                    <div>
                        <label for="points" class="block text-gray-700">Points</label>
                        <input type="number" id="points" name="points" min="1" value="1" required 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <!-- Options for multiple choice questions -->
                    <div id="optionsSection">
                        <label class="block text-gray-700">Options</label>
                        
                        <div id="optionsContainer">
                            <div class="mb-2 flex">
                                <input type="text" name="options[]" placeholder="Option 1" 
                                       class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 mr-2">
                                <label class="flex items-center">
                                    <input type="radio" name="correct_option" value="1" required class="mr-1">
                                    Correct
                                </label>
                            </div>
                            
                            <div class="mb-2 flex">
                                <input type="text" name="options[]" placeholder="Option 2" 
                                       class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 mr-2">
                                <label class="flex items-center">
                                    <input type="radio" name="correct_option" value="2" class="mr-1">
                                    Correct
                                </label>
                            </div>
                            
                            <div class="mb-2 flex">
                                <input type="text" name="options[]" placeholder="Option 3" 
                                       class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 mr-2">
                                <label class="flex items-center">
                                    <input type="radio" name="correct_option" value="3" class="mr-1">
                                    Correct
                                </label>
                            </div>
                            
                            <div class="mb-2 flex">
                                <input type="text" name="options[]" placeholder="Option 4" 
                                       class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 mr-2">
                                <label class="flex items-center">
                                    <input type="radio" name="correct_option" value="4" class="mr-1">
                                    Correct
                                </label>
                            </div>
                        </div>
                        
                        <button type="button" onclick="addOption()" class="mt-2 text-blue-600 hover:text-blue-800">+ Add Option</button>
                    </div>
                    
                    <button type="submit" name="add_question" 
                            class="bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700">
                        Add Question
                    </button>
                </form>
            </div>
            
            <!-- Questions List -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-4">Questions List</h3>
                
                <div class="space-y-6">
                    <?php foreach ($questions as $question): ?>
                    <div class="border border-gray-200 rounded-lg p-4">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($question['question_text']); ?></h4>
                                <p class="text-sm text-gray-600 mt-1">
                                    Type: <?php echo ucfirst(str_replace('_', '/', $question['question_type'])); ?> | 
                                    Points: <?php echo $question['points']; ?>
                                </p>
                                
                                <?php if ($question['question_type'] === 'multiple_choice' && !empty($question['options'])): ?>
                                <div class="mt-3">
                                    <p class="text-sm font-medium text-gray-700">Options:</p>
                                    <div class="mt-1 space-y-1">
                                        <?php foreach ($question['options'] as $option): ?>
                                        <div class="flex items-center">
                                            <span class="mr-2"><?php echo $option['is_correct'] ? '✓' : '○'; ?></span>
                                            <span><?php echo htmlspecialchars($option['option_text']); ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php elseif ($question['question_type'] === 'true_false'): ?>
                                <div class="mt-3">
                                    <p class="text-sm">True/False question</p>
                                </div>
                                <?php elseif ($question['question_type'] === 'short_answer'): ?>
                                <div class="mt-3">
                                    <p class="text-sm">Short answer question</p>
                                </div>
                                <?php endif; ?>
                            </div>
                            <a href="?assessment_id=<?php echo $assessment_id; ?>&delete=<?php echo $question['id']; ?>" 
                               onclick="return confirm('Are you sure you want to delete this question?')"
                               class="text-red-600 hover:text-red-900 ml-4">Delete</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($questions)): ?>
                    <p class="text-gray-500 text-center py-4">No questions found for this assessment.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function toggleOptions() {
            const questionType = document.getElementById('question_type').value;
            const optionsSection = document.getElementById('optionsSection');
            
            if (questionType === 'multiple_choice') {
                optionsSection.style.display = 'block';
            } else {
                optionsSection.style.display = 'none';
            }
        }
        
        function addOption() {
            const container = document.getElementById('optionsContainer');
            const count = container.children.length + 1;
            
            const div = document.createElement('div');
            div.className = 'mb-2 flex';
            div.innerHTML = `
                <input type="text" name="options[]" placeholder="Option ${count}" 
                       class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 mr-2">
                <label class="flex items-center">
                    <input type="radio" name="correct_option" value="${count}" class="mr-1">
                    Correct
                </label>
            `;
            
            container.appendChild(div);
        }
        
        // Initialize
        document.getElementById('optionsSection').style.display = 'block';
    </script>
</body>
</html>