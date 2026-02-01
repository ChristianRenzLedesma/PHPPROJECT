<?php
session_start();
require_once 'gwa_functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get any success/error messages from session
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';

// Clear the messages from session
unset($_SESSION['error']);
unset($_SESSION['success']);

// Add new grade
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_grade'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = 'Invalid form submission. Please try again.';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    
    // Clear the CSRF token to prevent resubmission
    unset($_SESSION['csrf_token']);
    
    $subject_name = trim($_POST['subject_name']);
    $units = (float)$_POST['units'];
    $grade = (float)$_POST['grade'];
    $semester = $_POST['semester'];
    $school_year = $_POST['school_year'];
    
    // Input validation
    if (empty($subject_name) || $units <= 0 || $grade < 1 || $grade > 5) {
        $_SESSION['form_data'] = [
            'subject_name' => $subject_name,
            'units' => $units,
            'grade' => $grade,
            'semester' => $semester,
            'school_year' => $school_year
        ];
        $_SESSION['error'] = 'Please fill in all fields with valid values';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    
    // Add grade to database
    if (addGrade($_SESSION['user_id'], $subject_name, $units, $grade, $semester, $school_year)) {
        $_SESSION['success'] = 'A new grade for ' . $subject_name . ' has been added successfully!';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } else {
        $_SESSION['form_data'] = [
            'subject_name' => $subject_name,
            'units' => $units,
            'grade' => $grade,
            'semester' => $semester,
            'school_year' => $school_year
        ];
        $_SESSION['error'] = 'Error adding grade. Please try again.';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Delete grade
if (isset($_GET['delete'])) {
    if (deleteGrade($_GET['delete'], $_SESSION['user_id'])) {
        $_SESSION['success'] = 'The selected grade has been deleted successfully!';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } else {
        $_SESSION['error'] = 'Error deleting grade.';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get user's grades
$grades = getGrades($_SESSION['user_id']);
$gwa = calculateGWA($grades);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My GWA - GWA Calculator</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e6e9f0 100%);
            min-height: 100vh;
            color: #4a4a4a;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .gwa-summary {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .gwa-value {
            font-size: 3rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 1rem 0;
        }

        .add-grade-form {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-danger {
            background: #e74c3c;
        }

        .table {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .table thead th {
            background-color: #f8f9fa;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .alert {
            border-left: 4px solid transparent;
            border-radius: 8px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: opacity 0.3s ease;
        }

        .alert:before {
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left-color: #28a745;
        }

        .alert-success:before {
            content: '\f058';
            color: #28a745;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left-color: #dc3545;
        }

        .alert-danger:before {
            content: '\f06a';
            color: #dc3545;
        }

        .btn-close {
            margin-left: 1rem;
            opacity: 0.7;
            transition: opacity 0.2s ease;
        }

        .btn-close:hover {
            opacity: 1;
        }

        @media (max-width: 768px) {
            .gwa-value {
                font-size: 2rem;
            }
            
            .add-grade-form {
                padding: 1.5rem;
            }
            
            .table-responsive {
                border-radius: 12px;
                overflow: hidden;
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="gwa-summary">
            <h2>My GWA</h2>
            <p class="gwa-value"><?php echo number_format($gwa, 2); ?></p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <span><?php echo $error; ?></span>
                <button class="btn-close" type="button">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <span><?php echo $success; ?></span>
                <button class="btn-close" type="button">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>
        
        <div class="add-grade-form">
            <h2>Add Grade</h2>
            <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="form-group">
                    <label for="subject_name" class="form-label">Subject Name</label>
                    <input type="text" id="subject_name" name="subject_name" class="form-control" 
                           value="<?php echo isset($_SESSION['form_data']['subject_name']) ? htmlspecialchars($_SESSION['form_data']['subject_name']) : ''; ?>"
                           required>
                    <?php unset($_SESSION['form_data']['subject_name']); ?>
                </div>
                
                <div class="form-group">
                    <label for="units" class="form-label">Units</label>
                    <input type="number" id="units" name="units" class="form-control" step="0.01" min="0.5" max="10" 
                           value="<?php echo isset($_SESSION['form_data']['units']) ? htmlspecialchars($_SESSION['form_data']['units']) : ''; ?>"
                           required>
                    <?php unset($_SESSION['form_data']['units']); ?>
                </div>
                
                <div class="form-group">
                    <label for="grade">Grade (1.00 - 5.00)</label>
                    <input type="number" id="grade" name="grade" class="form-control" step="0.01" min="1" max="5" 
                           value="<?php echo isset($_SESSION['form_data']['grade']) ? htmlspecialchars($_SESSION['form_data']['grade']) : ''; ?>"
                           required>
                    <?php unset($_SESSION['form_data']['grade']); ?>
                </div>
                
                <div class="form-group">
                    <label for="semester">Semester</label>
                    <select id="semester" name="semester" class="form-control" required>
                        <option value="1st Semester" <?php echo (isset($_SESSION['form_data']['semester']) && $_SESSION['form_data']['semester'] === '1st Semester') ? 'selected' : ''; ?>>1st Semester</option>
                        <option value="2nd Semester" <?php echo (isset($_SESSION['form_data']['semester']) && $_SESSION['form_data']['semester'] === '2nd Semester') ? 'selected' : ''; ?>>2nd Semester</option>
                        <option value="Summer" <?php echo (isset($_SESSION['form_data']['semester']) && $_SESSION['form_data']['semester'] === 'Summer') ? 'selected' : ''; ?>>Summer</option>
                        <?php unset($_SESSION['form_data']['semester']); ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="school_year">School Year</label>
                    <input type="text" id="school_year" name="school_year" class="form-control" 
                           placeholder="e.g., 2023-2024" 
                           value="<?php echo isset($_SESSION['form_data']['school_year']) ? htmlspecialchars($_SESSION['form_data']['school_year']) : ''; ?>"
                           required>
                    <?php unset($_SESSION['form_data']['school_year']); unset($_SESSION['form_data']); ?>
                </div>
                
                <button type="submit" name="add_grade" class="btn btn-primary">Add Grade</button>
            </form>
        </div>
        
        <h2>My Grades</h2>
        <?php if (empty($grades)): ?>
            <p>No grades recorded yet. Add your first grade using the form above.</p>
        <?php else: ?>
            <table class="grades-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Units</th>
                        <th>Grade</th>
                        <th>Semester</th>
                        <th>School Year</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grades as $grade): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($grade['subject_name']); ?></td>
                            <td><?php echo $grade['units']; ?></td>
                            <td><?php echo number_format($grade['grade'], 2); ?></td>
                            <td><?php echo htmlspecialchars($grade['semester']); ?></td>
                            <td><?php echo htmlspecialchars($grade['school_year']); ?></td>
                            <td>
                                <a href="?delete=<?php echo $grade['id']; ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this grade?')">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide alerts after 3 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            
            alerts.forEach(alert => {
                // Set timeout to hide alert after 3 seconds
                setTimeout(() => {
                    // Add fade-out class
                    alert.style.transition = 'opacity 0.5s ease';
                    alert.style.opacity = '0';
                    
                    // Remove element after fade out
                    setTimeout(() => {
                        alert.remove();
                    }, 500);
                }, 3000);
                
                // Allow manual closing
                const closeBtn = document.createElement('button');
                closeBtn.innerHTML = '&times;';
                closeBtn.style.marginLeft = 'auto';
                closeBtn.style.background = 'none';
                closeBtn.style.border = 'none';
                closeBtn.style.fontSize = '1.2rem';
                closeBtn.style.cursor = 'pointer';
                closeBtn.style.padding = '0 0.5rem';
                closeBtn.addEventListener('click', () => {
                    alert.style.transition = 'opacity 0.3s ease';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                });
                
                alert.style.display = 'flex';
                alert.style.alignItems = 'center';
                alert.appendChild(closeBtn);
            });
        });
    </script>
</body>
</html>
