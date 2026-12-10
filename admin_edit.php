<?php
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);

// Αποθήκευση αλλαγών Εκδήλωσης
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $type === 'event') {
    $stmt = $pdo->prepare("UPDATE events SET event_type_id = ?, event_date = ?, location = ? WHERE id = ?");
    $stmt->execute([$_POST['event_type_id'], $_POST['event_date'], trim($_POST['location']), $id]);
    header("Location: admin_dashboard.php");
    exit;
}

// Αποθήκευση αλλαγών Δώρου (π.χ. μεταφορά σε άλλη εκδήλωση)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $type === 'gift') {
    $stmt = $pdo->prepare("UPDATE gifts SET event_id = ?, gift_name = ?, price = ? WHERE id = ?");
    $stmt->execute([$_POST['event_id'], trim($_POST['gift_name']), (float)$_POST['price'], $id]);
    header("Location: admin_dashboard.php");
    exit;
}

$event_types = $pdo->query("SELECT * FROM event_types ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$all_events = $pdo->query("SELECT e.id, et.type_name, GROUP_CONCAT(CONCAT(eh.first_name, ' ', eh.last_name) SEPARATOR ' & ') AS honorees
                           FROM events e JOIN event_types et ON e.event_type_id = et.id
                           LEFT JOIN event_honorees eh ON e.id = eh.event_id GROUP BY e.id")->fetchAll(PDO::FETCH_ASSOC);

if ($type === 'event') {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif ($type === 'gift') {
    $stmt = $pdo->prepare("SELECT * FROM gifts WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    header("Location: admin_dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <title>Διόρθωση Στοιχείων - Atelier Δώρων</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
<nav class="navbar">
    <a href="admin_dashboard.php" class="brand">Atelier <span>Δώρων</span></a>
    <div class="nav-links"><a href="admin_dashboard.php">← Επιστροφή στη Διαχείριση</a></div>
</nav>

<div class="auth-wrapper">
    <div class="auth-card">
        <?php if ($type === 'event' && $item): ?>
            <h2>Διόρθωση Εκδήλωσης</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Τύπος Εκδήλωσης</label>
                    <select name="event_type_id" required>
                        <?php foreach ($event_types as $et): ?>
                            <option value="<?= $et['id'] ?>" <?= $et['id'] == $item['event_type_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($et['type_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Ημερομηνία</label>
                    <input type="date" name="event_date" value="<?= $item['event_date'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Τοποθεσία</label>
                    <input type="text" name="location" value="<?= htmlspecialchars($item['location']) ?>" required>
                </div>
                <button type="submit" class="btn-primary">Αποθήκευση Αλλαγών</button>
            </form>

        <?php elseif ($type === 'gift' && $item): ?>
            <h2>Διόρθωση Δώρου</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Μεταφορά σε Εκδήλωση</label>
                    <select name="event_id" required>
                        <?php foreach ($all_events as $ae): ?>
                            <option value="<?= $ae['id'] ?>" <?= $ae['id'] == $item['event_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ae['type_name'] . ' - ' . $ae['honorees']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Ονομασία Δώρου</label>
                    <input type="text" name="gift_name" value="<?= htmlspecialchars($item['gift_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Τιμή (€)</label>
                    <input type="number" step="0.01" name="price" value="<?= $item['price'] ?>" required>
                </div>
                <button type="submit" class="btn-primary">Αποθήκευση Αλλαγών</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
