<?php
require 'db.php';

// Προστασία σελίδας: μόνο για συνδεδεμένους απλούς χρήστες
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$uid = $_SESSION['user_id'];
$message = '';
$error = '';

// 1. Επιλογή Δώρου
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_gift_id'])) {
    $gift_id = (int)$_POST['book_gift_id'];
    $wish = trim($_POST['wish_message']);
    try {
        $stmt = $pdo->prepare("INSERT INTO gift_booking (user_id, gift_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$uid, $gift_id, $wish]);
        $message = "Η επιλογή σας καταχωρίστηκε! Το δώρο δεσμεύτηκε στο όνομά σας.";
    } catch (PDOException $e) {
        $error = ($e->getCode() == '45000') ? $e->errorInfo[2] : "Το δώρο δεν είναι πλέον διαθέσιμο.";
    }
}

// 2. Ακύρωση Κράτησης (ενεργοποιεί το Trigger release_gift_on_cancel)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking_id'])) {
    $booking_id = (int)$_POST['cancel_booking_id'];
    $stmt = $pdo->prepare("DELETE FROM gift_booking WHERE id = ? AND user_id = ?");
    $stmt->execute([$booking_id, $uid]);
    $message = "Η κράτηση ακυρώθηκε και το δώρο είναι ξανά διαθέσιμο στη λίστα.";
}

// Ανάκτηση τύπων εκδηλώσεων για το φίλτρο
$event_types = $pdo->query("SELECT * FROM event_types ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// Αναζήτηση εκδηλώσεων
$where = [];
$params = [];
if (!empty($_GET['type_id'])) {
    $where[] = "e.event_type_id = ?";
    $params[] = (int)$_GET['type_id'];
}
if (!empty(trim($_GET['search_name'] ?? ''))) {
    $where[] = "e.id IN (SELECT event_id FROM event_honorees WHERE last_name LIKE ?)";
    $params[] = '%' . trim($_GET['search_name']) . '%';
}
$where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";

$sql_events = "SELECT e.id, e.event_date, e.location, et.type_name,
               GROUP_CONCAT(CONCAT(eh.first_name, ' ', eh.last_name) SEPARATOR ' & ') AS honorees
               FROM events e
               JOIN event_types et ON e.event_type_id = et.id
               LEFT JOIN event_honorees eh ON e.id = eh.event_id
               $where_sql
               GROUP BY e.id
               ORDER BY e.event_date ASC";
$stmt_ev = $pdo->prepare($sql_events);
$stmt_ev->execute($params);
$events = $stmt_ev->fetchAll(PDO::FETCH_ASSOC);

// Ανάκτηση προσωπικών κρατήσεων χρήστη
$sql_my = "SELECT gb.id AS booking_id, gb.message, g.gift_name, g.price, et.type_name,
           GROUP_CONCAT(CONCAT(eh.first_name, ' ', eh.last_name) SEPARATOR ' & ') AS honorees
           FROM gift_booking gb
           JOIN gifts g ON gb.gift_id = g.id
           JOIN events e ON g.event_id = e.id
           JOIN event_types et ON e.event_type_id = et.id
           LEFT JOIN event_honorees eh ON e.id = eh.event_id
           WHERE gb.user_id = ?
           GROUP BY gb.id
           ORDER BY gb.id DESC";
$stmt_my = $pdo->prepare($sql_my);
$stmt_my->execute([$uid]);
$my_bookings = $stmt_my->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Λίστες Δώρων - Atelier Δώρων</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">Atelier <span>Δώρων</span></a>
    <div class="nav-links">
        <span>Καλώς ήρθατε, <strong><?= htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) ?></strong></span>
        <a href="logout.php" style="color: var(--error-text);">Αποσύνδεση</a>
    </div>
</nav>

