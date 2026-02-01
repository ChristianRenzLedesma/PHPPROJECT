<?php
session_start();

if (!isset($_SESSION['subjects'])) {
    $_SESSION['subjects'] = [];
}

if (isset($_POST['submit'])) {
    $newSubject = [
        'name' => $_POST['subjectName'],
        'unit' => (float)$_POST['subjectUnit'],
        'grade' => (float)$_POST['grade']
    ];
    
    $_SESSION['subjects'][] = $newSubject;
}

$totalUnits = 0;
$totalGradePoints = 0;

foreach ($_SESSION['subjects'] as $subject) {
    $totalUnits += $subject['unit'];
    $totalGradePoints += $subject['unit'] * $subject['grade'];
}

$gpa = $totalUnits > 0 ? $totalGradePoints / $totalUnits : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GPA Calculator</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
        }
        .calculator {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            padding: 2.5rem;
            width: 100%;
            max-width: 600px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        h1 {
            text-align: center;
            color: #4a4a4a;
            margin-bottom: 2rem;
        }
        .gpa-result {
            text-align: center;
            margin-bottom: 2rem;
            font-size: 1.5rem;
            color: #4a4a4a;
        }
        .gpa-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin: 1rem 0;
        }
        .subjects-list {
            margin-top: 2rem;
        }
        .subject-item {
            display: flex;
            justify-content: space-between;
            padding: 1rem;
            border-bottom: 1px solid #e0e0e0;
        }
        .btn {
            display: inline-block;
            padding: 0.8rem 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            margin-top: 1.5rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        .btn-clear {
            background: #ef4444;
            margin-left: 1rem;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
    </style>
</head>
<body>
    <div class="calculator">
        <h1>GPA Calculator</h1>
        
        <?php if (!empty($_SESSION['subjects'])): ?>
            <div class="gpa-result">
                <div>Your GPA is:</div>
                <div class="gpa-value"><?php echo number_format($gpa, 2); ?></div>
                <div>Total Units: <?php echo $totalUnits; ?></div>
            </div>
            
            <div class="subjects-list">
                <h3>Your Subjects:</h3>
                <?php foreach ($_SESSION['subjects'] as $index => $subject): ?>
                    <div class="subject-item">
                        <span>
                            <?php 
                            echo htmlspecialchars($subject['name']) . 
                                 " (" . $subject['unit'] . " units) - " . 
                                 $subject['grade']; 
                            ?>
                        </span>
                        <a href="remove.php?index=<?php echo $index; ?>" 
                           style="color: #ef4444; text-decoration: none;">×</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="gpa-result">
                <p>Add your first subject to calculate GPA</p>
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 2rem;">
            <a href="index.php" class="btn">Add New Subject</a>
            <?php if (!empty($_SESSION['subjects'])): ?>
                <a href="clear.php" class="btn btn-clear">Clear All</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>