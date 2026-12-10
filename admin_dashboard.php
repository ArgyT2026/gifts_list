<?php
require 'db.php';

// Προστασία σελίδας: μόνο για συνδεδεμένο admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$message = '';
$error = '';

// 1. Προσθήκη Νέας Εκδήλωσης + Τιμώμενων Προσώπων
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO events (event_type_id, event_date, location) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['event_type_id'], $_POST['event_date'], trim($_POST['location'])]);
        $new_event_id = $pdo->lastInsertId();

        // 1ο Τιμώμενο Πρόσωπο (Υποχρεωτικό)
        $stmtH = $pdo->prepare("INSERT INTO event_honorees (event_id, last_name, first_name, gender, telephone) VALUES (?, ?, ?, ?, ?)");
        $stmtH->execute([$new_event_id, trim($_POST['last_name1']), trim($_POST['first_name1']), $_POST['gender1'], trim($_POST['telephone1'])]);

        // 2ο Τιμώμενο Πρόσωπο (Προαιρετικό)
        if (!empty(trim($_POST['last_name2'])) && !empty(trim($_POST['first_name2']))) {
            $stmtH->execute([$new_event_id, trim($_POST['last_name2']), trim($_POST['first_name2']), $_POST['gender2'], trim($_POST['telephone2'])]);
        }

        $pdo->commit();
        $message = "Η νέα εκδήλωση και τα τιμώμενα πρόσωπα καταχωρίστηκαν επιτυχώς!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = ($e->getCode() == '45000') ? $e->errorInfo[2] : "Σφάλμα καταχώρισης: " . $e->getMessage();
    }
}

// 2. Προσθήκη Δώρου σε Εκδήλωση
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_gift'])) {
    $stmt = $pdo->prepare("INSERT INTO gifts (event_id, gift_name, price, is_available) VALUES (?, ?, ?, 1)");
    $stmt->execute([$_POST['gift_event_id'], trim($_POST['gift_name']), (float)$_POST['price']]);
    $message = "Το νέο δώρο προστέθηκε στη λίστα!";
}

// 3. Διαγραφή Εκδήλωσης
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event_id'])) {
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    $stmt->execute([(int)$_POST['delete_event_id']]);
    $message = "Η εκδήλωση διαγράφηκε οριστικά.";
}

// 4. Διαγραφή Δώρου
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_gift_id'])) {
    $stmt = $pdo->prepare("DELETE FROM gifts WHERE id = ?");
    $stmt->execute([(int)$_POST['delete_gift_id']]);
    $message = "Το δώρο διαγράφηκε από τη λίστα.";
}

