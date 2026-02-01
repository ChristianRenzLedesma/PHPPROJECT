<?php
function calculateGWA($grades) {
    $total_units = 0;
    $total_grade_points = 0;
    
    foreach ($grades as $grade) {
        $total_units += $grade['units'];
        $total_grade_points += $grade['grade'] * $grade['units'];
    }
    
    return $total_units > 0 ? $total_grade_points / $total_units : 0;
}

function getGrades($user_id, $semester = null, $school_year = null) {
    try {
        $db = new PDO('sqlite:gwa_calculator.db');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $query = "SELECT * FROM grades WHERE user_id = :user_id";
        $params = [':user_id' => $user_id];
        
        if ($semester) {
            $query .= " AND semester = :semester";
            $params[':semester'] = $semester;
        }
        
        if ($school_year) {
            $query .= " AND school_year = :school_year";
            $params[':school_year'] = $school_year;
        }
        
        $stmt = $db->prepare($query . " ORDER BY school_year DESC, semester, subject_name");
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error getting grades: " . $e->getMessage());
        return [];
    }
}

function addGrade($user_id, $subject_name, $units, $grade, $semester, $school_year) {
    try {
        $db = new PDO('sqlite:gwa_calculator.db');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $db->prepare("
            INSERT INTO grades (user_id, subject_name, units, grade, semester, school_year)
            VALUES (:user_id, :subject_name, :units, :grade, :semester, :school_year)
        ");
        
        return $stmt->execute([
            ':user_id' => $user_id,
            ':subject_name' => $subject_name,
            ':units' => $units,
            ':grade' => $grade,
            ':semester' => $semester,
            ':school_year' => $school_year
        ]);
    } catch(PDOException $e) {
        error_log("Error adding grade: " . $e->getMessage());
        return false;
    }
}

function deleteGrade($grade_id, $user_id) {
    try {
        $db = new PDO('sqlite:gwa_calculator.db');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $db->prepare("DELETE FROM grades WHERE id = :id AND user_id = :user_id");
        return $stmt->execute([':id' => $grade_id, ':user_id' => $user_id]);
    } catch(PDOException $e) {
        error_log("Error deleting grade: " . $e->getMessage());
        return false;
    }
}
?>
