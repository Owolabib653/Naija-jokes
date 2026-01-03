<?php
require_once 'config.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$joke_id = (int)($_GET['id'] ?? 0);

if (!$joke_id) {
    $_SESSION['error'] = "Invalid joke ID.";
    header('Location: index.php');
    exit;
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Verify ownership and delete in one query
        $sql = "DELETE FROM jokes WHERE joke_id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$joke_id, $_SESSION['user_id']]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['message'] = "Your joke has been deleted successfully.";
        } else {
            $_SESSION['error'] = "Joke not found or you don't have permission to delete it.";
        }
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting joke: " . $e->getMessage();
    }
    
    header('Location: index.php');
    exit;
}

// Fetch joke details for confirmation
try {
    $sql = "SELECT title, content FROM jokes WHERE joke_id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$joke_id, $_SESSION['user_id']]);
    $joke = $stmt->fetch();
    
    if (!$joke) {
        $_SESSION['error'] = "Joke not found or you don't have permission to delete it.";
        header('Location: index.php');
        exit;
    }
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error loading joke: " . $e->getMessage();
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Joke - Naija Jokes DB</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .warning {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .joke-preview {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #dc3545;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
            margin: 0 10px;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background-color: #545b62;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🗑️ Delete Joke</h1>
        
        <div class="warning">
            <strong>⚠️ Warning!</strong> This action cannot be undone. 
            Are you sure you want to permanently delete this joke?
        </div>
        
        <div class="joke-preview">
            <h3><?php echo htmlspecialchars($joke['title']); ?></h3>
            <p><?php echo nl2br(htmlspecialchars($joke['content'])); ?></p>
        </div>
        
        <form method="POST" action="">
            <button type="submit" class="btn btn-danger">
                Yes, Delete This Joke
            </button>
            <a href="index.php" class="btn btn-secondary">
                Cancel - Keep the Joke
            </a>
        </form>
    </div>
</body>
</html>
