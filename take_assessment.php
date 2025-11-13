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

$assessment_id = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;

// Validate assessment exists and is active
$assessment = null;
if ($assessment_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM assessments WHERE id = ? AND is_active = 1");
    $stmt->bind_param("i", $assessment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $assessment = $result->fetch_assoc();
    $stmt->close();
    
    if (!$assessment) {
        header("Location: student_take_assessment.php");
        exit();
    }
} else {
    header("Location: student_take_assessment.php");
    exit();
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

// Handle form submission
$message = '';
$showResults = false;
$totalScore = 0;
$maxScore = 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $answers = $_POST['answers'] ?? [];
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        foreach ($questions as $question) {
            $question_id = $question['id'];
            $question_type = $question['question_type'];
            $points = $question['points'];
            $maxScore += $points;
            $is_correct = 0;
            $selected_option_id = null;
            $answer_text = null;
            $points_earned = 0;
            
            if ($question_type === 'multiple_choice') {
                $selected_option_id = isset($answers[$question_id]) ? (int)$answers[$question_id] : 0;
                
                // Check if the selected option is correct
                if ($selected_option_id) {
                    $opt_stmt = $conn->prepare("SELECT is_correct FROM options WHERE id = ? AND question_id = ?");
                    $opt_stmt->bind_param("ii", $selected_option_id, $question_id);
                    $opt_stmt->execute();
                    $opt_result = $opt_stmt->get_result();
                    $option = $opt_result->fetch_assoc();
                    
                    if ($option && $option['is_correct'] == 1) {
                        $is_correct = 1;
                        $points_earned = $points;
                        $totalScore += $points;
                    }
                    $opt_stmt->close();
                }
            } elseif ($question_type === 'true_false') {
                $selected_option_id = isset($answers[$question_id]) ? (int)$answers[$question_id] : 0;
                
                // For true/false, we need to check if the selected option matches the correct one
                if ($selected_option_id) {
                    $opt_stmt = $conn->prepare("SELECT is_correct FROM options WHERE id = ? AND question_id = ?");
                    $opt_stmt->bind_param("ii", $selected_option_id, $question_id);
                    $opt_stmt->execute();
                    $opt_result = $opt_stmt->get_result();
                    $option = $opt_result->fetch_assoc();
                    
                    if ($option && $option['is_correct'] == 1) {
                        $is_correct = 1;
                        $points_earned = $points;
                        $totalScore += $points;
                    }
                    $opt_stmt->close();
                }
            } elseif ($question_type === 'short_answer') {
                $answer_text = isset($answers[$question_id]) ? sanitize_input($answers[$question_id]) : '';
                // For now, short answer is manually graded later
                $points_earned = 0; // Will be updated after manual review
            }
            
            // Insert answer record
            $ans_stmt = $conn->prepare("INSERT INTO student_answers (student_id, assessment_id, question_id, selected_option_id, answer_text, is_correct, points_earned) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $ans_stmt->bind_param("iiiiiii", $_SESSION['student_id'], $assessment_id, $question_id, $selected_option_id, $answer_text, $is_correct, $points_earned);
            $ans_stmt->execute();
            $ans_stmt->close();
        }
        
        // Calculate percentage
        $percentage = ($maxScore > 0) ? round(($totalScore / $maxScore) * 100, 2) : 0;
        
        // Insert result record
        $res_stmt = $conn->prepare("INSERT INTO results (student_id, assessment_id, total_score, max_score, percentage) VALUES (?, ?, ?, ?, ?)");
        $res_stmt->bind_param("iiidi", $_SESSION['student_id'], $assessment_id, $totalScore, $maxScore, $percentage);
        $res_stmt->execute();
        $res_stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        $showResults = true;
        $message = "Assessment completed successfully!";
    } catch (Exception $e) {
        // Rollback transaction
        $conn->rollback();
        $message = "Error submitting assessment: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($assessment['title']); ?> - Assessment System</title>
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
    
    <div class="container mx-auto p-6">
        <?php if ($showResults): ?>
            <!-- Results Display -->
            <div class="bg-white p-6 rounded-lg shadow mb-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-4">Assessment Completed!</h2>
                
                <div class="bg-green-100 text-green-800 p-4 rounded mb-6">
                    <p class="font-semibold">Your score: <?php echo $totalScore; ?> / <?php echo $maxScore; ?> points</p>
                    <p class="font-semibold">Percentage: <?php echo $percentage; ?>%</p>
                </div>
                
                <a href="student_take_assessment.php" class="bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700">
                    Back to Assessments
                </a>
            </div>
        <?php else: ?>
            <!-- Assessment Form -->
            <form method="post" id="assessmentForm">
                <div class="bg-white p-6 rounded-lg shadow mb-8">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($assessment['title']); ?></h2>
                        <div id="timer" class="bg-red-100 text-red-800 py-2 px-4 rounded font-semibold">
                            Time: <?php echo $assessment['duration_minutes']; ?>:00
                        </div>
                    </div>
                    
                    <p class="text-gray-600 mb-6"><?php echo htmlspecialchars($assessment['description']); ?></p>
                    
                    <?php if (!empty($questions)): ?>
                        <div class="space-y-8">
                            <?php foreach ($questions as $index => $question): ?>
                            <div class="border-b border-gray-200 pb-6">
                                <div class="flex items-start">
                                    <span class="font-bold text-lg mr-3"><?php echo $index + 1; ?>.</span>
                                    <div class="flex-1">
                                        <h3 class="text-lg font-medium text-gray-800 mb-3">
                                            <?php echo htmlspecialchars($question['question_text']); ?>
                                            <span class="text-gray-500 text-sm font-normal"> (<?php echo $question['points']; ?> point<?php echo $question['points'] > 1 ? 's' : ''; ?>)</span>
                                        </h3>
                                        
                                        <?php if ($question['question_type'] === 'multiple_choice' || $question['question_type'] === 'true_false'): ?>
                                            <div class="space-y-2 ml-5">
                                                <?php foreach ($question['options'] as $optionIndex => $option): ?>
                                                <div class="flex items-center">
                                                    <input type="radio" 
                                                           id="q<?php echo $question['id']; ?>_opt<?php echo $option['id']; ?>" 
                                                           name="answers[<?php echo $question['id']; ?>]" 
                                                           value="<?php echo $option['id']; ?>" 
                                                           class="mr-2"
                                                           required>
                                                    <label for="q<?php echo $question['id']; ?>_opt<?php echo $option['id']; ?>" 
                                                           class="text-gray-700">
                                                        <?php echo htmlspecialchars($option['option_text']); ?>
                                                    </label>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php elseif ($question['question_type'] === 'short_answer'): ?>
                                            <div class="ml-5">
                                                <textarea 
                                                    name="answers[<?php echo $question['id']; ?>]" 
                                                    rows="4"
                                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                    placeholder="Type your answer here..."
                                                    required
                                                ></textarea>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="mt-8">
                            <button type="submit" class="bg-green-600 text-white py-3 px-6 rounded-lg hover:bg-green-700">
                                Submit Assessment
                            </button>
                            <a href="student_take_assessment.php" class="ml-4 bg-gray-500 text-white py-3 px-6 rounded-lg hover:bg-gray-600">
                                Cancel
                            </a>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-4">No questions found for this assessment.</p>
                        <a href="student_take_assessment.php" class="bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700">
                            Back to Assessments
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
    </div>
    
    <script>
        // Timer functionality
        let timeLeft = <?php echo $assessment['duration_minutes']; ?> * 60; // Convert to seconds
        const timerElement = document.getElementById('timer');
        
        function updateTimer() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            timerElement.textContent = `Time: ${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                alert('Time is up! Your assessment will be submitted automatically.');
                document.getElementById('assessmentForm').submit();
            } else {
                timeLeft--;
                setTimeout(updateTimer, 1000);
            }
        }
        
        // Start timer if assessment has time limit
        <?php if ($assessment['duration_minutes'] > 0): ?>
        setTimeout(updateTimer, 1000);
        <?php endif; ?>
    </script>
</body>
</html>