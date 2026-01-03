<?php
require_once 'config.php';
session_start();

// Set default values for search and pagination
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Build the WHERE clause based on search parameters
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category_filter)) {
    $where_conditions[] = "category = ?";
    $params[] = $category_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

try {
    // Get total count for pagination
    $count_sql = "SELECT COUNT(*) FROM jokes j INNER JOIN users u ON j.user_id = u.user_id $where_clause";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetchColumn();
    $total_pages = ceil($total_records / $records_per_page);
    
    // Get jokes with user information
    // FIX: Added j.user_id to the list below so we can check ownership later
    $sql = "SELECT j.joke_id, j.user_id, j.title, j.content, j.category, j.views, j.created_at,
                   u.username, u.first_name, u.last_name
            FROM jokes j 
            INNER JOIN users u ON j.user_id = u.user_id 
            $where_clause
            ORDER BY j.created_at DESC 
            LIMIT $records_per_page OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $jokes = $stmt->fetchAll();
    
    // Get categories for filter dropdown
    $cat_sql = "SELECT DISTINCT category FROM jokes ORDER BY category";
    $cat_stmt = $pdo->prepare($cat_sql);
    $cat_stmt->execute();
    $categories = $cat_stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Error loading jokes: " . $e->getMessage();
    $jokes = [];
    $categories = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Naija Jokes Database - Home</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .header {
            text-align: center;
            background: linear-gradient(135deg, #28a745, #074215ff);
            color: white;
            padding: 40px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .search-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .search-form {
            display: flex;
            gap: 10px;
            align-items: end;
        }
        .form-group {
            flex: 1;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
        }
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        .joke-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #28a745;
        }
        .joke-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .joke-title {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin: 0;
        }
        .joke-meta {
            font-size: 12px;
            color: #666;
        }
        .joke-content {
            font-size: 16px;
            line-height: 1.6;
            color: #444;
            margin: 15px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 5px;
            font-style: italic;
        }
        .joke-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        .category-badge {
            background-color: #007bff;
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 30px 0;
        }
        .pagination a, .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
        }
        .pagination .current {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
        .no-jokes {
            text-align: center;
            padding: 40px;
            color: #666;
            font-size: 18px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1> Naija Jokes Database</h1>
        <p>Sharing laughter across Nigeria, one joke at a time!</p>
        <?php if (isset($_SESSION['username'])): ?>
            <h3>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h3>
            <a href="add_jokes.php" class="btn btn-success">Add New Joke</a>
            <a href="logout.php" class="btn" style="background-color: #dc3545; color: white;">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-primary">Login</a>
            <a href="register.php" class="btn btn-success">Register</a>
        <?php endif; ?>
    </div>

    <div class="search-container">
        <form method="GET" class="search-form">
            <div class="form-group">
                <label for="search">Search Jokes:</label>
                <input type="text" id="search" name="search" 
                       value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Search by title or content...">
            </div>
            <div class="form-group">
                <label for="category">Category:</label>
                <select id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat['category']); ?>"
                                <?php echo ($category_filter === $cat['category']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search || $category_filter): ?>
                <a href="index.php" class="btn" style="background-color: #6c757d; color: white;">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!empty($jokes)): ?>
        <?php foreach ($jokes as $joke): ?>
            <div class="joke-card">
                <div class="joke-header">
                    <h2 class="joke-title"><?php echo htmlspecialchars($joke['title']); ?></h2>
                    <div class="joke-meta">
                        <span class="category-badge"><?php echo htmlspecialchars($joke['category']); ?></span>
                    </div>
                </div>
                
                <div class="joke-content">
                    <?php echo nl2br(htmlspecialchars($joke['content'])); ?>
                </div>
                
                <div class="joke-footer">
                    <div class="joke-meta">
                        By: <strong><?php echo htmlspecialchars($joke['first_name'] . ' ' . $joke['last_name']); ?></strong> 
                        (@<?php echo htmlspecialchars($joke['username']); ?>)<br>
                        Posted: <?php echo date('M d, Y \a\t g:i A', strtotime($joke['created_at'])); ?><br>
                        Views: <?php echo number_format($joke['views']); ?>
                    </div>
                    
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $joke['user_id']): ?>
                        <div>
                            <a href="edit_joke.php?id=<?php echo $joke['joke_id']; ?>" 
                               class="btn" style="background-color: #ffc107; color: #212529;">Edit</a>
                            <a href="delete_joke.php?id=<?php echo $joke['joke_id']; ?>" 
                               class="btn" style="background-color: #dc3545; color: white;"
                               onclick="return confirm('Are you sure you want to delete this joke?')">Delete</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo ($page - 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_filter); ?>">« Previous</a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_filter); ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo ($page + 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category_filter); ?>">Next »</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="no-jokes">
            <?php if ($search || $category_filter): ?>
                <h3>No jokes found matching your search criteria</h3>
                <p>Try different keywords or check all categories</p>
            <?php else: ?>
                <h3>No jokes available yet</h3>
                <p>Be the first to share a joke!</p>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="add_jokes.php" class="btn btn-success">Add the First Joke</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-success">Register to Add Jokes</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</body>
</html>
