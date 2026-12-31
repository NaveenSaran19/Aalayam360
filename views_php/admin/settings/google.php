<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>

<div class="card" style="max-width: 760px; margin: 0 auto; padding: 28px; border-radius: 16px;">
    <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 22px;">
        <div style="width: 46px; height: 46px; border-radius: 12px; background: #fdf2f8; color: #ec4899; display: flex; align-items: center; justify-content: center; font-size: 20px;">
            <i class="fa-brands fa-google"></i>
        </div>
        <div>
            <h2 style="font-size: 20px; font-weight: 700; margin: 0 0 4px 0;">Google Sign-In (OAuth 2.0)</h2>
            <p style="font-size: 13px; color: #64748b; margin: 0;">Configure your Google OAuth Client ID and Client Secret for customer login.</p>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; padding: 12px 16px; border-radius: 10px; margin-bottom: 18px; font-weight: 600;">
            <i class="fa-solid fa-circle-check"></i> <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('admin/settings/google/update') ?>" method="POST">
        <div style="margin-bottom: 18px;">
            <label style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">Google Client ID</label>
            <input type="text" name="google_client_id" class="form-control" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 10px;" value="<?= esc($settings['google_client_id'] ?? '30322009900-a5vojbf3n1at508ktkhmkol113g5fjat.apps.googleusercontent.com') ?>" placeholder="30322009900-...apps.googleusercontent.com" required>
        </div>

        <div style="margin-bottom: 18px;">
            <label style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">Google Client Secret</label>
            <input type="text" name="google_client_secret" class="form-control" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 10px;" value="<?= esc($settings['google_client_secret'] ?? '') ?>" placeholder="GOCSPX-...">
        </div>

        <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 22px 0;">

        <div style="margin-bottom: 18px;">
            <label style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">Google Analytics 4 / Tag Manager ID (GA4 or GTM)</label>
            <input type="text" name="google_analytics" class="form-control" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 10px;" value="<?= esc($settings['google_analytics'] ?? '') ?>" placeholder="e.g. G-XXXXXXXXXX or GTM-WC243N32">
            <small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">Supports both GA4 Measurement IDs (<code>G-...</code>) and Google Tag Manager IDs (<code>GTM-...</code>).</small>
        </div>

        <div style="margin-bottom: 22px;">
            <label style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">Google Search Console Verification Code</label>
            <input type="text" name="google_site_verification" class="form-control" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 10px;" value="<?= esc($settings['google_site_verification'] ?? '') ?>" placeholder="Paste the content token from HTML tag verification">
            <small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">Sitemap URL for Search Console: <code>/sitemap.xml</code></small>
        </div>

        <button type="submit" class="btn btn-primary" style="padding: 11px 24px; font-weight: 700;">
            <i class="fa-solid fa-floppy-disk"></i> Save Google Settings
        </button>
    </form>
</div>

<?= $this->endSection() ?>