<div class="container">
    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- ΒΗΜΑ 1: Αναζήτηση -->
    <div class="section-card">
        <h3>1. Αναζήτηση Εκδήλωσης</h3>
        <form method="GET" class="form-row" style="grid-template-columns: 1fr 1fr auto; align-items: end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>Τύπος Εκδήλωσης</label>
                <select name="type_id">
                    <option value="">-- Όλες οι εκδηλώσεις --</option>
                    <?php foreach ($event_types as $et): ?>
                        <option value="<?= $et['id'] ?>" <?= (isset($_GET['type_id']) && $_GET['type_id'] == $et['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($et['type_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Επώνυμο Τιμώμενου Προσώπου</label>
                <input type="text" name="search_name" placeholder="π.χ. Μακρυγιάννης" value="<?= htmlspecialchars($_GET['search_name'] ?? '') ?>">
            </div>
            <button type="submit" class="btn-primary" style="margin-top: 0; padding: 11px 22px;">Αναζήτηση</button>
        </form>
    </div>

    <!-- ΒΗΜΑ 2: Εκδηλώσεις -->
    <div class="section-card">
        <h3>2. Επιλέξτε Εκδήλωση</h3>
        <?php if (empty($events)): ?>
            <p style="color: var(--text-muted);">Δεν βρέθηκαν εκδηλώσεις.</p>
        <?php else: ?>
            <div class="grid-cards">
                <?php foreach ($events as $ev): ?>
                    <div class="item-card" style="<?= (isset($_GET['event_id']) && $_GET['event_id'] == $ev['id']) ? 'border: 2px solid var(--primary-gold);' : '' ?>">
                        <div>
                            <span class="badge" style="background: #f3ece1; color: var(--primary-gold);"><?= htmlspecialchars($ev['type_name']) ?></span>
                            <h4><?= htmlspecialchars($ev['honorees']) ?></h4>
                            <div class="item-meta">
                                📅 <?= date('d/m/Y', strtotime($ev['event_date'])) ?><br>
                                📍 <?= htmlspecialchars($ev['location']) ?>
                            </div>
                        </div>
                        <a href="?type_id=<?= htmlspecialchars($_GET['type_id'] ?? '') ?>&search_name=<?= urlencode($_GET['search_name'] ?? '') ?>&event_id=<?= $ev['id'] ?>#gifts-section" class="btn-small btn-gold">
                            Προβολή Λίστας Δώρων
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- ΒΗΜΑ 3: Δώρα -->
    <?php if (!empty($_GET['event_id'])): 
        $selected_event_id = (int)$_GET['event_id'];
        $stmt_g = $pdo->prepare("SELECT * FROM gifts WHERE event_id = ? ORDER BY is_available DESC, price ASC");
        $stmt_g->execute([$selected_event_id]);
        $gifts = $stmt_g->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <div class="section-card" id="gifts-section">
        <h3>3. Λίστα Δώρων Εκδήλωσης</h3>
        <?php if (empty($gifts)): ?>
            <p style="color: var(--text-muted);">Δεν υπάρχουν καταχωρισμένα δώρα για αυτή την εκδήλωση.</p>
        <?php else: ?>
            <div class="grid-cards">
                <?php foreach ($gifts as $g): ?>
                    <div class="item-card">
                        <div>
                            <?php if ($g['is_available'] == 1): ?>
                                <span class="badge badge-available">✓ Διαθέσιμο</span>
                            <?php else: ?>
                                <span class="badge badge-booked">✕ Δεσμεύτηκε</span>
                            <?php endif; ?>
                            <h4><?= htmlspecialchars($g['gift_name']) ?></h4>
                            <div class="price-tag"><?= number_format($g['price'], 2) ?> €</div>
                        </div>
                        <?php if ($g['is_available'] == 1): ?>
                            <form method="POST" class="wish-box">
                                <input type="hidden" name="book_gift_id" value="<?= $g['id'] ?>">
                                <label class="wish-label">Προσωπική Ευχή <span style="color: var(--primary-gold);">*</span></label>
                                <textarea name="wish_message" maxlength="255" class="wish-textarea" placeholder="Γράψτε εδώ τις ευχές σας για τα τιμώμενα πρόσωπα..."></textarea>
                                <span class="wish-note">* Προαιρετικό πεδίο (έως 255 χαρακτήρες)</span>
                                <button type="submit" class="btn-small btn-gold" style="width: 100%; padding: 12px;">Επιλογή Δώρου</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ΒΗΜΑ 4: Οι Κρατήσεις μου -->
    <div class="section-card">
        <h3>Τα Δώρα που Έχω Επιλέξει</h3>
        <?php if (empty($my_bookings)): ?>
            <p style="color: var(--text-muted);">Δεν έχετε επιλέξει κάποιο δώρο ακόμα.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Εκδήλωση</th>
                        <th>Δώρο</th>
                        <th>Αξία</th>
                        <th>Η Ευχή σας</th>
                        <th>Ενέργεια</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($my_bookings as $mb): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($mb['type_name']) ?>:</strong> <?= htmlspecialchars($mb['honorees']) ?></td>
                        <td><?= htmlspecialchars($mb['gift_name']) ?></td>
                        <td><?= number_format($mb['price'], 2) ?> €</td>
                        <td><?= htmlspecialchars($mb['message'] ?: '-') ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Θέλετε σίγουρα να ακυρώσετε την επιλογή αυτού του δώρου;');">
                                <input type="hidden" name="cancel_booking_id" value="<?= $mb['booking_id'] ?>">
                                <button type="submit" class="btn-small btn-danger">Ακύρωση</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
