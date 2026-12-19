<?php
require 'config.php';
$exists=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE username='admin'")->fetchColumn();
if (!$exists) {
  $hash=password_hash('Admin@12345', PASSWORD_DEFAULT);
  $stmt=$pdo->prepare('INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,?)');
  $stmt->execute(['System Administrator','admin',$hash,'admin']);
  echo 'Admin account created. Username: admin | Password: Admin@12345. Change this password after login.';
} else {
  echo 'Admin account already exists. No changes were made.';
}
