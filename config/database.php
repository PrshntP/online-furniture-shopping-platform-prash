<?php
// Keep credentials outside public HTML/JS. Change these values for your local setup.
$host = '127.0.0.1'; $db = 'prash_furniture'; $user = 'root'; $pass = '';
$options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false];
try { $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, $options); }
catch (PDOException $e) { http_response_code(500); exit('Database connection failed. Check config/database.php and import database.sql.'); }
