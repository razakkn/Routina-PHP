<?php

namespace Routina\Services;

use Routina\Config\Database;

/**
 * Service for importing user data from encrypted backup files.
 * Supports selective module and field restoration.
 */
class DataImportService
{
    /**
     * Validate a backup file and return available modules.
     *
     * @param string $fileContent Raw file content
     * @param string $recoveryKey Recovery key
     * @return array{valid: bool, error: ?string, data: ?array, modules: ?array}
     */
    public static function validateBackup(string $fileContent, string $recoveryKey): array
    {
        // Normalize the recovery key (remove spaces, make uppercase)
        $recoveryKey = strtoupper(str_replace([' ', "\t", "\n", "\r"], '', $recoveryKey));
        
        // Try to decrypt
        $data = DataExportService::parseBackup($fileContent, $recoveryKey);
        
        if ($data === null) {
            return [
                'valid' => false,
                'error' => 'Invalid recovery key or corrupted backup file',
                'data' => null,
                'modules' => null
            ];
        }
        
        // Check format version
        $version = $data['restore_info']['format_version'] ?? $data['export_info']['format_version'] ?? '1.0';
        if (version_compare($version, '1.0', '<')) {
            return [
                'valid' => false,
                'error' => 'Backup file format is too old and not supported',
                'data' => null,
                'modules' => null
            ];
        }
        
        // Build available modules list
        $modules = [];
        foreach (DataExportService::MODULES as $key => $label) {
            $hasData = false;
            if ($key === 'finance') {
                $hasData = !empty($data['finance']) && is_array($data['finance']) && 
                           array_filter($data['finance'], fn($v) => !empty($v));
            } else {
                $hasData = !empty($data[$key]);
            }
            
            if ($hasData) {
                $count = self::countModuleItems($data, $key);
                $modules[$key] = [
                    'label' => $label,
                    'count' => $count,
                    'available' => true
                ];
            }
        }
        
        return [
            'valid' => true,
            'error' => null,
            'data' => $data,
            'modules' => $modules
        ];
    }

    /**
     * Count items in a module for display.
     */
    private static function countModuleItems(array $data, string $module): int
    {
        switch ($module) {
            case 'profile':
                return 1;
            case 'finance':
                $count = 0;
                foreach ($data['finance'] ?? [] as $submodule) {
                    if (is_array($submodule)) {
                        $count += count($submodule);
                    }
                }
                return $count;
            default:
                return is_array($data[$module] ?? null) ? count($data[$module]) : 0;
        }
    }

    /**
     * Get importable profile fields from backup data.
     *
     * @param array $profileData Profile data from backup
     * @return array Field key => [label, value, can_import]
     */
    public static function getProfileFields(array $profileData): array
    {
        $fields = [];
        $skipFields = DataExportService::SKIP_FIELDS_ON_IMPORT['profile'] ?? [];
        $optionalFields = DataExportService::OPTIONAL_PROFILE_FIELDS;
        
        foreach ($optionalFields as $key => $label) {
            if (isset($profileData[$key]) && !in_array($key, $skipFields)) {
                $value = $profileData[$key];
                // Format value for display
                $displayValue = self::formatFieldValue($key, $value);
                
                $fields[$key] = [
                    'label' => $label,
                    'value' => $value,
                    'display' => $displayValue,
                    'can_import' => true
                ];
            }
        }
        
        return $fields;
    }

    /**
     * Format a field value for display.
     */
    private static function formatFieldValue(string $key, $value): string
    {
        if ($value === null || $value === '') {
            return '(empty)';
        }
        
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        
        if ($key === 'dob') {
            return date('M d, Y', strtotime($value));
        }
        
        if (strlen((string)$value) > 50) {
            return substr((string)$value, 0, 47) . '...';
        }
        
        return (string)$value;
    }

