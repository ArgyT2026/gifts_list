<?php
session_start();

$host = 'localhost';
$dbname = 'gifts_list_db';
$username = 'root';
$password = ''; // Στο Laragon είναι κενό

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Σφάλμα σύνδεσης στη βάση δεδομένων: " . $e->getMessage());
}
?>
