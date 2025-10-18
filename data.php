<?php
// Allow CORS and JSON response
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");
ini_set('display_errors', 1);
error_reporting(E_ALL);

// === Database Connection ===
$host = 'localhost';
$user = 'root';
$pass = '2728';
$db   = 'sadman';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

if (!$conn->query("
    CREATE TABLE IF NOT EXISTS data (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
")) {
    echo json_encode(['status' => 'error', 'message' => 'Table creation failed: ' . $conn->error]);
    exit;
}

// === Handle API Requests ===
if (isset($_GET['api'])) {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    // === DELETE ===
    if ($method === 'POST' && $action === 'delete') {
        $id = intval($_GET['id'] ?? 0); 
        
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid ID for deletion']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM data WHERE id = ?");
        if ($stmt === false) {
             echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
             exit;
        }
        $stmt->bind_param('i', $id);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Deleted successfully']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Deletion failed: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }

    // === UPDATE ===
    if ($method === 'POST' && $action === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($id <= 0 || empty($name) || empty($message)) {
            echo json_encode(['status' => 'error', 'message' => 'All fields and a valid ID are required for update']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE data SET name = ?, message = ? WHERE id = ?");
        if ($stmt === false) {
             echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
             exit;
        }
        $stmt->bind_param('ssi', $name, $message, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Updated successfully']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Update failed: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }

    // === INSERT ===
    if ($method === 'POST' && !$action) {
        $name = trim($_POST['name'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($name) || empty($message)) {
            echo json_encode(['status' => 'error', 'message' => 'Both fields are required']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO data (name, message) VALUES (?, ?)");
        if ($stmt === false) {
             echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
             exit;
        }
        $stmt->bind_param('ss', $name, $message);
        
        if ($stmt->execute()) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Inserted successfully',
                'id' => $stmt->insert_id
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Insertion failed: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }

    // === FETCH (GET) ===
    if ($method === 'GET') {
        $result = $conn->query("SELECT * FROM data ORDER BY id DESC");
        if ($result === false) {
             echo json_encode(['status' => 'error', 'message' => 'Fetch failed: ' . $conn->error]);
             exit;
        }
        $rows = [];
        while ($r = $result->fetch_assoc()) {
            $rows[] = $r;
        }
        echo json_encode(['status' => 'success', 'data' => $rows]);
        exit;
    }
}

// Invalid Request
echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
?>