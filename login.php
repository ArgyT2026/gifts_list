<?php
require 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['role'] = $user['user_status'];

        if ($user['user_status'] === 'admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: user_dashboard.php");
        }
        exit;
    } else {
        $error = "Λάθος όνομα χρήστη ή κωδικός πρόσβασης!";
    }
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Σύνδεση - Atelier Δώρων</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">Atelier <span>Δώρων</span></a>
    <div class="nav-links">
        <a href="index.php">Αρχική</a>
        <a href="register.php">Εγγραφή</a>
    </div>
</nav>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 400px;">
        <h2>Καλώς Ορίσατε</h2>
        <p class="auth-subtitle">Συνδεθείτε στον λογαριασμό σας</p>

        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Όνομα Χρήστη</label>
                <input type="text" name="username" placeholder="Εισάγετε το username σας" required>
            </div>

            <div class="form-group">
                <label>Κωδικός Πρόσβασης</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-primary">Είσοδος</button>
        </form>

        <div class="auth-footer">
            Δεν έχετε λογαριασμό; <a href="register.php">Κάντε εγγραφή</a>
        </div>
    </div>
</div>

</body>
</html>
