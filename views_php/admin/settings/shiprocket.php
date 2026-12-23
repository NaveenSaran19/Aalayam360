<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/admin-settings.css') ?>?v=<?= time() ?>">

<div class="settings-container">
    <div class="settings-header">
        <h2>
            <i class="fa-solid fa-rocket" style="margin-right: 10px; color: #ec4899;"></i> Shiprocket Shipping &amp; Dispatch Settings
        </h2>
        <p>Connect your Shiprocket API user to push orders automatically or with 1-click from Admin Orders.</p>
    </div>

    <?php if (!empty($flash_success)): ?>
        <div class="alert alert-success" style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
            <i class="fa-solid fa-circle-check"></i> <?= esc($flash_success) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($flash_error)): ?>
        <div class="alert alert-danger" style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
            <i class="fa-solid fa-triangle-exclamation"></i> <?= esc($flash_error) ?>
        </div>
    <?php endif; ?>

    <div class="premium-card" style="background: #fff; padding: 25px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 25px;">
        <form action="<?= base_url('admin/settings/shiprocket/update') ?>" method="POST">
            <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-key" style="color: #ec4899;"></i> Shiprocket API Credentials
            </h3>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div class="form-group">
                    <label class="form-label" style="font-weight: 600; display: block; margin-bottom: 8px;">Enable Shiprocket</label>
                    <select name="shiprocket_enabled" class="premium-input" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1;">
                        <option value="1" <?= ($settings['shiprocket_enabled'] ?? '0') === '1' ? 'selected' : '' ?>>Enabled (Active)</option>
                        <option value="0" <?= ($settings['shiprocket_enabled'] ?? '0') !== '1' ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" style="font-weight: 600; display: block; margin-bottom: 8px;">Auto-Sync New Orders</label>
                    <select name="shiprocket_auto_sync" class="premium-input" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1;">
                        <option value="1" <?= ($settings['shiprocket_auto_sync'] ?? '0') === '1' ? 'selected' : '' ?>>Auto-Push on Order Confirmation</option>
                        <option value="0" <?= ($settings['shiprocket_auto_sync'] ?? '0') !== '1' ? 'selected' : '' ?>>Manual Push from Admin Orders</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" style="font-weight: 600; display: block; margin-bottom: 8px;">Shiprocket API User Email</label>
                    <input type="email" name="shiprocket_email" class="premium-input" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1;" value="<?= esc($settings['shiprocket_email'] ?? '') ?>" placeholder="api-user@yourdomain.com" required>
                    <small style="color: #64748b; font-size: 11.5px; margin-top: 4px; display: block;">Create an API User in Shiprocket → Settings → API → Configure.</small>
                </div>

                <div class="form-group">
                    <label class="form-label" style="font-weight: 600; display: block; margin-bottom: 8px;">Shiprocket API Password</label>
                    <input type="password" name="shiprocket_password" class="premium-input" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1;" placeholder="<?= !empty($settings['shiprocket_password']) ? '•••••••••••• (Saved on Server)' : 'Enter Shiprocket API Password' ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" style="font-weight: 600; display: block; margin-bottom: 8px;">Pickup Location Name</label>
                    <input type="text" name="shiprocket_pickup_location" class="premium-input" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1;" value="<?= esc($settings['shiprocket_pickup_location'] ?? 'Primary') ?>" placeholder="Primary">
                    <small style="color: #64748b; font-size: 11.5px; margin-top: 4px; display: block;">Must match your Pickup Location nickname in Shiprocket Dashboard.</small>
                </div>

                <div class="form-group">
                    <label class="form-label" style="font-weight: 600; display: block; margin-bottom: 8px;">Default Package Weight (kg)</label>
                    <input type="number" step="0.1" min="0.1" name="shiprocket_default_weight" class="premium-input" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1;" value="<?= esc($settings['shiprocket_default_weight'] ?? '0.5') ?>" placeholder="0.5">
                </div>
            </div>

            <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                <button type="submit" style="background: #ec4899; color: #fff; padding: 12px 26px; border: none; border-radius: 8px; font-weight: 700; cursor: pointer;">
                    <i class="fa-solid fa-save"></i> Save Shiprocket Configuration
                </button>
                <button type="button" id="btn-test-shiprocket" onclick="testShiprocketApi()" style="background: #0f172a; color: #fff; padding: 12px 22px; border: none; border-radius: 8px; font-weight: 700; cursor: pointer;">
                    <i class="fa-solid fa-plug-circle-check"></i> Test Shiprocket Connection
                </button>
                <span id="shiprocket-test-result" style="font-size: 13px; font-weight: 600;"></span>
            </div>
        </form>
    </div>
</div>

<script>
function testShiprocketApi() {
    var btn = document.getElementById('btn-test-shiprocket');
    var out = document.getElementById('shiprocket-test-result');
    btn.disabled = true;
    out.style.color = '#64748b';
    out.textContent = 'Testing connection...';
    fetch('<?= base_url('admin/settings/shiprocket/test') ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({})
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        btn.disabled = false;
        out.style.color = d.status === 'success' ? '#059669' : '#dc2626';
        out.textContent = d.message || 'Done';
    })
    .catch(function() {
        btn.disabled = false;
        out.style.color = '#dc2626';
        out.textContent = 'Network error while testing Shiprocket.';
    });
}
</script>

<?= $this->endSection() ?>
