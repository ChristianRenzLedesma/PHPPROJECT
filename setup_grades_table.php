<?php
try {
    $db = new PDO('sqlite:gwa_calculator.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create grades table
    $db->exec("
        CREATE TABLE IF NOT EXISTS grades (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            subject_name TEXT NOT NULL,
            units REAL NOT NULL,
            grade REAL NOT NULL,
            semester TEXT NOT NULL,
            school_year TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    
    
    ");
    
    echo "Grades table created successfully! You can now <a href='login.php'>login</a> and start using the GWA Calculator.";
} catch(PDOException $e) {
    die("Error creating grades table: " . $e->getMessage());
}
?>
