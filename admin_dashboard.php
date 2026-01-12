<?php
require 'db.php';

// Only admins can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$message = '';

// Handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'update_role') {
    $userId = (int)$_POST['user_id'];
    $newRole = $_POST['role'];
    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    $message = $stmt->execute([$newRole, $userId])
        ? "✅ Role updated successfully for user ID $userId."
        : "❌ Failed to update role.";
}

// Handle new user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'create_user') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];

    if ($username && $email && $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $message = $stmt->execute([$username, $email, $hash, $role])
            ? "✅ New user '$username' created successfully."
            : "❌ Failed to create user.";
    } else {
        $message = "⚠️ All fields are required to create a user.";
    }
}

// Handle user deletion
if (isset($_GET['delete'])) {
    $userId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $message = $stmt->execute([$userId])
        ? "🗑️ User ID $userId deleted successfully."
        : "❌ Failed to delete user.";
    header("Location: admin_dashboard.php?msg=" . urlencode($message));
    exit;
}

// Handle search/filter + pagination
$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 8;
$offset = ($page - 1) * $limit;

$query = "SELECT SQL_CALC_FOUND_ROWS id, username, email, role FROM users WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (username LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($roleFilter !== '') {
    $query .= " AND role = ?";
    $params[] = $roleFilter;
}

$query .= " ORDER BY id ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

$totalUsers = $pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
$totalPages = ceil($totalUsers / $limit);

if (isset($_GET['msg'])) $message = $_GET['msg'];
?>
<!DOCTYPE html>
<html>
<head>
  <title>Admin Dashboard</title>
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
    .dashboard-box {
      background-color: #fff;
      border-radius: 15px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.5);
      width: 900px;
      padding: 30px;
    }
    h2 {
      color: #d32f2f;
      font-weight: 700;
      margin-bottom: 20px;
      text-align: center;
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
      box-shadow: 0 0 12px rgba(255, 69, 0, 0.8);
    }
    .card {
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
      margin-bottom: 20px;
    }
    table {
      border-radius: 10px;
      overflow: hidden;
    }
    table thead {
      background-color: #ff4500;
      color: #fff;
    }
    table tbody tr:hover {
      background-color: #fff5f0;
    }
  </style>
</head>
<body>
<div class="dashboard-box">
  <h2>👑 Admin Dashboard</h2>

  <!-- Feedback message -->
  <?php if ($message): ?>
    <div class="alert alert-info text-center"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

  <!-- Search/Filter -->
  <form method="get" class="row mb-4">
    <div class="col-md-4">
      <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
             class="form-control" placeholder="Search by username or email">
    </div>
    <div class="col-md-3">
      <select name="role" class="form-select">
        <option value="">All Roles</option>
        <option value="user" <?php if ($roleFilter==='user') echo 'selected'; ?>>User</option>
        <option value="editor" <?php if ($roleFilter==='editor') echo 'selected'; ?>>Editor</option>
        <option value="admin" <?php if ($roleFilter==='admin') echo 'selected'; ?>>Admin</option>
      </select>
    </div>
    <div class="col-md-2">
      <button type="submit" class="btn btn-custom w-100">Filter</button>
    </div>
    <div class="col-md-3">
      <a href="admin_dashboard.php" class="btn btn-secondary w-100">Reset</a>
    </div>
  </form>

  <!-- Create New User -->
  <div class="card p-3 mb-4">
    <h4 class="text-primary">➕ Create New User</h4>
    <form method="post">
      <input type="hidden" name="action" value="create_user">
      <div class="mb-3">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" required minlength="3">
      </div>
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required minlength="8">
      </div>
      <div class="mb-3">
        <label class="form-label">Role</label>
        <select name="role" class="form-select">
          <option value="user">User</option>
          <option value="editor">Editor</option>
          <option value="admin">Admin</option>
        </select>
      </div>
      <button type="submit" class="btn btn-success">Create User</button>
    </form>
  </div>

  <!-- Users Table -->
  <table class="table table-bordered table-striped">
    <thead>
      <tr>
        <th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $user): ?>
        <tr>
          <td><?php echo $user['id']; ?></td>
          <td><?php echo htmlspecialchars($user['username']); ?></td>
          <td><?php echo htmlspecialchars($user['email']); ?></td>
          <td>
            <form method="post" class="d-flex">
              <input type="hidden" name="action" value="update_role">
              <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
              <select name="role" class="form-select form-select-sm me-2">
                <option value="user" <?php if ($user['role'] === 'user') echo 'selected'; ?>>User</option>
                <option value="editor" <?php