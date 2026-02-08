<?php
/**
 * Migration: Add soft-delete columns for 30-day grace period feature
 * 
 * Run this script once to add the required columns:
 *   php scripts/migrate_soft_delete.php
 */

// Manual autoloader
spl_autoload_register(function ($class) {
    $prefix = 'Routina\\';
    $baseDir = __DIR__ . '/../src/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

use Routina\Config\Database;

echo "=== Soft-Delete Migration ===\n\n";

$db = Database::getConnection();
$driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);

echo "Database driver: $driver\n\n";

// Check what columns already exist
$existingColumns = [];
if ($driver === 'sqlite') {
    $stmt = $db->query("PRAGMA table_info(users)");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $existingColumns[] = $row['name'];
    }
} elseif ($driver === 'pgsql') {
    $stmt = $db->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'users'");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $existingColumns[] = $row['column_name'];
    }
} elseif ($driver === 'mysql') {
    $stmt = $db->query("SHOW COLUMNS FROM users");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $existingColumns[] = $row['Field'];
    }
}

$columnsToAdd = [
    'is_active' => [
        'sqlite' => 'INTEGER DEFAULT 1',
        'pgsql'  => 'BOOLEAN DEFAULT TRUE',
        'mysql'  => 'TINYINT(1) DEFAULT 1'
    ],
    'deletion_scheduled_at' => [
        'sqlite' => 'TEXT DEFAULT NULL',
        'pgsql'  => 'TIMESTAMP DEFAULT NULL',
        'mysql'  => 'DATETIME DEFAULT NULL'
    ],
    'deletion_token' => [
        'sqlite' => 'TEXT DEFAULT NULL',
        'pgsql'  => 'VARCHAR(64) DEFAULT NULL',
        'mysql'  => 'VARCHAR(64) DEFAULT NULL'
    ]
];

$added = 0;
$skipped = 0;

foreach ($columnsToAdd as $column => $types) {
    if (in_array($column, $existingColumns)) {
        echo "✓ Column '$column' already exists - skipping\n";
        $skipped++;
        continue;
    }
    
    $type = $types[$driver] ?? $types['sqlite'];
    $sql = "ALTER TABLE users ADD COLUMN $column $type";
    
    try {
        $db->exec($sql);
        echo "✓ Added column '$column' ($type)\n";
        $added++;
    } catch (PDOException $e) {
        echo "✗ Failed to add '$column': " . $e->getMessage() . "\n";
    }
}

// Set is_active = 1 for all existing users (they're all active)
if ($added > 0 || in_array('is_active', $existingColumns)) {
    try {
        $db->exec("UPDATE users SET is_active = 1 WHERE is_active IS NULL");
        echo "\n✓ Set is_active = 1 for all existing users\n";
    } catch (PDOException $e) {
        echo "\n✗ Failed to update is_active: " . $e->getMessage() . "\n";
    }
}

echo "\n=== Migration Complete ===\n";
echo "Added: $added columns\n";
echo "Skipped: $skipped columns (already existed)\n";