// Ανάκτηση δεδομένων
$event_types = $pdo->query("SELECT * FROM event_types ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$all_events = $pdo->query("SELECT e.id, e.event_date, et.type_name,
                           GROUP_CONCAT(CONCAT(eh.first_name, ' ', eh.last_name) SEPARATOR ' & ') AS honorees
                           FROM events e
                           JOIN event_types et ON e.event_type_id = et.id
                           LEFT JOIN event_honorees eh ON e.id = eh.event_id
                           GROUP BY e.id
                           ORDER BY e.event_date ASC")->fetchAll(PDO::FETCH_ASSOC);

$all_bookings = $pdo->query("SELECT gb.id, gb.message, u.first_name, u.last_name, u.telephone, g.gift_name, g.price, et.type_name,
                             GROUP_CONCAT(CONCAT(eh.first_name, ' ', eh.last_name) SEPARATOR ' & ') AS honorees
                             FROM gift_booking gb
                             JOIN users u ON gb.user_id = u.id
                             JOIN gifts g ON gb.gift_id = g.id
                             JOIN events e ON g.event_id = e.id
                             JOIN event_types et ON e.event_type_id = et.id
                             LEFT JOIN event_honorees eh ON e.id = eh.event_id
                             GROUP BY gb.id
                             ORDER BY gb.id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Διαχείριση Καταστήματος - Atelier Δώρων</title>
    <link rel="stylesheet" href="style.css?v=4">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">Atelier <span>Δώρων</span> <small style="font-size: 13px; color: var(--text-muted); font-family: sans-serif;">(Admin)</small></a>
    <div class="nav-links">
        <span>Διαχειριστής: <strong><?= htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) ?></strong></span>
        <a href="logout.php" style="color: var(--error-text);">Αποσύνδεση</a>
    </div>
</nav>

<div class="container">
    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="form-row" style="align-items: start;">
        <!-- ΚΑΡΤΑ 1: Προσθήκη Νέας Εκδήλωσης -->
        <div class="section-card">
            <h3>Προσθήκη Νέας Εκδήλωσης</h3>
            <form method="POST">
                <input type="hidden" name="add_event" value="1">
                <div class="form-group">
                    <label>Τύπος Εκδήλωσης</label>
                    <select name="event_type_id" required>
                        <?php foreach ($event_types as $et): ?>
                            <option value="<?= $et['id'] ?>"><?= htmlspecialchars($et['type_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Ημερομηνία</label>
                        <input type="date" name="event_date" required>
                    </div>
                    <div class="form-group">
                        <label>Τοποθεσία</label>
                        <input type="text" name="location" placeholder="π.χ. Σέρρες" required>
                    </div>
                </div>

                <label style="color: var(--primary-gold); margin-top: 8px;">1ο Τιμώμενο Πρόσωπο (Υποχρεωτικό)</label>
                <div class="form-row">
                    <input type="text" name="first_name1" placeholder="Όνομα" required>
                    <input type="text" name="last_name1" placeholder="Επώνυμο" required>
                </div>
                <div class="form-row" style="margin-top: 8px;">
                    <select name="gender1">
                        <option value="Άνδρας">Άνδρας</option>
                        <option value="Γυναίκα">Γυναίκα</option>
                        <option value="Άλλο">Άλλο</option>
                    </select>
                    <input type="text" name="telephone1" placeholder="Τηλέφωνο" maxlength="15" required>
                </div>

                <label style="color: var(--text-muted); margin-top: 14px;">2ο Τιμώμενο Πρόσωπο (Προαιρετικό)</label>
                <div class="form-row">
                    <input type="text" name="first_name2" placeholder="Όνομα">
                    <input type="text" name="last_name2" placeholder="Επώνυμο">
                </div>
                <div class="form-row" style="margin-top: 8px;">
                    <select name="gender2">
                        <option value="Γυναίκα">Γυναίκα</option>
                        <option value="Άνδρας">Άνδρας</option>
                        <option value="Άλλο">Άλλο</option>
                    </select>
                    <input type="text" name="telephone2" placeholder="Τηλέφωνο" maxlength="15">
                </div>

                <button type="submit" class="btn-primary" style="margin-top: 18px;">Καταχώριση Εκδήλωσης</button>
            </form>
        </div>

        <!-- ΚΑΡΤΑ 2: Προσθήκη Δώρου σε Εκδήλωση -->
        <div class="section-card">
            <h3>Προσθήκη Δώρου σε Λίστα</h3>
            <form method="POST">
                <input type="hidden" name="add_gift" value="1">
                <div class="form-group">
                    <label>Επιλογή Εκδήλωσης</label>
                    <select name="gift_event_id" required>
                        <?php foreach ($all_events as $ae): ?>
                            <option value="<?= $ae['id'] ?>">
                                <?= htmlspecialchars($ae['type_name'] . ' - ' . $ae['honorees'] . ' (' . date('d/m/Y', strtotime($ae['event_date'])) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Ονομασία Δώρου</label>
                    <input type="text" name="gift_name" placeholder="π.χ. Σετ Ποτηριών Κρυστάλλινα" required>
                </div>
                <div class="form-group">
                    <label>Τιμή (€)</label>
                    <input type="number" step="0.01" min="1" name="price" placeholder="π.χ. 85.00" required>
                </div>
                <button type="submit" class="btn-primary">Προσθήκη Δώρου</button>
            </form>
        </div>
    </div>
    <!-- ΚΑΡΤΑ 3: Συγκεντρωτική Κατάσταση Κρατήσεων με Ομαδοποίηση & Ταξινόμηση -->
    <?php
    $sort_b = $_GET['sort_b'] ?? 'recent';
    $order_b = match($sort_b) {
        'date_asc' => 'e.event_date ASC, gb.id DESC',
        'type_asc' => 'et.type_name ASC, gb.id DESC',
        'guest_asc' => 'u.last_name ASC, u.first_name ASC',
        default => 'gb.id DESC',
    };

    $sql_b = "SELECT gb.id AS booking_id, gb.message, u.first_name, u.last_name, u.telephone, 
              g.gift_name, g.price, e.id AS event_id, e.event_date, e.location, et.type_name,
              (SELECT GROUP_CONCAT(CONCAT(eh.first_name, ' ', eh.last_name) SEPARATOR ' & ') 
               FROM event_honorees eh WHERE eh.event_id = e.id) AS honorees
              FROM gift_booking gb
              JOIN users u ON gb.user_id = u.id
              JOIN gifts g ON gb.gift_id = g.id
              JOIN events e ON g.event_id = e.id
              JOIN event_types et ON e.event_type_id = et.id
              ORDER BY $order_b";
    $all_bookings = $pdo->query($sql_b)->fetchAll(PDO::FETCH_ASSOC);
    ?>

    <div class="section-card" id="bookings-section">
        <div class="admin-toolbar">
            <h3 style="margin-bottom: 0;">Συγκεντρωτική Κατάσταση Κρατήσεων</h3>
            <form method="GET" action="#bookings-section" style="display: flex; align-items: center; gap: 10px;">
                <input type="hidden" name="sort" value="<?= htmlspecialchars($sort ?? 'date_asc') ?>">
                <label style="margin-bottom: 0; white-space: nowrap;">Ταξινόμηση κατά:</label>
                <select name="sort_b" onchange="this.form.submit()" style="width: auto; padding: 8px 12px;">
                    <option value="recent" <?= $sort_b === 'recent' ? 'selected' : '' ?>>Πιο πρόσφατη κράτηση</option>
                    <option value="date_asc" <?= $sort_b === 'date_asc' ? 'selected' : '' ?>>Ημερομηνία εκδήλωσης</option>
                    <option value="type_asc" <?= $sort_b === 'type_asc' ? 'selected' : '' ?>>Τύπος εκδήλωσης (Α-Ω)</option>
                    <option value="guest_asc" <?= $sort_b === 'guest_asc' ? 'selected' : '' ?>>Επώνυμο καλεσμένου (Α-Ω)</option>
                </select>
            </form>
        </div>

        <?php if (empty($all_bookings)): ?>
            <p style="color: var(--text-muted);">Δεν υπάρχουν κρατήσεις δώρων ακόμα.</p>
        <?php else: ?>
            <?php foreach ($all_bookings as $ab): ?>
                <div class="event-group-box" style="margin-bottom: 14px;">
                    <div class="event-group-header" style="padding: 12px 20px;">
                        <div>
                            <span class="badge" style="background: #e6dfd3; color: var(--text-dark); margin-bottom: 0; margin-right: 8px;">
                                <?= htmlspecialchars($ab['type_name']) ?>
                            </span>
                            <strong style="font-size: 15px;"><?= htmlspecialchars($ab['honorees']) ?></strong>
                            <span class="event-group-meta" style="margin-left: 10px;">
                                (📅 <?= date('d/m/Y', strtotime($ab['event_date'])) ?>)
                            </span>
                        </div>
                        <div style="font-weight: 700; color: var(--primary-gold); font-size: 16px;">
                            <?= number_format($ab['price'], 2) ?> €
                        </div>
                    </div>

                    <div class="event-gifts-list" style="padding: 14px 20px;">
                        <div style="font-size: 15px;">
                            🎁 <strong><?= htmlspecialchars($ab['gift_name']) ?></strong>
                        </div>
                        <div class="booking-guest-info">
                            👤 Καλεσμένος: <strong><?= htmlspecialchars($ab['first_name'] . ' ' . $ab['last_name']) ?></strong> 
                            &nbsp;|&nbsp; 📞 Τηλ: <?= htmlspecialchars($ab['telephone']) ?>
                        </div>
                        <?php if (!empty($ab['message'])): ?>
                            <div class="booking-wish-bubble">
                                «<?= htmlspecialchars($ab['message']) ?>»
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
           <!-- ΚΑΡΤΑ 4: Ενιαία Διαχείριση Εκδηλώσεων & Δώρων με Ταξινόμηση -->
    <?php
    $sort = $_GET['sort'] ?? 'date_asc';
    $order_by = match($sort) {
        'type_asc' => 'et.type_name ASC, e.event_date ASC',
        'name_asc' => 'honorees ASC',
        'date_desc' => 'e.event_date DESC',
        default => 'e.event_date ASC',
    };

    $sorted_events = $pdo->query("SELECT e.id, e.event_date, e.location, et.type_name,
                                  GROUP_CONCAT(CONCAT(eh.first_name, ' ', eh.last_name) SEPARATOR ' & ') AS honorees
                                  FROM events e
                                  JOIN event_types et ON e.event_type_id = et.id
                                  LEFT JOIN event_honorees eh ON e.id = eh.event_id
                                  GROUP BY e.id
                                  ORDER BY $order_by")->fetchAll(PDO::FETCH_ASSOC);
    ?>

    <div class="section-card" id="manage-section">
        <div class="admin-toolbar">
            <h3 style="margin-bottom: 0;">Διαχείριση Εκδηλώσεων & Λίστας Δώρων</h3>
            <form method="GET" action="#manage-section" style="display: flex; align-items: center; gap: 10px;">
                <label style="margin-bottom: 0; white-space: nowrap;">Ταξινόμηση κατά:</label>
                <select name="sort" onchange="this.form.submit()" style="width: auto; padding: 8px 12px;">
                    <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Ημερομηνία (Πιο κοντινή)</option>
                    <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Ημερομηνία (Πιο μακρινή)</option>
                    <option value="type_asc" <?= $sort === 'type_asc' ? 'selected' : '' ?>>Τύπος Εκδήλωσης (Α-Ω)</option>
                    <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Ονοματεπώνυμο (Α-Ω)</option>
                </select>
            </form>
        </div>

        <?php if (empty($sorted_events)): ?>
            <p style="color: var(--text-muted);">Δεν υπάρχουν καταχωρισμένες εκδηλώσεις.</p>
        <?php else: ?>
            <?php foreach ($sorted_events as $se): 
                // Φέρνουμε τα δώρα μόνο της συγκεκριμένης εκδήλωσης, ταξινομημένα
                $stmt_eg = $pdo->prepare("SELECT * FROM gifts WHERE event_id = ? ORDER BY is_available DESC, price ASC");
                $stmt_eg->execute([$se['id']]);
                $ev_gifts = $stmt_eg->fetchAll(PDO::FETCH_ASSOC);
            ?>
                <div class="event-group-box">
                    <!-- Επικεφαλίδα Εκδήλωσης -->
                    <div class="event-group-header">
                        <div>
                            <span class="badge" style="background: var(--primary-gold); color: white; margin-bottom: 4px;">
                                <?= htmlspecialchars($se['type_name']) ?>
                            </span>
                            <div class="event-group-title"><?= htmlspecialchars($se['honorees']) ?></div>
                            <div class="event-group-meta">
                                📅 <?= date('d/m/Y', strtotime($se['event_date'])) ?> &nbsp;|&nbsp; 📍 <?= htmlspecialchars($se['location']) ?>
                            </div>
                        </div>
                        <div class="action-group">
                            <a href="admin_edit.php?type=event&id=<?= $se['id'] ?>" class="btn-small btn-gold">Διόρθωση Εκδήλωσης</a>
                            <form method="POST" style="margin:0;" onsubmit="return confirm('Οριστική διαγραφή εκδήλωσης και όλων των δώρων της;');">
                                <input type="hidden" name="delete_event_id" value="<?= $se['id'] ?>">
                                <button type="submit" class="btn-small btn-danger">Διαγραφή</button>
                            </form>
                        </div>
                    </div>

                    <!-- Λίστα Δώρων της συγκεκριμένης Εκδήλωσης -->
                    <div class="event-gifts-list">
                        <?php if (empty($ev_gifts)): ?>
                            <p style="font-size: 13px; color: var(--text-muted); font-style: italic;">Δεν έχουν προστεθεί δώρα σε αυτή την εκδήλωση.</p>
                        <?php else: ?>
                            <?php foreach ($ev_gifts as $eg): ?>
                                <div class="gift-row-item">
                                    <div>
                                        <strong><?= htmlspecialchars($eg['gift_name']) ?></strong>
                                        <span style="color: var(--primary-gold); font-weight: 600; margin-left: 10px;"><?= number_format($eg['price'], 2) ?> €</span>
                                        <span class="badge <?= $eg['is_available'] ? 'badge-available' : 'badge-booked' ?>" style="margin-left: 10px; margin-bottom: 0;">
                                            <?= $eg['is_available'] ? 'Διαθέσιμο' : 'Δεσμευμένο' ?>
                                        </span>
                                    </div>
                                    <div class="action-group">
                                        <a href="admin_edit.php?type=gift&id=<?= $eg['id'] ?>" class="btn-small" style="background: #efeae2; color: var(--text-dark);">Διόρθωση</a>
                                        <form method="POST" style="margin:0;" onsubmit="return confirm('Διαγραφή αυτού του δώρου;');">
                                            <input type="hidden" name="delete_gift_id" value="<?= $eg['id'] ?>">
                                            <button type="submit" class="btn-small btn-danger">✕</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
