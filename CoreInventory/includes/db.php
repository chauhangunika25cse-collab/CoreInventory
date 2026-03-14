<?php
$host = 'localhost';
$dbname = 'coreinventory';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('<div style="padding:20px;background:#1a1a2e;color:#e94560;font-family:monospace;">DB Connection Failed: ' . $e->getMessage() . '</div>');
}
?>