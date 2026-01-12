<?php
require 'db.php';

// Protect page: only logged-in users can see
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// --- Initialize session arrays for likes and comments ---
if (!isset($_SESSION['likes'])) {
    $_SESSION['likes'] = [];
}
if (!isset($_SESSION['comments'])) {
    $_SESSION['comments'] = [];
}

// --- Handle Like action ---
if (isset($_POST['like_post'])) {
    $postId = $_POST['like_post'];
    $_SESSION['likes'][$postId] = ($_SESSION['likes'][$postId] ?? 0) + 1;
}

// --- Handle Comment action ---
if (isset($_POST['comment_post'])) {
    $postId = $_POST['comment_post'];
    $comment = trim($_POST['comment_text']);
    if ($comment !== '') {
        $_SESSION['comments'][$postId][] = [
            'user' => $_SESSION['username'],
            'text' => htmlspecialchars($comment)
        ];
    }
}

// Handle search
$search = trim($_GET['search'] ?? '');
$where = '';
$params = [];

if ($search !== '') {
    $where = "WHERE title LIKE ? OR content LIKE ?";
    $params = ["%$search%", "%$search%"];
}

// Pagination setup
$limit = 4; // show 4 posts per page
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Count total posts
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts $where");
$countStmt->execute($params);
$totalPosts = $countStmt->fetchColumn();
$totalPages = ceil($totalPosts / $limit);

// Fetch posts with search + pagination
$sql = "SELECT * FROM posts $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
  <title>Posts</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {margin: 0;padding: 0;min-height: 100vh;background: linear-gradient(to bottom right, #0d0d0d 0%, #ff4500 40%, #8b0000 100%);font-family: 'Segoe UI', sans-serif;display: flex;align-items: center;justify-content: center;}
    .content-box {background-color: #fff;border-radius: 15px;box-shadow: 0 8px 20px rgba(0,0,0,0.5);width: 600px;padding: 30px;text-align: center;margin-top: 1cm;margin-bottom: 1cm;}
    h1 {color: #d32f2f;font-weight: 700;margin-bottom: 20px;}
    .welcome {font-size: 1.1rem;margin-bottom: 20px;color: #333;}
    .welcome a {color: #ff4500;font-weight: bold;text-decoration: none;}
    .welcome a:hover {color: #8b0000;}
    .btn-custom {background-color: #ff4500;border: none;color: #fff;font-weight: bold;transition: 0.3s;}
    .btn-custom:hover {background-color: #d32f2f;}
    .post-card {background-color: #f9f9f9;border-radius: 10px;box-shadow: 0 4px 12px rgba(0,0,0,0.2);padding: 15px;margin-bottom: 15px;text-align: left;cursor: pointer;transition: transform 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;}
    .post-card:hover {transform: translateY(-5px);box-shadow: 0 8px 20px rgba(255, 69, 0, 0.6);background-color: #fff5f0;}
    .post-card h2 {color: #ff4500;margin-bottom: 10px;}
    .post-card p {color: #444;}
    .post-card small {color: #666;}
    .post-card a {color: #d32f2f;font-weight: bold;text-decoration: none;}
    .post-card a:hover {color: #ff4500;}
    .comment-box {margin-top: 10px;padding-left: 10px;border-left: 3px solid #ff4500;}
    .comment-box p {margin: 2px 0;}
  </style>
</head>
<body>
<div class="content-box">
  <h1>All Posts</h1>
  <p class="welcome">Welcome, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> | <a href="logout.php">Logout</a></p>
  <div class="mb-4"><a href="create.php" class="btn btn-custom">➕ Create New Post</a></div>
  <p class="mb-3"><strong>Total Posts:</strong> <?php echo $totalPosts; ?></p>

  <!-- Search form -->
  <form method="get" class="mb-4">
    <div class="input-group">
      <input type="text" name="search" class="form-control"
             placeholder="Search posts by title or content..."
             value="<?php echo htmlspecialchars($search); ?>">
      <button class="btn btn-custom" type="submit">🔍 Search</button>
    </div>
  </form>

  <!-- Posts loop -->
  <?php if (!empty($posts)): ?>
    <?php foreach ($posts as $post): ?>
      <div class="post-card">
        <h2><?php echo htmlspecialchars($post['title']); ?></h2>
        <p><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
        <small>🕒 Created at: <?php echo $post['created_at']; ?></small><br>

        <?php if (!empty($post['file_path'])): ?>
          <p>📎 <a href="<?php echo htmlspecialchars($post['file_path']); ?>" target="_blank">View Attachment</a></p>
        <?php endif; ?>

        <a href="edit.php?id=<?php echo $post['id']; ?>" class="me-2">✏️ Edit</a> |
        <a href="delete.php?id=<?php echo $post['id']; ?>" onclick="return confirm('Delete this post?');">🗑️ Delete</a>

        <!-- Like button -->
        <form method="post" class="mt-2 d-inline">
          <input type="hidden" name="like_post" value="<?php echo $post['id']; ?>">
          <button type="submit" class="btn btn-sm btn-outline-danger">❤️ Like</button>
        </form>
        <span><strong><?php echo $_SESSION['likes'][$post['id']] ?? 0; ?></strong> Likes</span>

        <!-- Comment form -->
        <form method="post" class="mt-2">
          <input type="hidden" name="comment_post" value="<?php echo $post['id']; ?>">
          <div class="input-group">
            <input type="text" name="comment_text" class="form-control" placeholder="Add a comment..." required>
            <button type="submit" class="btn btn-sm btn-custom">💬 Comment</button>
          </div>
        </form>

        <!-- Display comments -->
        <?php if (!empty($_SESSION['comments'][$post['id']])): ?>
          <div class="comment-box mt-2">
            <?php foreach ($_SESSION['comments'][$post['id']] as $c): ?>
              <p><strong><?php echo $c['user']; ?>:</strong> <?php echo $c['text']; ?></p>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="alert alert-info">No posts yet. Create your first post above!</div>
  <?php endif; ?>

  <!-- Pagination -->
  <div class="mt-4 text-center">
    <?php if ($page > 1): ?>
      <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>"
         class="btn btn-outline-danger">⬅️ Previous</a>
      <a href="?page=1&search=<?php echo urlencode($search); ?>"
         class="btn btn-outline-secondary">⏮️ First Page</a>
    <?php endif; ?>

    <?php if ($page < $totalPages): ?>
      <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>"
         class="btn btn-custom">➡️ Next</a>
    <?php endif; ?>
  </div>
</div>
</body>
</html>