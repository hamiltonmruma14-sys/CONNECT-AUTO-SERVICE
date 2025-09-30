<?php
/*require_once '../auth/admin-auth.php';*/
require_once '../config/db.php';

$pageTitle = "System Settings";
include '../includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Initialize error array
    $errors = [];
    
    // Validate and process each setting
    $settings = [
        'site_name' => trim($_POST['site_name']),
        'site_email' => filter_var(trim($_POST['site_email']), FILTER_VALIDATE_EMAIL),
        'currency' => trim($_POST['currency']),
        'timezone' => trim($_POST['timezone']),
        'maintenance_mode' => isset($_POST['maintenance_mode']) ? 1 : 0,
        'booking_expiry_hours' => (int)$_POST['booking_expiry_hours'],
        'default_service_provider_commission' => (float)$_POST['default_service_provider_commission']
    ];
    
    // Validate required fields
    if (empty($settings['site_name'])) {
        $errors[] = "Site name is required";
    }
    
    if (!$settings['site_email']) {
        $errors[] = "Valid site email is required";
    }
    
    if (empty($settings['currency'])) {
        $errors[] = "Currency is required";
    }
    
    if (empty($errors)) {
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Prepare the update statement
            $stmt = $conn->prepare("
                INSERT INTO settings (setting_key, setting_value) 
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            
            // Update each setting
            foreach ($settings as $key => $value) {
                $stmt->bind_param("ss", $key, $value);
                $stmt->execute();
            }
            
            // Handle file upload for logo
            if (!empty($_FILES['site_logo']['name'])) {
                $uploadDir = '../uploads/';
                $fileName = 'logo-' . time() . '.' . pathinfo($_FILES['site_logo']['name'], PATHINFO_EXTENSION);
                $targetFile = $uploadDir . $fileName;
                
                // Check if image file is valid
                $check = getimagesize($_FILES['site_logo']['tmp_name']);
                if ($check !== false) {
                    if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $targetFile)) {
                        $logoKey = 'site_logo';
                        $stmt->bind_param("ss", $logoKey, $fileName);
                        $stmt->execute();
                    } else {
                        $errors[] = "Sorry, there was an error uploading your logo.";
                    }
                } else {
                    $errors[] = "File is not an image.";
                }
            }
            
            // Commit transaction if no errors
            if (empty($errors)) {
                $conn->commit();
                $_SESSION['success'] = "Settings updated successfully!";
                header("Location: settings.php");
                exit();
            } else {
                $conn->rollback();
                $_SESSION['error'] = implode("<br>", $errors);
            }
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = "Error updating settings: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
}

// Get current settings
$settingsResult = $conn->query("SELECT setting_key, setting_value FROM settings");
$currentSettings = [];
while ($row = $settingsResult->fetch_assoc()) {
    $currentSettings[$row['setting_key']] = $row['setting_value'];
}

// Timezone list
$timezones = DateTimeZone::listIdentifiers();
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">System Settings</h1>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6">
                        <!-- General Settings -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>General Settings</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="site_name" class="form-label">Site Name</label>
                                    <input type="text" class="form-control" id="site_name" name="site_name" 
                                           value="<?= htmlspecialchars($currentSettings['site_name'] ?? 'Connect Auto Service') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="site_email" class="form-label">Site Email</label>
                                    <input type="email" class="form-control" id="site_email" name="site_email" 
                                           value="<?= htmlspecialchars($currentSettings['site_email'] ?? 'admin@connectautoservice.com') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="site_logo" class="form-label">Site Logo</label>
                                    <input type="file" class="form-control" id="site_logo" name="site_logo" accept="image/*">
                                    <?php if (!empty($currentSettings['site_logo'])): ?>
                                        <div class="mt-2">
                                            <img src="../uploads/<?= htmlspecialchars($currentSettings['site_logo']) ?>" alt="Current Logo" style="max-height: 50px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="currency" class="form-label">Currency</label>
                                    <select class="form-select" id="currency" name="currency" required>
                                        <option value="TZS" <?= ($currentSettings['currency'] ?? 'TZS') === 'TZS' ? 'selected' : '' ?>>Tanzanian Shilling (TZS)</option>
                                        <option value="USD" <?= ($currentSettings['currency'] ?? 'TZS') === 'USD' ? 'selected' : '' ?>>US Dollar (USD)</option>
                                        <option value="EUR" <?= ($currentSettings['currency'] ?? 'TZS') === 'EUR' ? 'selected' : '' ?>>Euro (EUR)</option>
                                        <option value="GBP" <?= ($currentSettings['currency'] ?? 'TZS') === 'GBP' ? 'selected' : '' ?>>British Pound (GBP)</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="timezone" class="form-label">Timezone</label>
                                    <select class="form-select" id="timezone" name="timezone" required>
                                        <?php foreach ($timezones as $tz): ?>
                                            <option value="<?= $tz ?>" <?= ($currentSettings['timezone'] ?? 'Africa/Dar_es_Salaam') === $tz ? 'selected' : '' ?>>
                                                <?= $tz ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="maintenance_mode" name="maintenance_mode" 
                                           <?= isset($currentSettings['maintenance_mode']) && $currentSettings['maintenance_mode'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="maintenance_mode">Maintenance Mode</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <!-- Booking Settings -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Booking Settings</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="booking_expiry_hours" class="form-label">Booking Expiry (Hours)</label>
                                    <input type="number" class="form-control" id="booking_expiry_hours" name="booking_expiry_hours" 
                                           value="<?= htmlspecialchars($currentSettings['booking_expiry_hours'] ?? '24') ?>" min="1" required>
                                    <small class="text-muted">How many hours before an unconfirmed booking expires</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="default_service_provider_commission" class="form-label">Default Provider Commission (%)</label>
                                    <input type="number" step="0.01" class="form-control" id="default_service_provider_commission" 
                                           name="default_service_provider_commission" 
                                           value="<?= htmlspecialchars($currentSettings['default_service_provider_commission'] ?? '20') ?>" min="0" max="100" required>
                                    <small class="text-muted">Percentage of service fee that goes to the provider</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Payment Settings -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Payment Settings</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Payment Methods</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="enable_mobile_money" name="payment_methods[]" 
                                               value="mobile_money" <?= strpos($currentSettings['payment_methods'] ?? '', 'mobile_money') !== false ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="enable_mobile_money">Mobile Money</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="enable_credit_card" name="payment_methods[]" 
                                               value="credit_card" <?= strpos($currentSettings['payment_methods'] ?? '', 'credit_card') !== false ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="enable_credit_card">Credit Card</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="enable_cash" name="payment_methods[]" 
                                               value="cash" <?= strpos($currentSettings['payment_methods'] ?? '', 'cash') !== false ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="enable_cash">Cash</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="enable_bank_transfer" name="payment_methods[]" 
                                               value="bank_transfer" <?= strpos($currentSettings['payment_methods'] ?? '', 'bank_transfer') !== false ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="enable_bank_transfer">Bank Transfer</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center">
                                <button type="submit" class="btn btn-primary btn-lg">Save Settings</button>
                                <button type="reset" class="btn btn-outline-secondary btn-lg ms-2">Reset Changes</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>