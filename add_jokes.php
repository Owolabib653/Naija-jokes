<?php
require_once 'config.php';
session_start();

// Check if user is logged in (we'll implement login later)
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = $_POST['category'];
    $user_id = $_SESSION['user_id'];
    
    // Validate input
    if (empty($title)) {
        $error = "Please enter a title for your joke.";
    } elseif (empty($content)) {
        $error = "Please enter the joke content.";
    } elseif (strlen($title) > 200) {
        $error = "Title is too long. Maximum 200 characters allowed.";
    } else {
        try {
            // Insert joke into database using prepared statement
            $sql = "INSERT INTO jokes (user_id, title, content, category, created_at) VALUES (?, ?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $title, $content, $category]);
            
            $message = "Your joke has been added successfully!";
            
            // Clear form data after successful submission
            $title = $content = $category = '';
            
        } catch (PDOException $e) {
            $error = "Error adding joke: " . $e->getMessage();
        }
    }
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
    <title>Add New Joke - Naija Jokes DB</title>
    <style>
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
        }
        .btn:hover {
            background-color: #218838;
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
        <h1>Add New Joke</h1>
        
        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="title">Joke Title:</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title ?? ''); ?>" required>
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
                <textarea id="content" name="content" required placeholder="Enter your hilarious joke here..."><?php echo htmlspecialchars($content ?? ''); ?></textarea>
            </div>
            
            <button type="submit" class="btn">Add Joke</button>
            <a href="index.php" class="btn" style="background-color: #6c757d; text-decoration: none; margin-left: 10px;">Cancel</a>
            <a href="index.php" class="btn" style="background-color: #18c727ff; text-decoration: none; margin-left: 420px;">Home</a>

        </form>
    </div>
</body>
</html>
