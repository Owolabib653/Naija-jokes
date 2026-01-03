<?php
require_once 'config.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';
$joke_id = (int)($_GET['id'] ?? 0);

if (!$joke_id) {
    header('Location: index.php');
    exit;
}

// Fetch the joke and verify ownership
try {
    $sql = "SELECT * FROM jokes WHERE joke_id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$joke_id, $_SESSION['user_id']]);
    $joke = $stmt->fetch();
    
    if (!$joke) {
        $_SESSION['error'] = "Joke not found or you don't have permission to edit it.";
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    $error = "Error loading joke: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = $_POST['category'];
    
    // Validate input
    if (empty($title)) {
        $error = "Please enter a title for your joke.";
    } elseif (empty($content)) {
        $error = "Please enter the joke content.";
    } elseif (strlen($title) > 200) {
        $error = "Title is too long. Maximum 200 characters allowed.";
    } else {
        try {
            // Update joke in database
            $sql = "UPDATE jokes SET title = ?, content = ?, category = ?, updated_at = NOW() 
                    WHERE joke_id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $content, $category, $joke_id, $_SESSION['user_id']]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['message'] = "Your joke has been updated successfully!";
                header('Location: index.php');
                exit;
            } else {
                $error = "No changes were made or you don't have permission to edit this joke.";
            }
            
        } catch (PDOException $e) {
            $error = "Error updating joke: " . $e->getMessage();
        }
    }
} else {
    // Pre-populate form with existing data
    $title = $joke['title'];
    $content = $joke['content'];
    $category = $joke['category'];
}

// Fetch categories for dropdown
try {
    $sql = "SELECT category_name FROM categories ORDER BY category_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error loading categories: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Joke - Naija Jokes DB</title>
    <style>
        /* Same styles as add_joke.php for consistency */
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        input[type="text"], select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        textarea {
            height: 150px;
            resize: vertical;
        }
        .btn {
            background-color: #28a745;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background-color: #218838;
        }
        .btn-secondary {
            background-color: #6c757d;
        }
        .btn-secondary:hover {
            background-color: #545b62;
        }
        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Edit Joke</h1>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="title">Joke Title:</label>
                <input type="text" id="title" name="title" 
                       value="<?php echo htmlspecialchars($title ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="category">Category:</label>
                <select id="category" name="category" required>
                    <option value="">Select a category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat['category_name']); ?>" 
                                <?php echo (isset($category) && $category === $cat['category_name']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="content">Joke Content:</label>
                <textarea id="content" name="content" required 
                          placeholder="Enter your hilarious joke here..."><?php echo htmlspecialchars($content ?? ''); ?></textarea>
            </div>
            
            <button type="submit" class="btn">Update Joke</button>
            <a href="index.php" class="btn btn-secondary" style="margin-left: 10px;">Cancel</a>
        </form>
    </div>
</body>
</html>
