<?php
/**
 * Seed Script — Hash passwords for all test accounts
 * 
 * Run once from terminal:   php sql/seed-passwords.php
 * 
 * This updates the NEEDS_HASH placeholder passwords with real bcrypt hashes.
 * Passwords match the ones from your original login page mock users.
 */

require_once __DIR__ . '/../config/database.php';

$pdo = Database::get();

// Email => plain text password (matching your original mock users)
$accounts = [
    'student@miuegypt.edu.eg'           => 'student123',
    'manager2@miuegypt.edu.eg'          => 'manager123',
    'manager@miuegypt.edu.eg'           => 'manager123',
    'tech@miuegypt.edu.eg'              => 'tech123',
    'a.hassan@miu.edu.eg'               => 'staff123',
    'm.salah@miu.edu.eg'                => 'staff123',
    'k.ibrahim@miu.edu.eg'              => 'staff123',
    'lostandfound@miuegypt.edu.eg'      => 'lf123',
    'lf.staff1@miuegypt.edu.eg'         => 'lf2026',
    'lf.staff2@miuegypt.edu.eg'         => 'lf2026',
    'lf.staff3@miuegypt.edu.eg'         => 'lf2026',
    'manager.lostfound@miuegypt.edu.eg' => 'lostfound2026',
    'admin@miuegypt.edu.eg'             => 'admin123',
];

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE LOWER(email) = LOWER(?)");

$updated = 0;
foreach ($accounts as $email => $plainPassword) {
    $hash = password_hash($plainPassword, PASSWORD_BCRYPT);
    $stmt->execute([$hash, $email]);
    if ($stmt->rowCount() > 0) {
        echo "✓ Hashed password for: $email\n";
        $updated++;
    } else {
        echo "✗ User not found: $email\n";
    }
}

echo "\nDone! Updated $updated accounts.\n";
echo "You can now log in with these credentials.\n";