    /**
     * Import selected modules and fields into a user account.
     *
     * @param int $userId Target user ID
     * @param array $backupData Full backup data
     * @param array $selectedModules Module keys to import
     * @param array $selectedProfileFields Profile field keys to import (if profile selected)
     * @return array{success: bool, imported: array, errors: array}
     */
    public static function importData(
        int $userId,
        array $backupData,
        array $selectedModules,
        array $selectedProfileFields = []
    ): array {
        $db = Database::getConnection();
        $imported = [];
        $errors = [];
        
        try {
            $db->beginTransaction();
            
            foreach ($selectedModules as $module) {
                $result = match($module) {
                    'profile' => self::importProfile($db, $userId, $backupData['profile'] ?? [], $selectedProfileFields),
                    'journal_entries' => self::importSimpleTable($db, $userId, 'journal_entries', $backupData['journal_entries'] ?? []),
                    'calendar_events' => self::importSimpleTable($db, $userId, 'calendar_events', $backupData['calendar_events'] ?? []),
                    'family_members' => self::importFamilyMembers($db, $userId, $backupData['family_members'] ?? []),
                    'vehicles' => self::importVehicles($db, $userId, $backupData['vehicles'] ?? []),
                    'vacations' => self::importVacations($db, $userId, $backupData['vacations'] ?? []),
                    'finance' => self::importFinance($db, $userId, $backupData['finance'] ?? []),
                    'health' => self::importSimpleTable($db, $userId, 'health_entries', $backupData['health'] ?? []),
                    'home_tasks' => self::importSimpleTable($db, $userId, 'home_tasks', $backupData['home_tasks'] ?? []),
                    'buzz_requests' => ['count' => 0, 'error' => 'Buzz requests cannot be imported (requires other users)'],
                    default => ['count' => 0, 'error' => 'Unknown module']
                };
                
                if (!empty($result['error'])) {
                    $errors[$module] = $result['error'];
                } else {
                    $imported[$module] = $result['count'] ?? 0;
                }
            }
            
            $db->commit();
            
            return [
                'success' => empty($errors),
                'imported' => $imported,
                'errors' => $errors
            ];
            
        } catch (\PDOException $e) {
            $db->rollBack();
            error_log("DataImport failed: " . $e->getMessage());
            return [
                'success' => false,
                'imported' => $imported,
                'errors' => ['general' => 'Database error during import: ' . $e->getMessage()]
            ];
        }
    }

    /**
     * Import profile fields.
     */
    private static function importProfile(\PDO $db, int $userId, array $profileData, array $selectedFields): array
    {
        if (empty($selectedFields) || empty($profileData)) {
            return ['count' => 0];
        }
        
        $allowedFields = array_keys(DataExportService::OPTIONAL_PROFILE_FIELDS);
        $skipFields = DataExportService::SKIP_FIELDS_ON_IMPORT['profile'] ?? [];
        
        $updates = [];
        $params = ['uid' => $userId];
        
        foreach ($selectedFields as $field) {
            if (in_array($field, $allowedFields) && 
                !in_array($field, $skipFields) && 
                array_key_exists($field, $profileData)) {
                $updates[] = "$field = :$field";
                $params[$field] = $profileData[$field];
            }
        }
        
        if (empty($updates)) {
            return ['count' => 0];
        }
        
        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = :uid";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        return ['count' => count($updates)];
    }

    /**
     * Import data into a simple table.
     */
    private static function importSimpleTable(\PDO $db, int $userId, string $table, array $rows): array
    {
        if (empty($rows)) {
            return ['count' => 0];
        }
        
        // Validate table name
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
            return ['count' => 0, 'error' => 'Invalid table name'];
        }
        
        $count = 0;
        foreach ($rows as $row) {
            // Remove id and change user_id to current user
            unset($row['id']);
            $row['user_id'] = $userId;
            
            // Build insert query
            $columns = array_keys($row);
            $placeholders = array_map(fn($c) => ":$c", $columns);
            
            $sql = "INSERT INTO $table (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            
            try {
                $stmt = $db->prepare($sql);
                $stmt->execute($row);
                $count++;
            } catch (\PDOException $e) {
                // Skip rows that fail (might be schema mismatch)
                error_log("Import row failed for $table: " . $e->getMessage());
            }
        }
        
