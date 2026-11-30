<?php
// initialize the functions
// require_once 'controller/functions.php';

// $username= 'ridwan00965@gmail.com';
// if (is_valid_email($username)) {
    
// }else{

// }


// tools/create_admin.php  → run once via CLI, then delete


// $email = 'admin@email.com';
// $pass  = 'password123';   // ← change before running, delete after
// $name  = 'Ridwan';

// $hash = password_hash($pass, PASSWORD_DEFAULT);
// $conn->prepare(
//     "INSERT INTO users (email, password_hash, full_name) VALUES (?, ?, ?)"
// )->execute([$email, $hash, $name]);

// echo "Created user id " . $conn->lastInsertId() . PHP_EOL;


/**
 * tools/seed_users.php
 *
 * Inserts 3 test users with hashed passwords.
 * Run from CLI:  php tools/seed_users.php
 * Then delete this file.
 */
// declare(strict_types=1);

// include "common/connectserver.php";

// if (PHP_SAPI !== 'cli') {
//     http_response_code(403);
//     exit("This script must be run from the CLI.\n");
// }


$users = [
    [
        'email'     => 'user1@email.com',
        'password'  => 'Password',
        'full_name' => 'Alice Johnson',
        'is_active' => 1,
    ],
    [
        'email'     => 'user2@email.com',
        'password'  => 'Password',
        'full_name' => 'Bob Mensah',
        'is_active' => 1,
    ],
    [
        'email'     => 'carol@email.com',
        'password'  => 'Password',
        'full_name' => 'Carol Adeyemi',
        'is_active' => 1,
    ],
];


$sql = "INSERT INTO users (email, password_hash, full_name, is_active)
        VALUES (:email, :password_hash, :full_name, :is_active)";

$stmt = $conn->prepare($sql);

foreach ($users as $u) {
    // Idempotency: skip if email already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $check->execute([$u['email']]);
    if ($check->fetch()) {
        echo "SKIP  {$u['email']} (already exists)\n";
        continue;
    }

    $stmt->execute([
        ':email'         => $u['email'],
        ':password_hash' => password_hash($u['password'], PASSWORD_DEFAULT),
        ':full_name'     => $u['full_name'],
        ':is_active'     => $u['is_active'],
    ]);

    $id = $conn->lastInsertId();
    echo "OK    id={$id}  {$u['email']}  (password: {$u['password']})\n";
}

echo "\nDone. Delete tools/seed_users.php now.\n";