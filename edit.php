<?php
require 'db.php';

// ✅ Check role before allowing edit
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>
            alert('Only admin can edit posts.');
            window.location.href = 'index.php';
          </script>";
    exit;
}

// ✅ Get post ID from query string
$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: index.php');
    exit;
}

// ✅ Fetch post data
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    die("Post not found.");
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '' || $content === '') {
        $message = "Title and content are required.";
    } else {
        $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ?");
        $stmt->execute([$title, $content, $id]);

        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Edit Post</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      min-height: 100vh;
      background: linear-gradient(to bottom right, #0d0d0d 0%, #ff4500 40%, #8b0000 100%);
      font-family: 'Segoe UI', sans-serif;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .content-box {
      background-color: #fff;
      border-radius: 15px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.5);
      width: 600px;
      padding: 30px;
      text-align: center;
      margin-top: 1cm;
      margin-bottom: 1cm;
    }
    h3 {
      color: #d32f2f;
      font-weight: 700;
      margin-bottom: 20px;
    }
    .btn-custom {
      background-color: #ff4500;
      border: none;
      color: #fff;
      font-weight: bold;
      transition: 0.3s;
    }
    .btn-custom:hover {
      background-color: #d32f2f;
    }
    .form-label {
      font-weight: bold;
      color: #333;
    }
    .form-control:focus {
      border-color: #ff4500;
      box-shadow: 0 0 8px rgba(255, 69, 0, 0.6);
    }
  </style>
</head>
<body>
  <div class="content-box">
    <h3>Edit Post</h3>
    <?php if ($message): ?>
      <p class="text-danger"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>
    <form method="post">
      <div class="mb-3 text-start">
        <label class="form-label">Title</label>
        <input type="text" name="title" class="form-control"
               value="<?php echo htmlspecialchars($post['title']); ?>" required>
      </div>
      <div class="mb-3 text-start">
        <label class="form-label">Content</label>
        <textarea name="content" class="form-control" rows="6" required><?php 
          echo htmlspecialchars($post['content']); ?></textarea>
      </div>
      <div class="d-flex justify-content-between">
        <button type="submit" class="btn btn-custom">Update Post</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
</body>
</html>