        return ['count' => $count];
    }

    /**
     * Import family members (without linking to other user accounts).
     */
    private static function importFamilyMembers(\PDO $db, int $userId, array $members): array
    {
        if (empty($members)) {
            return ['count' => 0];
        }
        
        $count = 0;
        foreach ($members as $member) {
            // Remove id, linked_user_id (can't link to old accounts)
            unset($member['id'], $member['linked_user_id']);
            $member['user_id'] = $userId;
            
            $columns = array_keys($member);
            $placeholders = array_map(fn($c) => ":$c", $columns);
            
            $sql = "INSERT INTO family_members (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            
            try {
                $stmt = $db->prepare($sql);
                $stmt->execute($member);
                $count++;
            } catch (\PDOException $e) {
                error_log("Import family member failed: " . $e->getMessage());
            }
        }
        
        return ['count' => $count];
    }

    /**
     * Import vehicles with related records.
     */
    private static function importVehicles(\PDO $db, int $userId, array $vehicles): array
    {
        if (empty($vehicles)) {
            return ['count' => 0];
        }
        
        $count = 0;
        foreach ($vehicles as $vehicle) {
            // Extract related data
            $maintenance = $vehicle['maintenance'] ?? [];
            $documents = $vehicle['documents'] ?? [];
            $events = $vehicle['events'] ?? [];
            $parts = $vehicle['parts'] ?? [];
            
            // Remove nested data and id
            unset($vehicle['id'], $vehicle['maintenance'], $vehicle['documents'], $vehicle['events'], $vehicle['parts']);
            $vehicle['user_id'] = $userId;
            
            $columns = array_keys($vehicle);
            $placeholders = array_map(fn($c) => ":$c", $columns);
            
            try {
                $sql = "INSERT INTO vehicles (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $db->prepare($sql);
                $stmt->execute($vehicle);
                $newVehicleId = (int)$db->lastInsertId();
                $count++;
                
                // Import related records
                self::importVehicleRelated($db, $userId, $newVehicleId, 'vehicle_maintenance', $maintenance);
                self::importVehicleRelated($db, $userId, $newVehicleId, 'vehicle_documents', $documents);
                self::importVehicleRelated($db, $userId, $newVehicleId, 'vehicle_events', $events);
                self::importVehicleRelated($db, $userId, $newVehicleId, 'vehicle_parts', $parts);
                
            } catch (\PDOException $e) {
                error_log("Import vehicle failed: " . $e->getMessage());
            }
        }
        
        return ['count' => $count];
    }

    /**
     * Import vehicle-related table records.
     */
    private static function importVehicleRelated(\PDO $db, int $userId, int $vehicleId, string $table, array $rows): void
    {
        if (empty($rows) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
            return;
        }
        
        foreach ($rows as $row) {
            unset($row['id']);
            $row['user_id'] = $userId;
            $row['vehicle_id'] = $vehicleId;
            
            $columns = array_keys($row);
            $placeholders = array_map(fn($c) => ":$c", $columns);
            
            try {
                $sql = "INSERT INTO $table (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $db->prepare($sql);
                $stmt->execute($row);
            } catch (\PDOException $e) {
                // Ignore failures
            }
        }
    }

    /**
     * Import vacations with related records.
     */
    private static function importVacations(\PDO $db, int $userId, array $vacations): array
    {
        if (empty($vacations)) {
            return ['count' => 0];
        }
        
        $count = 0;
        foreach ($vacations as $vacation) {
            $checklist = $vacation['checklist_items'] ?? [];
            $notes = $vacation['notes'] ?? [];
            
            unset($vacation['id'], $vacation['checklist_items'], $vacation['notes']);
            $vacation['user_id'] = $userId;
            
            $columns = array_keys($vacation);
            $placeholders = array_map(fn($c) => ":$c", $columns);
            
            try {
                $sql = "INSERT INTO vacations (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $db->prepare($sql);
                $stmt->execute($vacation);
                $newVacationId = (int)$db->lastInsertId();
                $count++;
                
                self::importVacationRelated($db, $userId, $newVacationId, 'vacation_checklist_items', $checklist);
                self::importVacationRelated($db, $userId, $newVacationId, 'vacation_notes', $notes);
                
            } catch (\PDOException $e) {
                error_log("Import vacation failed: " . $e->getMessage());
            }
        }
        
        return ['count' => $count];
    }

    /**
     * Import vacation-related table records.
     */
    private static function importVacationRelated(\PDO $db, int $userId, int $vacationId, string $table, array $rows): void
    {
        if (empty($rows) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
            return;
        }
        
        foreach ($rows as $row) {
            unset($row['id']);
            $row['user_id'] = $userId;
            $row['vacation_id'] = $vacationId;
            
            $columns = array_keys($row);
            $placeholders = array_map(fn($c) => ":$c", $columns);
            
            try {
                $sql = "INSERT INTO $table (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $db->prepare($sql);
                $stmt->execute($row);
            } catch (\PDOException $e) {
                // Ignore failures
            }
        }
    }

    /**
     * Import all finance-related data.
     */
    private static function importFinance(\PDO $db, int $userId, array $financeData): array
    {
        if (empty($financeData)) {
            return ['count' => 0];
        }
        
        $totalCount = 0;
        
        $tables = [
            'transactions' => 'transactions',
            'bills' => 'finance_bills',
            'income' => 'finance_income',
            'budgets' => 'finance_budgets',
            'assets' => 'finance_assets',
            'savings' => 'finance_savings',
            'debts' => 'finance_debts',
            'diary' => 'finance_diary',
            'reflections' => 'finance_reflections',
        ];
        
        foreach ($tables as $key => $table) {
            $rows = $financeData[$key] ?? [];
            if (!empty($rows)) {
                $result = self::importSimpleTable($db, $userId, $table, $rows);
                $totalCount += $result['count'] ?? 0;
            }
        }
        
        return ['count' => $totalCount];
    }
}
