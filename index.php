<?php
require 'db.php';

// Αν είναι ήδη συνδεδεμένος, στείλ' τον στη σελίδα του ρόλου του
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: user_dashboard.php");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atelier Δώρων - Λίστες Εκδηλώσεων</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">Atelier <span>Δώρων</span></a>
    <div class="nav-links">
        <a href="login.php">Σύνδεση</a>
        <a href="register.php">Εγγραφή</a>
    </div>
</nav>

<div class="hero">
    <h1>Μοναδικές στιγμές αξίζουν <span>ξεχωριστά δώρα</span></h1>
    <p>Αναζητήστε τη λίστα γάμου, βάπτισης ή γενεθλίων των αγαπημένων σας προσώπων, επιλέξτε το δώρο που επιθυμείτε και αφήστε τις ευχές σας online.</p>
    <div class="hero-buttons">
        <a href="login.php" class="btn-primary" style="width: auto; padding: 13px 30px; text-decoration: none;">Σύνδεση Χρήστη</a>
        <a href="register.php" class="btn-outline">Δημιουργία Λογαριασμού</a>
    </div>
</div>

</body>
</html>
