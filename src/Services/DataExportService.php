<?php

namespace Routina\Services;

use Routina\Config\Database;

/**
 * Service for exporting user data in compliance with GDPR.
 * Exports all user data as a downloadable JSON file with optional encryption.
 */
class DataExportService
{
    /**
     * Available modules for export/import with their display names.
     */
    public const MODULES = [
        'profile' => 'Profile Information',
        'journal_entries' => 'Journal Entries',
        'calendar_events' => 'Calendar Events',
        'family_members' => 'Family Members',
        'vehicles' => 'Vehicles & Maintenance',
        'vacations' => 'Vacations & Travel',
        'finance' => 'Finance Data',
        'health' => 'Health Entries',
        'home_tasks' => 'Home Tasks',
        'buzz_requests' => 'Buzz Requests',
    ];

    /**
     * Fields that should be skipped when importing to a new account.
     */
    public const SKIP_FIELDS_ON_IMPORT = [
        'profile' => ['id', 'email', 'routina_id', 'password', 'google_id', 'mfa_secret', 'mfa_enabled', 
                      'email_verified_at', 'deletion_scheduled_at', 'deletion_token', 'is_active', 'created_at'],
    ];

    /**
     * Fields that can be optionally imported in profile.
     */
    public const OPTIONAL_PROFILE_FIELDS = [
        'display_name' => 'Display Name',
        'phone' => 'Phone Number',
        'dob' => 'Date of Birth',
        'gender' => 'Gender',
        'bio' => 'Bio',
        'job_title' => 'Job Title',
        'headline' => 'Headline',
        'address' => 'Address',
        'country_of_origin' => 'Country of Origin',
        'current_location' => 'Current Location',
        'holiday_country' => 'Holiday Country',
        'linkedin' => 'LinkedIn',
        'instagram' => 'Instagram',
        'twitter' => 'Twitter/X',
        'website' => 'Website',
        'currency' => 'Currency',
        'relationship_status' => 'Relationship Status',
        'avatar_preset_key' => 'Avatar Preset',
        'share_profile_publicly' => 'Share Profile Setting',
    ];

    /**
     * Export all user data as a JSON-encodable array.
     *
     * @param int $userId User ID to export
     * @return array Complete user data export
     */
    public static function exportUserData(int $userId): array
    {
        $db = Database::getConnection();
        
        $export = [
            'export_info' => [
                'exported_at' => date('c'),
                'format_version' => '1.0',
                'user_id' => $userId,
            ],
            'profile' => self::exportProfile($db, $userId),
            'journal_entries' => self::exportTable($db, 'journal_entries', $userId),
            'calendar_events' => self::exportTable($db, 'calendar_events', $userId),
            'family_members' => self::exportTable($db, 'family_members', $userId),
            'vehicles' => self::exportVehicles($db, $userId),
            'vacations' => self::exportVacations($db, $userId),
            'finance' => self::exportFinance($db, $userId),
            'health' => self::exportTable($db, 'health_entries', $userId),
            'home_tasks' => self::exportTable($db, 'home_tasks', $userId),
            'buzz_requests' => self::exportBuzzRequests($db, $userId),
        ];
        
        return $export;
    }

    /**
     * Export user profile data.
     */
    private static function exportProfile(\PDO $db, int $userId): ?array
    {
        try {
            $stmt = $db->prepare("SELECT * FROM users WHERE id = :uid");
            $stmt->execute(['uid' => $userId]);
            $user = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($user) {
                // Remove sensitive fields
                unset($user['password'], $user['mfa_secret'], $user['deletion_token']);
                return $user;
            }
        } catch (\PDOException $e) {
            error_log("DataExport: Failed to export profile - " . $e->getMessage());
        }
        return null;
    }

