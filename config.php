<?php
// Database configuration
$servername = "localhost";  // Database server
$username = "root";         // Database username
$password = "";             // Database password (empty for XAMPP default)
$dbname = "crud_db";        // Database name

// Create database connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


/**
 * Checks if an employee with the given code already exists in the database
 * @param mysqli $conn Database connection object
 * @param string $empCode Employee code to check
 * @param int|null $excludeId Optional ID to exclude from the check (for updates)
 * @return bool True if duplicate exists, false otherwise
 */
function isDuplicateEmployee($conn, $empCode, $excludeId = null) {
    $sql = "SELECT COUNT(*) as count FROM employees WHERE emp_code = ?";
    $params = [$empCode];
    $types = "s";
    
    if ($excludeId !== null) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
        $types .= "i";
    }
    
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Error preparing statement: " . $conn->error);
        return false;
    }
    
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['count'] > 0;
}


// Enable error reporting for development
// Note: In production, these should be turned off or logged to a file
// and never displayed to end users
error_reporting(E_ALL);
ini_set('display_errors', 1);

// PHP will automatically close the database connection when the script ends
// No need for explicit close as it can cause 'already closed' errors
?>
