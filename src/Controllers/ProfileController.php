<?php

namespace Routina\Controllers;

use Routina\Models\Family;
use Routina\Models\User;
use Routina\Services\CurrencyService;
use Routina\Services\HolidayService;

class ProfileController {
    private function resolveAvatarPath($avatarUrl): ?string
    {
        if (!is_string($avatarUrl) || $avatarUrl === '') {
            return null;
        }
        if (!str_starts_with($avatarUrl, '/uploads/avatars/')) {
            return null;
        }
        if (strpos($avatarUrl, '..') !== false || strpos($avatarUrl, '\\') !== false) {
            return null;
        }
        $file = substr($avatarUrl, strlen('/uploads/avatars/'));
        if ($file === '' || basename($file) !== $file) {
            return null;
        }
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $file)) {
            return null;
        }
        $baseDir = realpath(__DIR__ . '/../../public/uploads/avatars');
        if ($baseDir === false) {
            return null;
        }
        $path = $baseDir . DIRECTORY_SEPARATOR . $file;
        if (strpos($path, $baseDir . DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }
        return $path;
    }

    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }

        $userId = $_SESSION['user_id'];
        $user = User::find($userId);

        if (!$user) {
            // Session may be stale (user deleted). Force re-auth.
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            header('Location: /login');
            exit;
        }

        $activeSection = $_GET['section'] ?? 'profile';
        if (!in_array($activeSection, ['profile', 'avatar'], true)) {
            $activeSection = 'profile';
        }

        $mode = $_GET['mode'] ?? 'view';
        if (!in_array($mode, ['view', 'edit'], true)) {
            $mode = 'view';
        }
        
        $partner = null;
        if (!empty($user->partner_member_id)) {
            $partner = Family::findByIdForUser((int)$user->id, (int)$user->partner_member_id);
        }

        $familyMembers = Family::getAll((int)$user->id);
        $linkedFamily = [];
        if (!empty($user->email)) {
            $rawLinked = Family::findLinkedToEmail($user->email);
            foreach ($rawLinked as $lf) {
                $ownerUser = User::find((int)($lf['owner_user_id'] ?? 0));
                if ($ownerUser) {
                    $linkedFamily[] = [
                        'owner_name' => $ownerUser->display_name,
                        'owner_email' => $ownerUser->email,
                        'owner_dob' => $ownerUser->dob,
                        'relation' => $lf['relation'],
                        'birthdate' => $ownerUser->dob,
                    ];
                }
            }
        }

        $currencyOptions = CurrencyService::all();
        $currentCurrencyCode = CurrencyService::normalizeCode($user->currency ?? 'USD');
        if ($currentCurrencyCode !== '' && !isset($currencyOptions[$currentCurrencyCode])) {
            // Preserve previously saved codes even if not in the curated list.
            $currencyOptions[$currentCurrencyCode] = $currentCurrencyCode;
            ksort($currencyOptions);
        }

        // Sort for display: spouse/partner first, then children, then others.
        $rank = function ($rel) {
            $r = strtolower(trim((string)$rel));
            if (in_array($r, ['spouse', 'wife', 'husband', 'boyfriend', 'girlfriend'], true)) return 0;
            if (in_array($r, ['child', 'son', 'daughter'], true)) return 1;
            if (in_array($r, ['mother', 'father', 'parent'], true)) return 2;
            return 3;
        };
        usort($familyMembers, function ($a, $b) use ($rank) {
            $ra = $rank($a['relation'] ?? '');
            $rb = $rank($b['relation'] ?? '');
            if ($ra !== $rb) return $ra <=> $rb;
            return strcmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
        });

        $model = (object)[
            'ActiveSection' => $activeSection,
            'Mode' => $mode,
            'Input' => [
                'Email' => $user->email,
                'DisplayName' => $user->display_name,
                'JobTitle' => $user->job_title,
                'Headline' => $user->headline,
                'Phone' => $user->phone,
                'Address' => $user->address,
                'Bio' => $user->bio,
                'LinkedIn' => $user->linkedin,
                'Instagram' => $user->instagram,
                'Twitter' => $user->twitter,
                'Website' => $user->website,
                'Dob' => $user->dob,
                'Gender' => $user->gender,
                'CountryOfOrigin' => $user->country_of_origin,
                'CurrentLocation' => $user->current_location,
                'HolidayCountry' => $user->holiday_country,
                'PreferredCurrencyCode' => $user->currency,
                'PreferredCurrencyLabel' => CurrencyService::labelFor($user->currency ?? 'USD'),
                'SpouseCount' => $user->spouse_count,

                'RelationshipStatus' => $user->relationship_status ?? 'single',
                'FamilyRelation' => $user->family_relation,
                'PartnerType' => (is_array($partner) ? ($partner['relation'] ?? '') : ''),
                'PartnerName' => (is_array($partner) ? ($partner['name'] ?? '') : ''),
                'PartnerDob' => (is_array($partner) ? ($partner['birthdate'] ?? '') : ''),
                'PartnerGender' => (is_array($partner) ? ($partner['gender'] ?? '') : ''),
                'PartnerEmail' => (is_array($partner) ? ($partner['email'] ?? '') : ''),
                'PartnerPhone' => (is_array($partner) ? ($partner['phone'] ?? '') : ''),
                'PartnerNoEmail' => (is_array($partner) ? (!empty($partner['no_email']) ? 1 : 0) : 0)
                ,'ShareProfilePublicly' => $user->share_profile_publicly ? 1 : 0
            ],
            'Avatar' => (object)[
                'HasImage' => !empty($user->avatar_image_url) || !empty($user->avatar_preset_key),
                'ImageUrl' => $user->avatar_image_url, 
                'UpdatedUtc' => null,
                'HasCustomAsset' => !empty($user->avatar_image_url), 
                'PresetKey' => $user->avatar_preset_key
            ],
             'AvatarPresets' => [
                 'lavender' => 'Lavender',
                 'sage' => 'Sage',
                 'teal' => 'Teal',
                 'coral' => 'Coral'
             ],
             'RelationshipOptions' => [
                 'single' => 'Single',
                 'in_relationship' => 'In a relationship',
                 'married' => 'Married'
             ],
            'CurrencyOptions' => $currencyOptions,
            'HolidayCountryOptions' => HolidayService::commonCountries(),
             'StatusMessage' => $_SESSION['flash_message'] ?? null,
             'UserId' => $user->id,
             'LoggedSpouseCount' => $user->spouse_count,
            'ChildMembers' => [],
            'FamilyMembers' => $familyMembers,
            'LinkedFamily' => $linkedFamily
        ];
        
        unset($_SESSION['flash_message']);

        view('account/profile', ['Model' => $model]);
    }

    public function update() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $user = User::find($userId);
        
        if (!$user) {
             header('Location: /');
             exit;
        }

        $section = $_GET['section'] ?? 'profile';
        if (!in_array($section, ['profile', 'avatar'], true)) {
            $section = 'profile';
        }

        if ($section === 'profile') {
            $user->display_name = $_POST['DisplayName'] ?? $user->display_name;
            $user->job_title = $_POST['JobTitle'] ?? $user->job_title;
            $user->headline = $_POST['Headline'] ?? $user->headline;
            $user->phone = $_POST['Phone'] ?? $user->phone;
            $user->address = $_POST['Address'] ?? $user->address;
            $user->bio = $_POST['Bio'] ?? $user->bio;
            $user->linkedin = $_POST['LinkedIn'] ?? $user->linkedin;
            $user->instagram = $_POST['Instagram'] ?? $user->instagram;
            $user->twitter = $_POST['Twitter'] ?? $user->twitter;
            $user->website = $_POST['Website'] ?? $user->website;
            $user->dob = $_POST['Dob'] ?? $user->dob;
            $user->gender = $_POST['Gender'] ?? $user->gender;
            $user->country_of_origin = $_POST['CountryOfOrigin'] ?? $user->country_of_origin;
            $user->current_location = $_POST['CurrentLocation'] ?? $user->current_location;
            $holidayCountryCustom = strtoupper(trim((string)($_POST['HolidayCountryCustom'] ?? '')));
            $holidayCountrySelect = strtoupper(trim((string)($_POST['HolidayCountry'] ?? '')));
            $holidayCountry = $holidayCountryCustom !== '' ? $holidayCountryCustom : $holidayCountrySelect;
            if ($holidayCountry !== '' && preg_match('/^[A-Z]{2}$/', $holidayCountry)) {
                $user->holiday_country = $holidayCountry;
            } elseif ($holidayCountry === '') {
                $user->holiday_country = null;
            }

            $postedCurrencyCustom = trim((string)($_POST['PreferredCurrencyCodeCustom'] ?? ''));
            $postedCurrencySelect = trim((string)($_POST['PreferredCurrencyCode'] ?? ''));
            $postedCurrency = ($postedCurrencyCustom !== '') ? $postedCurrencyCustom : $postedCurrencySelect;

            if ($postedCurrency !== '') {
                $normalized = CurrencyService::normalizeCode($postedCurrency);
                // Accept any 3-letter code (covers edge/legacy/special currencies).
                if (CurrencyService::isValidCode($normalized)) {
                    $user->currency = $normalized;
                }
            }
            $spouseCount = (int)($_POST['SpouseCount'] ?? $user->spouse_count);
            $user->spouse_count = max(0, min(10, $spouseCount));

            $relationshipStatus = trim((string)($_POST['RelationshipStatus'] ?? ($user->relationship_status ?? 'single')));
            if (!in_array($relationshipStatus, ['single', 'in_relationship', 'married'], true)) {
                $relationshipStatus = 'single';
            }

            $partnerType = trim((string)($_POST['PartnerType'] ?? ''));
            $partnerName = trim((string)($_POST['PartnerName'] ?? ''));
            $partnerDob = trim((string)($_POST['PartnerDob'] ?? ''));
            $partnerGender = trim((string)($_POST['PartnerGender'] ?? ''));
            $partnerPhone = trim((string)($_POST['PartnerPhone'] ?? ''));
            $partnerNoEmail = !empty($_POST['PartnerNoEmail']) ? 1 : 0;
            $partnerEmail = isset($_POST['PartnerEmail']) ? trim((string)$_POST['PartnerEmail']) : '';

            $user->relationship_status = $relationshipStatus;
            $user->share_profile_publicly = !empty($_POST['ShareProfilePublicly']) ? true : false;

            $profileErrors = [];
            if (in_array($relationshipStatus, ['in_relationship', 'married'], true)) {
                if ($relationshipStatus === 'married') {
                    $partnerType = 'Spouse';
                } else {
                    if (!in_array($partnerType, ['Boyfriend', 'Girlfriend'], true)) {
                        $partnerType = '';
                    }
                }

                if ($partnerName === '') {
                    $profileErrors[] = 'Partner name is required.';
                }
                if ($partnerPhone === '') {
                    $profileErrors[] = 'Partner contact number is required.';
                }
                if (!$partnerNoEmail && $partnerEmail === '') {
                    $profileErrors[] = 'Partner email is required (or tick "No email available").';
                }

                if ($relationshipStatus === 'in_relationship' && $partnerType === '') {
                    $profileErrors[] = 'Please select girlfriend/boyfriend.';
                }
            }

            if (!empty($profileErrors)) {
                $_SESSION['flash_message'] = implode(' ', $profileErrors);
                $mode = $_GET['mode'] ?? 'view';
                if (!in_array($mode, ['view', 'edit'], true)) {
                    $mode = 'view';
                }
                header('Location: /profile?section=profile&mode=' . $mode);
                exit;
            }

            // Auto-populate partner into family tree.
            if (in_array($relationshipStatus, ['in_relationship', 'married'], true)) {
                $partnerPayload = [
                    'name' => $partnerName,
                    'relation' => $partnerType,
                    'birthdate' => $partnerDob,
                    'gender' => $partnerGender,
                    'side_of_family' => 'Partner',
                    'email' => $partnerEmail,
                    'phone' => $partnerPhone,
                    'no_email' => $partnerNoEmail
                ];

                $existingId = (int)($user->partner_member_id ?? 0);
                if ($existingId > 0 && Family::findByIdForUser($userId, $existingId)) {
                    Family::updateByIdForUser($userId, $existingId, $partnerPayload);
                } else {
                    $newId = Family::createExtended($userId, $partnerPayload);
                    if ($newId) {
                        $user->partner_member_id = (int)$newId;
                    }
                }
            } else {
                // Keep old member (if any) but stop auto-syncing.
                $user->partner_member_id = null;
            }

            $user->save();

            // Sync session for layout
            if (isset($_SESSION['user_data'])) {
                $_SESSION['user_data']['name'] = $user->display_name;
            }

            // Propagate profile fields to any linked family member entries in other users' trees
            try {
                Family::updateLinkedRecordsForUser((int)$user->id, [
                    'display_name' => $user->display_name,
                    'dob' => $user->dob,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'gender' => $user->gender
                ]);
            } catch (\Throwable $e) {
                // ignore propagation errors
            }

            $_SESSION['flash_message'] = "Profile updated successfully!";
        } elseif ($section === 'avatar') {
            
            // 1. Preset Selection
            if (!empty($_POST['AvatarPresetKey'])) {
                 $user->avatar_preset_key = $_POST['AvatarPresetKey'];
                 // Clear custom if preset selected (and remove previous custom file if any)
                 $oldPath = $this->resolveAvatarPath($user->avatar_image_url);
                 if ($oldPath && is_file($oldPath)) {
                     @unlink($oldPath);
                 }
                 $user->avatar_image_url = null;
            }

            // 2. File Upload
            if (isset($_FILES['AvatarFile']) && $_FILES['AvatarFile']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../../public/uploads/avatars/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

                // Basic size limit (2MB)
                $maxBytes = 2 * 1024 * 1024;
                $size = (int)($_FILES['AvatarFile']['size'] ?? 0);
                if ($size <= 0 || $size > $maxBytes) {
                    $_SESSION['flash_message'] = 'Avatar file must be under 2MB.';
                    $mode = $_GET['mode'] ?? 'view';
                    if (!in_array($mode, ['view', 'edit'], true)) {
                        $mode = 'view';
                    }
                    header('Location: /profile?section=avatar&mode=' . $mode);
                    exit;
                }
                
                $ext = pathinfo($_FILES['AvatarFile']['name'], PATHINFO_EXTENSION);
                // Basic validation
                if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    // Validate that the uploaded file is actually an image
                    $tmp = $_FILES['AvatarFile']['tmp_name'] ?? '';
                    $isImage = false;
                    if (is_string($tmp) && $tmp !== '' && is_file($tmp)) {
                        if (function_exists('exif_imagetype')) {
                            $isImage = exif_imagetype($tmp) !== false;
                        } else {
                            $info = @getimagesize($tmp);
                            $isImage = is_array($info);
                        }
                    }

                    if (!$isImage) {
                        $_SESSION['flash_message'] = 'Invalid image file.';
                        $mode = $_GET['mode'] ?? 'view';
                        if (!in_array($mode, ['view', 'edit'], true)) {
                            $mode = 'view';
                        }
                        header('Location: /profile?section=avatar&mode=' . $mode);
                        exit;
                    }

                    $fileName = 'user_' . $userId . '_' . time() . '.' . $ext;
                    $destPath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['AvatarFile']['tmp_name'], $destPath)) {
                        // Remove previous custom avatar file if any
                        $oldPath = $this->resolveAvatarPath($user->avatar_image_url);
                        if ($oldPath && is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                        $user->avatar_image_url = '/uploads/avatars/' . $fileName;
                        $user->avatar_preset_key = null; 
                    }
                }
            }
            
            // 3. Delete/Remove
            if (!empty($_POST['DeleteAvatar'])) {
                $oldPath = $this->resolveAvatarPath($user->avatar_image_url);
                if ($oldPath && is_file($oldPath)) {
                    @unlink($oldPath);
                }
                $user->avatar_image_url = null;
                $user->avatar_preset_key = null;
            }

            $user->save();
            $_SESSION['flash_message'] = "Avatar updated successfully!";
        }

        $mode = $_GET['mode'] ?? 'view';
        if (!in_array($mode, ['view', 'edit'], true)) {
            $mode = 'view';
        }
        header('Location: /profile?section=' . $section . '&mode=' . $mode);
        exit;
    }

    /**
     * MFA Settings - Setup or disable two-factor authentication
     */
    public function mfaSettings() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $action = $_GET['action'] ?? 'view';
        
        $mfaStatus = \Routina\Services\AuthService::getMfaStatus($userId);

        // Handle disable action
        if ($action === 'disable') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $password = $_POST['password'] ?? '';
                
                // Verify current password
                $db = \Routina\Config\Database::getConnection();
                $stmt = $db->prepare("SELECT password FROM users WHERE id = :id");
                $stmt->execute(['id' => $userId]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    \Routina\Services\AuthService::disableMfa($userId);
                    $_SESSION['flash_message'] = 'Two-factor authentication has been disabled.';
                    header('Location: /profile');
                    exit;
                }
                
                view('account/mfa_disable', ['error' => 'Incorrect password']);
                return;
            }
            
            view('account/mfa_disable');
            return;
        }

        // Handle setup action
        if ($action === 'setup') {
            // Generate new secret if not in session
            if (empty($_SESSION['mfa_setup_secret'])) {
                $_SESSION['mfa_setup_secret'] = \Routina\Services\AuthService::generateMfaSecret();
            }
            $secret = $_SESSION['mfa_setup_secret'];

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $code = $_POST['code'] ?? '';
                
                if (\Routina\Services\AuthService::verifyTotpCode($secret, $code)) {
                    \Routina\Services\AuthService::enableMfa($userId, $secret);
                    unset($_SESSION['mfa_setup_secret']);
                    $_SESSION['flash_message'] = 'Two-factor authentication is now enabled!';
                    header('Location: /profile');
                    exit;
                }
                
                view('account/mfa_setup', [
                    'secret' => $secret,
                    'error' => 'Invalid verification code. Please try again.'
                ]);
                return;
            }

            view('account/mfa_setup', ['secret' => $secret]);
            return;
        }

        // Default: redirect to profile
        header('Location: /profile');
        exit;
    }

    /**
     * Delete user account - shows confirmation page and handles deletion
     */
    public function deleteAccount() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $db = \Routina\Config\Database::getConnection();
        
        // Get user info for display (backward compatible with older DB schemas)
        try {
            $stmt = $db->prepare("SELECT routina_id, email, display_name FROM users WHERE id = :id");
            $stmt->execute(['id' => $userId]);
            $user = $stmt->fetch();
        } catch (\PDOException $e) {
            $msg = strtolower($e->getMessage());
            if (strpos($msg, 'unknown column') !== false || strpos($msg, 'no such column') !== false || strpos($msg, 'does not exist') !== false) {
                $stmt = $db->prepare("SELECT email, display_name FROM users WHERE id = :id");
                $stmt->execute(['id' => $userId]);
                $user = $stmt->fetch();
                if (is_array($user)) {
                    $user['routina_id'] = null;
                }
            } else {
                throw $e;
            }
        }
        
        if (!$user) {
            header('Location: /login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Rate limiting: max 5 deletion attempts per hour
            $rateLimitKey = 'delete_attempt_' . $userId;
            $maxAttempts = 5;
            $windowSeconds = 3600; // 1 hour
            
            if (!isset($_SESSION[$rateLimitKey])) {
                $_SESSION[$rateLimitKey] = ['count' => 0, 'window_start' => time()];
            }
            
            $rateData = &$_SESSION[$rateLimitKey];
            if (time() - $rateData['window_start'] > $windowSeconds) {
                // Reset window
                $rateData = ['count' => 0, 'window_start' => time()];
            }
            
            if ($rateData['count'] >= $maxAttempts) {
                $remainingMinutes = (int)ceil(($windowSeconds - (time() - $rateData['window_start'])) / 60);
                view('account/delete_account', [
                    'user' => $user,
                    'error' => "Too many deletion attempts. Please wait {$remainingMinutes} minutes before trying again."
                ]);
                return;
            }
            
            $rateData['count']++;
            
            $confirmText = trim($_POST['confirm_text'] ?? '');
            $password = $_POST['password'] ?? '';
            
            $expectedConfirm = 'DELETE MY ACCOUNT';
            
            // Validate confirmation text
            if (strtoupper($confirmText) !== $expectedConfirm) {
                view('account/delete_account', [
                    'user' => $user,
                    'error' => 'Please type "DELETE MY ACCOUNT" exactly to confirm.'
                ]);
                return;
            }
            
            // Check if user has a password (not just Google OAuth)
            try {
                $stmt = $db->prepare("SELECT password, google_id FROM users WHERE id = :id");
                $stmt->execute(['id' => $userId]);
                $userData = $stmt->fetch();
            } catch (\PDOException $e) {
                $msg = strtolower($e->getMessage());
                if (strpos($msg, 'unknown column') !== false || strpos($msg, 'no such column') !== false || strpos($msg, 'does not exist') !== false) {
                    $stmt = $db->prepare("SELECT password FROM users WHERE id = :id");
                    $stmt->execute(['id' => $userId]);
                    $userData = $stmt->fetch();
                    if (is_array($userData)) {
                        $userData['google_id'] = null;
                    }
                } else {
                    throw $e;
                }
            }
            
            // If user has a password, verify it
            if (!empty($userData['password'])) {
                if (!password_verify($password, $userData['password'])) {
                    view('account/delete_account', [
                        'user' => $user,
                        'error' => 'Incorrect password. Please try again.'
                    ]);
                    return;
                }
            }
            
            // Try grace period deletion first
            $scheduleResult = User::scheduleDeletion($userId, 30);
            
            if ($scheduleResult['success']) {
                // Send email notification
                $userEmail = $user['email'] ?? '';
                // Sanitize display name to prevent email header/content injection
                $displayName = \Routina\Services\EmailService::sanitizeDisplayName(
                    $user['display_name'] ?? $user['routina_id'] ?? 'User'
                );
                $deletionDate = date('F j, Y \a\t g:i A', strtotime($scheduleResult['deletion_date']));
                
                if ($userEmail) {
                    \Routina\Services\EmailService::sendAccountDeletionScheduled(
                        $userEmail,
                        $displayName,
                        $deletionDate,
                        $scheduleResult['token']
                    );
                }
                
                // Clear session
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
                }
                session_destroy();
                
                // Redirect to goodbye page with grace period info
                header('Location: /account-deleted?scheduled=1&date=' . urlencode($deletionDate));
                exit;
            }
            
            // Fall back to immediate deletion if schema doesn't support grace period
            if ($scheduleResult['error'] === 'SCHEMA_FALLBACK') {
                $deleteError = null;
                $deleted = User::deleteAccount($userId, $deleteError);
                
                if ($deleted) {
                    // Send final deletion email
                    $userEmail = $user['email'] ?? '';
                    // Sanitize display name to prevent email header/content injection
                    $displayName = \Routina\Services\EmailService::sanitizeDisplayName(
                        $user['display_name'] ?? 'User'
                    );
                    if ($userEmail) {
                        \Routina\Services\EmailService::sendAccountDeleted($userEmail, $displayName);
                    }
                    
                    // Clear session
                    $_SESSION = [];
                    if (ini_get('session.use_cookies')) {
                        $params = session_get_cookie_params();
                        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
                    }
                    session_destroy();
                    
                    header('Location: /account-deleted');
                    exit;
                } else {
                    $ref = bin2hex(random_bytes(4));
                    $safeDetail = is_string($deleteError) && $deleteError !== '' ? $deleteError : 'unknown';
                    error_log("Account deletion failed for user {$userId} [ref={$ref}]: {$safeDetail}");

                    view('account/delete_account', [
                        'user' => $user,
                        'error' => 'Failed to delete account. Please try again. If this keeps happening, contact support with reference: ' . $ref
                    ]);
                    return;
                }
            }
            
            // Schedule failed for other reason
            $ref = bin2hex(random_bytes(4));
            error_log("Account deletion scheduling failed for user {$userId} [ref={$ref}]: " . ($scheduleResult['error'] ?? 'unknown'));
            
            view('account/delete_account', [
                'user' => $user,
                'error' => 'Failed to schedule account deletion. Please try again. Reference: ' . $ref
            ]);
            return;
        }

        view('account/delete_account', ['user' => $user]);
    }

    /**
     * Export user data as JSON download (GDPR compliance).
     */
    public function exportData()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        \Routina\Services\DataExportService::downloadAsJson($userId);
    }

    /**
     * Cancel scheduled account deletion and restore the account.
     */
    public function cancelDeletion()
    {
        $token = $_GET['token'] ?? '';
        
        if (empty($token)) {
            view('account/account_deleted', [
                'error' => 'Invalid or missing cancellation token.',
                'restored' => false
            ]);
            return;
        }
        
        $result = User::cancelDeletion($token);
        
        if ($result['success']) {
            // Send restoration confirmation email
            $email = $result['email'] ?? '';
            // Sanitize display name to prevent email header/content injection
            $displayName = \Routina\Services\EmailService::sanitizeDisplayName(
                $result['display_name'] ?? 'User'
            );
            
            if ($email) {
                \Routina\Services\EmailService::sendAccountRestored($email, $displayName);
            }
            
            view('account/account_deleted', [
                'restored' => true,
                'display_name' => $displayName
            ]);
        } else {
            view('account/account_deleted', [
                'error' => $result['error'] ?? 'Failed to restore account. The link may have expired.',
                'restored' => false
            ]);
        }
    }

    /**
     * Download encrypted backup with recovery key.
     */
    public function downloadEncryptedBackup()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }
        
        $userId = (int)$_SESSION['user_id'];
        
        // Generate encrypted export
        $export = \Routina\Services\DataExportService::exportEncrypted($userId);
        
        // Store key in session for the confirmation page
        $_SESSION['backup_recovery_key'] = $export['key'];
        $_SESSION['backup_filename'] = $export['filename'];
        $_SESSION['backup_data'] = $export['data'];
        
        // Redirect to key display page
        header('Location: /profile/backup-key');
        exit;
    }

    /**
     * Show the recovery key and download link.
     */
    public function showBackupKey()
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['backup_recovery_key'])) {
            header('Location: /profile?section=profile&mode=edit');
            exit;
        }
        
        view('account/backup_key', [
            'recovery_key' => $_SESSION['backup_recovery_key'],
            'filename' => $_SESSION['backup_filename']
        ]);
    }

    /**
     * Actually download the encrypted backup file.
     */
    public function downloadBackupFile()
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['backup_data'])) {
            header('Location: /profile?section=profile&mode=edit');
            exit;
        }
        
        $filename = $_SESSION['backup_filename'] ?? 'routina-backup.rtnbak';
        $data = $_SESSION['backup_data'];
        
        // Clear from session after download
        unset($_SESSION['backup_recovery_key'], $_SESSION['backup_filename'], $_SESSION['backup_data']);
        
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($data));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        
        echo $data;
        exit;
    }

    /**
     * Show the data import page (upload backup file).
     */
    public function showImportPage()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }
        
        view('account/import_data', [
            'step' => 'upload'
        ]);
    }

    /**
     * Process uploaded backup file and show module selection.
     */
    public function processImportUpload()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }
        
        $recoveryKey = $_POST['recovery_key'] ?? '';
        
        // Check file upload
        if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
            view('account/import_data', [
                'step' => 'upload',
                'error' => 'Please select a valid backup file to upload.'
            ]);
            return;
        }
        
        $file = $_FILES['backup_file'];
        
        // Validate file size (max 10MB)
        if ($file['size'] > 10 * 1024 * 1024) {
            view('account/import_data', [
                'step' => 'upload',
                'error' => 'Backup file is too large. Maximum size is 10MB.'
            ]);
            return;
        }
        
        // Read file content
        $fileContent = file_get_contents($file['tmp_name']);
        if ($fileContent === false) {
            view('account/import_data', [
                'step' => 'upload',
                'error' => 'Failed to read backup file.'
            ]);
            return;
        }
        
        // Validate backup
        $validation = \Routina\Services\DataImportService::validateBackup($fileContent, $recoveryKey);
        
        if (!$validation['valid']) {
            view('account/import_data', [
                'step' => 'upload',
                'error' => $validation['error']
            ]);
            return;
        }
        
        // Store in session for next step
        $_SESSION['import_data'] = $validation['data'];
        $_SESSION['import_modules'] = $validation['modules'];
        
        // Get profile fields if available
        $profileFields = [];
        if (!empty($validation['data']['profile'])) {
            $profileFields = \Routina\Services\DataImportService::getProfileFields($validation['data']['profile']);
        }
        
        view('account/import_data', [
            'step' => 'select_modules',
            'modules' => $validation['modules'],
            'profile_fields' => $profileFields,
            'export_date' => $validation['data']['export_info']['exported_at'] ?? 'Unknown'
        ]);
    }

    /**
     * Execute the import with selected modules and fields.
     */
    public function executeImport()
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['import_data'])) {
            header('Location: /profile/import');
            exit;
        }
        
        $userId = (int)$_SESSION['user_id'];
        $backupData = $_SESSION['import_data'];
        $availableModules = $_SESSION['import_modules'] ?? [];
        
        // Get selected modules
        $selectedModules = $_POST['modules'] ?? [];
        if (!is_array($selectedModules)) {
            $selectedModules = [];
        }
        
        // Validate selected modules
        $selectedModules = array_filter($selectedModules, fn($m) => isset($availableModules[$m]));
        
        if (empty($selectedModules)) {
            $profileFields = [];
            if (!empty($backupData['profile'])) {
                $profileFields = \Routina\Services\DataImportService::getProfileFields($backupData['profile']);
            }
            
            view('account/import_data', [
                'step' => 'select_modules',
                'modules' => $availableModules,
                'profile_fields' => $profileFields,
                'export_date' => $backupData['export_info']['exported_at'] ?? 'Unknown',
                'error' => 'Please select at least one module to import.'
            ]);
            return;
        }
        
        // Get selected profile fields
        $selectedProfileFields = $_POST['profile_fields'] ?? [];
        if (!is_array($selectedProfileFields)) {
            $selectedProfileFields = [];
        }
        
        // Execute import
        $result = \Routina\Services\DataImportService::importData(
            $userId,
            $backupData,
            $selectedModules,
            $selectedProfileFields
        );
        
        // Clear session data
        unset($_SESSION['import_data'], $_SESSION['import_modules']);
        
        view('account/import_data', [
            'step' => 'complete',
            'success' => $result['success'],
            'imported' => $result['imported'],
            'errors' => $result['errors'],
            'modules' => $availableModules
        ]);
    }
}

