<?php
try {
    $db = new PDO('sqlite:gwa_calculator.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if grades table exists
    $result = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='grades'");
    
    if ($result->fetchColumn() === false) {
        // Table doesn't exist, create it
        $db->exec("
            CREATE TABLE grades (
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
        echo "Grades table created successfully!";
    } else {
        echo "Grades table already exists.";
    }
    
    // Check table structure
    $stmt = $db->query("PRAGMA table_info(grades)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\n\nTable structure:\n";
    echo str_pad("Name", 15) . str_pad("Type", 10) . str_pad("Not Null", 8) . "Default\n";
    echo str_repeat("-", 50) . "\n";
    
    foreach ($columns as $col) {
        echo str_pad($col['name'], 15) . 
             str_pad($col['type'], 10) . 
             str_pad($col['notnull'] ? 'YES' : 'NO', 8) . 
             $col['dflt_value'] . "\n";
    }
    
} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
