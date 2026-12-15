<?php
// Run ONCE from the XAMPP shell:   php tools\create_users.php
// Creates the Administrator and Member test accounts with bcrypt hashes (no plain passwords in SQL).
// Edit the passwords below before running. These are the accounts you submit to the lecturer.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../config/database.php';

$accounts = [
  // name, email, phone, address, postcode, city, state, password, role
  ['Admin User',  'admin@sarawakcrafts.test',  '0123456789', 'Jalan Admin 1, Taman Kuching', '93000', 'Kuching', 'Sarawak', 'Admin@Craft2026!',  'admin'],
  ['Test Member', 'member@sarawakcrafts.test', '0128765432', 'Lot 12, Jalan Muara Tuang',    '94300', 'Kota Samarahan', 'Sarawak', 'Member@Craft2026!', 'member'],
];
$ins = $conn->prepare("INSERT INTO users (full_name,email,contact_number,delivery_address,postcode,city,state,password_hash,role)
                       VALUES (?,?,?,?,?,?,?,?,?)
                       ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), role = VALUES(role)");
foreach ($accounts as [$n,$e,$p,$a,$pc,$c,$s,$pw,$r]) {
    $hash = password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]);
    $ins->bind_param('sssssssss', $n,$e,$p,$a,$pc,$c,$s,$hash,$r);
    $ins->execute();
    $conn->query("INSERT IGNORE INTO carts (user_id) SELECT user_id FROM users WHERE email = '" . $conn->real_escape_string($e) . "'");
    echo "Created/updated $r: $e\n";
}
