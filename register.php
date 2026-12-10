<?php
require 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $last_name = trim($_POST['last_name']);
    $first_name = trim($_POST['first_name']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $birth_date = $_POST['birth_date'];

    if ($password !== $confirm_password) {
        $error = "Οι δύο κωδικοί πρόσβασης δεν ταιριάζουν!";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, last_name, first_name, email, telephone, birth_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $password, $last_name, $first_name, $email, $telephone, $birth_date]);

            // Αυτόματη σύνδεση (Auto-Login) του νέου χρήστη
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['role'] = 'user';

            // Άμεση μεταφορά στη σελίδα επιλογής δώρων
            header("Location: user_dashboard.php");
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() == '45000') {
                $error = $e->errorInfo[2]; // Μήνυμα από τα Triggers σου (ηλικία/μήκος)
            } elseif ($e->getCode() == '23000') {
                $error = "Το όνομα χρήστη (username) χρησιμοποιείται ήδη!";
            } else {
                $error = "Σφάλμα βάσης: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Εγγραφή - Atelier Δώρων</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">Atelier <span>Δώρων</span></a>
    <div class="nav-links">
        <a href="index.php">Αρχική</a>
        <a href="login.php">Σύνδεση</a>
    </div>
</nav>

<div class="auth-wrapper">
    <div class="auth-card">
        <h2>Δημιουργία Λογαριασμού</h2>
        <p class="auth-subtitle">Εγγραφείτε για να περιηγηθείτε στις λίστες εκδηλώσεων και να επιλέξετε δώρο</p>

        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?> <a href="login.php">Είσοδος →</a></div><?php endif; ?>

        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Όνομα</label>
                    <input type="text" name="first_name" placeholder="π.χ. Κώστας" required>
                </div>
                <div class="form-group">
                    <label>Επώνυμο</label>
                    <input type="text" name="last_name" placeholder="π.χ. Δημητρίου" required>
                </div>
            </div>

            <div class="form-group">
                <label>Όνομα Χρήστη (Username)</label>
                <input type="text" name="username" minlength="4" maxlength="30" placeholder="Τουλάχιστον 4 χαρακτήρες" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Κωδικός</label>
                    <input type="password" name="password" minlength="6" placeholder="Min. 6 χαρακτήρες" required>
                </div>
                <div class="form-group">
                    <label>Επιβεβαίωση Κωδικού</label>
                    <input type="password" name="confirm_password" minlength="6" placeholder="Επανάληψη κωδικού" required>
                </div>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="name@example.com" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Τηλέφωνο</label>
                    <input type="text" name="telephone" maxlength="15" placeholder="σταθερό ή κινητό τηλ." required>
                </div>
                <div class="form-group">
                    <label>Ημερομηνία Γέννησης</label>
                    <input type="date" name="birth_date" required>
                </div>
            </div>

            <button type="submit" class="btn-primary">Ολοκλήρωση Εγγραφής</button>
        </form>

        <div class="auth-footer">
            Έχετε ήδη λογαριασμό; <a href="login.php">Συνδεθείτε εδώ</a>
        </div>
    </div>
</div>

</body>
</html>
