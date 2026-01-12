<?php
require 'db.php';

// ✅ Only allow admins to delete posts
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // Show popup and redirect back
    echo "<script>
            alert('Only admin can delete posts.');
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

// ✅ Delete post securely
$stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
$stmt->execute([$id]);

// ✅ Redirect back to index after deletion
header("Location: index.php");
exit;
?>