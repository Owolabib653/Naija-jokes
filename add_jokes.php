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
$title = '';
$content = '';
$category = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = trim($_POST['category'] ?? '');
    $user_id = $_SESSION['user_id'];
    
    // Validate input
    if (empty($title)) {
        $error = "Please enter a title for your joke.";
    } elseif (empty($content)) {
        $error = "Please enter the joke content.";
    } elseif (empty($category)) {
        $error = "Please select a category.";
    } elseif (strlen($title) > 200) {
        $error = "Title is too long. Maximum 200 characters allowed.";
    } elseif (strlen($content) > 5000) {
        $error = "Joke content is too long. Maximum 5000 characters allowed.";
    } else {
        try {
            // Validate that category exists in database
            $sql_check = "SELECT COUNT(*) as count FROM categories WHERE category_name = ?";
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute([$category]);
            $result = $stmt_check->fetch();
            
            if ($result['count'] === 0) {
                $error = "Invalid category selected.";
            } else {
                // Insert joke into database using prepared statement
                $sql = "INSERT INTO jokes (user_id, title, content, category, created_at) VALUES (?, ?, ?, ?, NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$user_id, $title, $content, $category]);
                
                $message = "Your joke has been added successfully!";
                
                // Clear form data after successful submission
                $title = $content = $category = '';
            }
        } catch (PDOException $e) {
            $error = "Error adding joke: " . $e->getMessage();
        }
    }
}

// Fetch categories for dropdown
$categories = [];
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
        h1 {
            color: #333;
            margin-bottom: 30px;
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
            box-sizing: border-box;
        }
        input[type="text"]:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #28a745;
            box-shadow: 0 0 5px rgba(40, 167, 69, 0.3);
        }
        textarea {
            height: 150px;
            resize: vertical;
            font-family: Arial, sans-serif;
        }
        .char-count {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .char-count.warning {
            color: #ff9800;
        }
        .char-count.error {
            color: #d32f2f;
        }
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s ease;
        }
        .btn-primary {
            background-color: #28a745;
            color: white;
            flex: 1;
        }
        .btn-primary:hover {
            background-color: #218838;
        }
        .btn-primary:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        .btn-secondary {
            background-color: #6c757d;
            color: white;
            flex: 1;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            padding: 12px;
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
        
        <form method="POST" action="" id="jokeForm" novalidate>
            <div class="form-group">
                <label for="title">Joke Title:</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required maxlength="200">
                <div class="char-count"><span id="titleCount">0</span>/200 characters</div>
            </div>
            
            <div class="form-group">
                <label for="category">Category:</label>
                <select id="category" name="category" required>
                    <option value="">Select a category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat['category_name']); ?>" 
                                <?php echo ($category === $cat['category_name']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="content">Joke Content:</label>
                <textarea id="content" name="content" required placeholder="Enter your hilarious joke here..."><?php echo htmlspecialchars($content); ?></textarea>
                <div class="char-count"><span id="contentCount">0</span>/5000 characters</div>
            </div>
            
            <div class="button-group">
                <button type="submit" class="btn btn-primary" id="submitBtn">Add Joke</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        const titleInput = document.getElementById('title');
        const contentInput = document.getElementById('content');
        const titleCount = document.getElementById('titleCount');
        const contentCount = document.getElementById('contentCount');
        const submitBtn = document.getElementById('submitBtn');
        const jokeForm = document.getElementById('jokeForm');

        // Update character counts and provide real-time feedback
        titleInput.addEventListener('input', function() {
            const count = this.value.length;
            titleCount.textContent = count;
            
            // Change color based on proximity to limit
            if (count > 180) {
                titleCount.parentElement.classList.add('warning');
            } else {
                titleCount.parentElement.classList.remove('warning');
            }
        });

        contentInput.addEventListener('input', function() {
            const count = this.value.length;
            contentCount.textContent = count;
            
            // Change color based on proximity to limit
            if (count > 4500) {
                contentCount.parentElement.classList.add('warning');
            } else if (count > 5000) {
                contentCount.parentElement.classList.add('error');
            } else {
                contentCount.parentElement.classList.remove('warning', 'error');
            }
        });

        // Validate form before submission
        jokeForm.addEventListener('submit', function(e) {
            const title = titleInput.value.trim();
            const content = contentInput.value.trim();
            const category = document.getElementById('category').value;

            if (!title) {
                e.preventDefault();
                alert('Please enter a title for your joke.');
                titleInput.focus();
                return false;
            }

            if (!category) {
                e.preventDefault();
                alert('Please select a category.');
                document.getElementById('category').focus();
                return false;
            }

            if (!content) {
                e.preventDefault();
                alert('Please enter the joke content.');
                contentInput.focus();
                return false;
            }

            if (title.length > 200) {
                e.preventDefault();
                alert('Title is too long. Maximum 200 characters allowed.');
                return false;
            }

            if (content.length > 5000) {
                e.preventDefault();
                alert('Joke content is too long. Maximum 5000 characters allowed.');
                return false;
            }

            return true;
        });

        // Initialize character counts on page load
        titleCount.textContent = titleInput.value.length;
        contentCount.textContent = contentInput.value.length;
    </script>
</body>
</html>