    /**
     * Export data from a simple table with user_id column.
     */
    private static function exportTable(\PDO $db, string $table, int $userId): array
    {
        try {
            // Sanitize table name (only alphanumeric and underscores)
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
                return [];
            }
            
            $stmt = $db->prepare("SELECT * FROM {$table} WHERE user_id = :uid ORDER BY id");
            $stmt->execute(['uid' => $userId]);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\PDOException $e) {
            // Table may not exist - that's okay
            $msg = strtolower($e->getMessage());
            if (strpos($msg, 'no such table') === false && 
                strpos($msg, "doesn't exist") === false &&
                strpos($msg, 'does not exist') === false) {
                error_log("DataExport: Failed to export {$table} - " . $e->getMessage());
            }
            return [];
        }
    }

    /**
     * Export vehicle data with related records.
     */
    private static function exportVehicles(\PDO $db, int $userId): array
    {
        $vehicles = self::exportTable($db, 'vehicles', $userId);
        
        foreach ($vehicles as &$vehicle) {
            $vehicleId = $vehicle['id'] ?? null;
            if ($vehicleId) {
                $vehicle['maintenance'] = self::exportVehicleRelated($db, 'vehicle_maintenance', $userId, $vehicleId);
                $vehicle['documents'] = self::exportVehicleRelated($db, 'vehicle_documents', $userId, $vehicleId);
                $vehicle['events'] = self::exportVehicleRelated($db, 'vehicle_events', $userId, $vehicleId);
                $vehicle['parts'] = self::exportVehicleRelated($db, 'vehicle_parts', $userId, $vehicleId);
            }
        }
        
        return $vehicles;
    }

    /**
     * Export vehicle-related table with vehicle_id.
     */
    private static function exportVehicleRelated(\PDO $db, string $table, int $userId, int $vehicleId): array
    {
        try {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
                return [];
            }
            
            $stmt = $db->prepare("SELECT * FROM {$table} WHERE user_id = :uid AND vehicle_id = :vid ORDER BY id");
            $stmt->execute(['uid' => $userId, 'vid' => $vehicleId]);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\PDOException $e) {
            return [];
        }
    }

    /**
     * Export vacation data with related records.
     */
    private static function exportVacations(\PDO $db, int $userId): array
    {
        $vacations = self::exportTable($db, 'vacations', $userId);
        
        foreach ($vacations as &$vacation) {
            $vacationId = $vacation['id'] ?? null;
            if ($vacationId) {
                $vacation['checklist_items'] = self::exportVacationRelated($db, 'vacation_checklist_items', $userId, $vacationId);
                $vacation['notes'] = self::exportVacationRelated($db, 'vacation_notes', $userId, $vacationId);
            }
        }
        
        return $vacations;
    }

    /**
     * Export vacation-related table with vacation_id.
     */
    private static function exportVacationRelated(\PDO $db, string $table, int $userId, int $vacationId): array
    {
        try {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
                return [];
            }
            
            $stmt = $db->prepare("SELECT * FROM {$table} WHERE user_id = :uid AND vacation_id = :vid ORDER BY id");
            $stmt->execute(['uid' => $userId, 'vid' => $vacationId]);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\PDOException $e) {
            return [];
        }
    }

    /**
     * Export all finance-related data.
     */
    private static function exportFinance(\PDO $db, int $userId): array
    {
        return [
            'transactions' => self::exportTable($db, 'transactions', $userId),
            'bills' => self::exportTable($db, 'finance_bills', $userId),
            'income' => self::exportTable($db, 'finance_income', $userId),
            'budgets' => self::exportTable($db, 'finance_budgets', $userId),
            'assets' => self::exportTable($db, 'finance_assets', $userId),
            'savings' => self::exportTable($db, 'finance_savings', $userId),
            'debts' => self::exportTable($db, 'finance_debts', $userId),
            'diary' => self::exportTable($db, 'finance_diary', $userId),
            'reflections' => self::exportTable($db, 'finance_reflections', $userId),
        ];
    }

    /**
     * Export buzz requests (both sent and received).
     */
    private static function exportBuzzRequests(\PDO $db, int $userId): array
    {
        try {
            $stmt = $db->prepare("SELECT * FROM buzz_requests WHERE from_user_id = :uid1 OR to_user_id = :uid2 ORDER BY id");
            $stmt->execute(['uid1' => $userId, 'uid2' => $userId]);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\PDOException $e) {
            return [];
        }
    }

    /**
     * Generate and return JSON export as a downloadable response.
     *
     * @param int $userId User ID to export
     * @return void Sends headers and outputs JSON
     */
    public static function downloadAsJson(int $userId): void
    {
        $data = self::exportUserData($userId);
        
        $filename = 'routina-data-export-' . date('Y-m-d-His') . '.json';
        
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Generate an encrypted export file with a recovery key.
     *
     * @param int $userId User ID to export
     * @return array{key: string, data: string, filename: string} Recovery key and encrypted data
     */
    public static function exportEncrypted(int $userId): array
    {
        $data = self::exportUserData($userId);
        
        // Add restore metadata
        $data['restore_info'] = [
            'can_restore' => true,
            'format_version' => '2.0',
            'encrypted' => true,
            'modules_available' => array_keys(array_filter([
                'profile' => !empty($data['profile']),
                'journal_entries' => !empty($data['journal_entries']),
                'calendar_events' => !empty($data['calendar_events']),
                'family_members' => !empty($data['family_members']),
                'vehicles' => !empty($data['vehicles']),
                'vacations' => !empty($data['vacations']),
                'finance' => !empty($data['finance']),
                'health' => !empty($data['health']),
                'home_tasks' => !empty($data['home_tasks']),
                'buzz_requests' => !empty($data['buzz_requests']),
            ])),
        ];
        
        // Generate a strong recovery key
        $recoveryKey = self::generateRecoveryKey();
        
        // Encrypt the data
        $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $encryptedData = self::encrypt($jsonData, $recoveryKey);
        
        $filename = 'routina-backup-' . date('Y-m-d-His') . '.rtnbak';
        
        return [
            'key' => $recoveryKey,
            'data' => $encryptedData,
            'filename' => $filename
        ];
    }

    /**
     * Download encrypted export file.
     *
     * @param int $userId User ID to export
     * @return string The recovery key (display to user before download)
     */
    public static function downloadEncrypted(int $userId): string
    {
        $export = self::exportEncrypted($userId);
        
        // Store key in session for display
        $_SESSION['last_export_key'] = $export['key'];
        
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $export['filename'] . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo $export['data'];
        exit;
    }

    /**
     * Generate a human-readable recovery key.
     *
     * @return string 24-character recovery key in format XXXX-XXXX-XXXX-XXXX-XXXX-XXXX
     */
    private static function generateRecoveryKey(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Removed confusing chars: I, O, 0, 1
        $key = '';
        for ($i = 0; $i < 24; $i++) {
            $key .= $chars[random_int(0, strlen($chars) - 1)];
        }
        // Format as XXXX-XXXX-XXXX-XXXX-XXXX-XXXX
        return implode('-', str_split($key, 4));
    }

    /**
     * Encrypt data using AES-256-GCM.
     *
     * @param string $data Data to encrypt
     * @param string $key Recovery key
     * @return string Encrypted data (base64 encoded with IV prepended)
     */
    private static function encrypt(string $data, string $key): string
    {
        // Derive encryption key from recovery key using PBKDF2
        $salt = random_bytes(16);
        $encryptionKey = hash_pbkdf2('sha256', $key, $salt, 100000, 32, true);
        
        // Generate IV
        $iv = random_bytes(12); // GCM uses 12-byte IV
        
        // Encrypt
        $tag = '';
        $ciphertext = openssl_encrypt($data, 'aes-256-gcm', $encryptionKey, OPENSSL_RAW_DATA, $iv, $tag);
        
        if ($ciphertext === false) {
            throw new \RuntimeException('Encryption failed');
        }
        
        // Combine: version(1) + salt(16) + iv(12) + tag(16) + ciphertext
        $combined = chr(1) . $salt . $iv . $tag . $ciphertext;
        
        return base64_encode($combined);
    }

    /**
     * Decrypt data using the recovery key.
     *
     * @param string $encryptedData Base64-encoded encrypted data
     * @param string $key Recovery key
     * @return string|null Decrypted data or null if decryption fails
     */
    public static function decrypt(string $encryptedData, string $key): ?string
    {
        $combined = base64_decode($encryptedData, true);
        if ($combined === false || strlen($combined) < 46) { // 1 + 16 + 12 + 16 + 1 minimum
            return null;
        }
        
        // Extract components
        $version = ord($combined[0]);
        if ($version !== 1) {
            return null; // Unknown version
        }
        
        $salt = substr($combined, 1, 16);
        $iv = substr($combined, 17, 12);
        $tag = substr($combined, 29, 16);
        $ciphertext = substr($combined, 45);
        
        // Derive key
        $encryptionKey = hash_pbkdf2('sha256', $key, $salt, 100000, 32, true);
        
        // Decrypt
        $decrypted = openssl_decrypt($ciphertext, 'aes-256-gcm', $encryptionKey, OPENSSL_RAW_DATA, $iv, $tag);
        
        return $decrypted !== false ? $decrypted : null;
    }

    /**
     * Parse an encrypted backup file and return available modules.
     *
     * @param string $encryptedData The encrypted backup data
     * @param string $key Recovery key
     * @return array|null Parsed data with module information, or null if invalid
     */
    public static function parseBackup(string $encryptedData, string $key): ?array
    {
        $decrypted = self::decrypt($encryptedData, $key);
        if ($decrypted === null) {
            return null;
        }
        
        $data = json_decode($decrypted, true);
        if (!is_array($data) || empty($data['export_info'])) {
            return null;
        }
        
        return $data;
    }
}
