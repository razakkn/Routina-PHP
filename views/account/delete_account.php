<?php ob_start(); ?>

<?php
    $viewUser = [];
    if (isset($user) && is_array($user)) {
        $viewUser = $user;
    } elseif (isset($Model) && is_array($Model) && isset($Model['user']) && is_array($Model['user'])) {
        $viewUser = $Model['user'];
    } elseif (isset($Model) && is_object($Model) && isset($Model->user) && is_array($Model->user)) {
        $viewUser = $Model->user;
    }

    $errorMsg = null;
    // Initialize variables that may not be set by the view caller
    $error = $error ?? null;
    $Model = $Model ?? null;
    // Check for error from view data (handles both direct $error and $Model['error'] patterns)
    if (is_string($error)) {
        $errorMsg = $error;
    } elseif (is_array($Model) && isset($Model['error']) && is_string($Model['error'])) {
        $errorMsg = $Model['error'];
    } elseif (is_object($Model) && isset($Model->error) && is_string($Model->error)) {
        $errorMsg = $Model->error;
    }

    $displayName = $viewUser['display_name'] ?? $viewUser['routina_id'] ?? 'User';
    $gracePeriodDays = 30;
    $deletionDate = date('F j, Y', strtotime("+{$gracePeriodDays} days"));
?>

<div class="container" style="max-width: 600px; margin: 40px auto; padding: 0 20px;">
    <!-- Download Data Card -->
    <div class="card" style="border-radius: 20px; border: 1px solid #17a2b8; background: linear-gradient(135deg, #f0faff 0%, #e6f7ff 100%); margin-bottom: 20px;">
        <div class="card-body" style="padding: 24px;">
            <div style="display: flex; align-items: flex-start; gap: 16px;">
                <div style="font-size: 32px;">📦</div>
                <div style="flex: 1;">
                    <h5 style="margin: 0 0 4px 0; color: #0c5460;">Download Your Data First</h5>
                    <p style="margin: 0 0 12px 0; color: #666; font-size: 14px;">Get a copy of all your data before deleting your account (GDPR compliant)</p>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <a href="/profile/export-data" class="btn btn-outline-info btn-sm">
                            📄 JSON (Read-only)
                        </a>
                        <a href="/profile/download-backup" class="btn btn-info btn-sm">
                            🔐 Encrypted Backup (Restorable)
                        </a>
                    </div>
                    <p style="margin: 8px 0 0 0; color: #888; font-size: 12px;">
                        <i class="bi bi-info-circle"></i> Encrypted backup can be restored to a new account later
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="border-radius: 20px; border: 2px solid #dc3545; background: linear-gradient(135deg, #fff5f5 0%, #ffe5e5 100%);">
        <div class="card-body" style="padding: 32px;">
            <div style="text-align: center; margin-bottom: 24px;">
                <div style="font-size: 48px; margin-bottom: 12px;">⚠️</div>
                <h2 style="color: #dc3545; margin: 0; font-weight: 700;">Delete Your Account</h2>
                <p class="text-muted" style="margin-top: 8px;">Request account deletion</p>
            </div>

            <?php if ($errorMsg): ?>
                <div class="alert alert-danger" style="border-radius: 12px;">
                    <?php echo htmlspecialchars($errorMsg); ?>
                </div>
            <?php endif; ?>

            <div style="background: #fff; border-radius: 12px; padding: 20px; margin-bottom: 20px; border: 1px solid rgba(220, 53, 69, 0.2);">
                <h5 style="color: #dc3545; margin: 0 0 12px 0;">What will be deleted:</h5>
                <ul style="margin: 0; padding-left: 20px; color: #666;">
                    <li>Your profile information and settings</li>
                    <li>All journal entries and memories</li>
                    <li>Financial records, budgets, and transactions</li>
                    <li>Vehicle records and maintenance history</li>
                    <li>Vacation plans and checklists</li>
                    <li>Health records and trackers</li>
                    <li>Calendar events and reminders</li>
                    <li>Family tree information</li>
                    <li>Home tasks and management data</li>
                    <li>All uploaded photos and documents</li>
                </ul>
            </div>

            <div style="background: #d4edda; border-radius: 12px; padding: 16px; margin-bottom: 16px; border: 1px solid #28a745;">
                <strong style="color: #155724;">✅ <?= $gracePeriodDays ?>-Day Grace Period:</strong>
                <span style="color: #155724;">Your account will be scheduled for deletion on <strong><?= htmlspecialchars($deletionDate) ?></strong>. You can cancel and restore your account anytime before then.</span>
            </div>

            <div style="background: #fff3cd; border-radius: 12px; padding: 16px; margin-bottom: 24px; border: 1px solid #ffc107;">
                <strong style="color: #856404;">📧 Email Confirmation:</strong>
                <span style="color: #856404;">We'll send you an email with a link to cancel the deletion if you change your mind.</span>
            </div>

            <form method="post" action="/profile/delete" id="delete-account-form">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label class="form-label" style="font-weight: 600;">To confirm, type <code style="background: #f8d7da; padding: 2px 6px; border-radius: 4px; color: #dc3545;">DELETE MY ACCOUNT</code></label>
                    <input type="text" 
                           id="confirm_text"
                           name="confirm_text" 
                           class="form-control" 
                           placeholder="Type DELETE MY ACCOUNT"
                           autocomplete="off"
                           spellcheck="false"
                           style="border-color: #dc3545;"
                           required />
                </div>

                <div class="mb-4">
                    <label class="form-label" style="font-weight: 600;">Enter your password to confirm</label>
                    <input type="password" 
                           id="password"
                           name="password" 
                           class="form-control" 
                           placeholder="Your current password"
                           autocomplete="current-password"
                           style="border-color: #dc3545;" />
                    <div class="form-text">If you signed up with Google only, leave this blank.</div>
                </div>

                <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                    <a href="/profile" class="btn btn-outline-secondary" style="flex: 1; min-width: 120px;">
                        Cancel
                    </a>
                    <button type="submit" id="delete-btn" class="btn btn-danger" style="flex: 1; min-width: 120px;" disabled>
                        🗑️ Delete My Account
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div style="text-align: center; margin-top: 20px; color: #6c757d; font-size: 14px;">
        <p>Need help? Contact us at support@routina.app</p>
    </div>
</div>

<script src="/js/delete-account.js" defer></script>

<?php 
$content = ob_get_clean(); 
include __DIR__ . '/../layouts/main.php'; 
?>
