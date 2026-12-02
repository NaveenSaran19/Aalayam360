<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/ai-saree-studio.css') ?>?v=<?= time() ?>">

<div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
    <div>
        <h2 style="font-size: 22px; font-weight: 800; color: #1e293b; margin: 0;">
            <i class="fa-solid fa-wand-magic-sparkles" style="color: #ec4899; margin-right: 10px;"></i> AI Saree Studio — Model Generator
        </h2>
        <p style="font-size: 13px; color: #64748b; margin: 5px 0 0 0;">
            Select any existing saree, drape it on an AI human model while preserving original colors, zari borders &amp; pallu, and save approved photos directly to your product gallery.
        </p>
    </div>
</div>

<?php if(session()->getFlashdata('success')): ?>
    <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 18px; border-radius: 10px; margin-bottom: 20px;">
        <i class="fa-solid fa-circle-check"></i> <?= session()->getFlashdata('success') ?>
    </div>
<?php endif; ?>

<?php if(session()->getFlashdata('error')): ?>
    <div style="background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 18px; border-radius: 10px; margin-bottom: 20px;">
        <i class="fa-solid fa-circle-exclamation"></i> <?= session()->getFlashdata('error') ?>
    </div>
<?php endif; ?>

<!-- AI Provider Configuration Card -->
<div class="premium-card" style="margin-bottom: 24px;">
    <h3 class="section-title" style="margin-bottom: 12px;">
        <i class="fa-solid fa-key" style="color: #ec4899;"></i> AI Virtual Try-On Provider Settings
    </h3>
    <form action="<?= base_url('admin/ai-studio/settings') ?>" method="POST" style="display: grid; grid-template-columns: 220px 1fr auto; gap: 12px; align-items: end;">
        <div>
            <label class="form-label" style="font-size: 12px; font-weight: 700;">AI Provider</label>
            <select name="ai_studio_provider" class="premium-input">
                <option value="free_pollinations" <?= ($settings['ai_studio_provider'] ?? 'free_pollinations') === 'free_pollinations' ? 'selected' : '' ?>>100% Free — AI Saree Studio (No Key Needed)</option>
                <option value="hf_idm_vton" <?= ($settings['ai_studio_provider'] ?? '') === 'hf_idm_vton' ? 'selected' : '' ?>>Hugging Face IDM-VTON (Free hf_... Token)</option>
                <option value="gemini_image" <?= ($settings['ai_studio_provider'] ?? '') === 'gemini_image' ? 'selected' : '' ?>>Google Gemini AI (Billing Required)</option>
                <option value="fal_fashn" <?= ($settings['ai_studio_provider'] ?? '') === 'fal_fashn' ? 'selected' : '' ?>>Fal.ai (FASHN v1.6)</option>
                <option value="replicate_idm_vton" <?= ($settings['ai_studio_provider'] ?? '') === 'replicate_idm_vton' ? 'selected' : '' ?>>Replicate (IDM-VTON)</option>
            </select>
        </div>
        <div>
            <label class="form-label" style="font-size: 12px; font-weight: 700;">API Key (Optional for Free Hugging Face, or FAL_KEY / REPLICATE_API_TOKEN)</label>
            <input type="password" name="ai_studio_api_key" class="premium-input" value="<?= esc($settings['ai_studio_api_key'] ?? '') ?>" placeholder="Optional for Free tier (or paste hf_... / FAL_KEY / r8_...)">
        </div>
        <button type="submit" class="btn-premium" style="height: 44px; padding: 0 22px;">
            <i class="fa-solid fa-floppy-disk"></i> Save Key
        </button>
    </form>
</div>

<!-- Main AI Saree Studio Workspace -->
<div class="admin-ai-studio-grid" id="adminAiStudioWorkspace">
    <!-- Left: Saree & Model Selection -->
    <div class="premium-card">
        <h3 class="section-title" style="margin-bottom: 16px;">
            <i class="fa-solid fa-shirt" style="color: #ec4899;"></i> 1. Select Saree &amp; Human Model
        </h3>

        <div class="form-group">
            <label class="form-label" style="font-weight: 700;">Select Existing Saree Product</label>
            <select id="studioProductSelect" class="premium-input">
                <?php foreach($products as $p): 
                    $pImgs = [];
                    if (!empty($p['image_url'])) array_push($pImgs, $p['image_url']);
                    if (!empty($p['media'])) {
                        foreach ($p['media'] as $m) {
                            if (($m['media_type'] ?? 'image') === 'image' && !empty($m['media_url']) && !in_array($m['media_url'], $pImgs)) {
                                array_push($pImgs, $m['media_url']);
                            }
                        }
                    }
                ?>
                    <option value="<?= (int)$p['id'] ?>" data-images='<?= esc(json_encode($pImgs)) ?>'>
                        <?= esc($p['name']) ?> (₹<?= number_format($p['price'] ?? 0, 0) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" style="font-weight: 700;">Retrieved Saree Image (Click to choose)</label>
            <div class="admin-saree-thumb-strip" id="studioSareeThumbs"></div>
            <input type="hidden" id="studioSelectedGarmentUrl" value="">
        </div>

        <div class="form-group" style="margin-top: 18px;">
            <label class="form-label" style="font-weight: 700;">Select Human Model from Library</label>
            <div class="ai-model-grid" id="studioModelGrid">
                <?php foreach($modelLibrary as $idx => $m): ?>
                    <button type="button" class="ai-model-card <?= $idx === 0 ? 'selected' : '' ?>" data-model-id="<?= esc($m['id']) ?>">
                        <img src="<?= esc($m['image_url']) ?>" alt="<?= esc($m['name']) ?>">
                        <div class="ai-model-card-meta">
                            <div class="ai-model-card-name"><?= esc($m['name']) ?></div>
                            <div class="ai-model-card-style"><?= esc($m['style']) ?></div>
                        </div>
                    </button>
                <?php endforeach; ?>
            </div>
            <input type="hidden" id="studioSelectedModelId" value="<?= esc($modelLibrary[0]['id'] ?? '') ?>">
        </div>

        <button type="button" id="studioGenerateBtn" class="ai-generate-btn">
            <i class="fa-solid fa-wand-magic-sparkles"></i> Generate AI Saree Model
        </button>
    </div>

    <!-- Right: Preview, Regenerate & Approve to Gallery -->
    <div class="premium-card">
        <h3 class="section-title" style="margin-bottom: 16px;">
            <i class="fa-solid fa-image" style="color: #ec4899;"></i> 2. Preview &amp; Approve to Gallery
        </h3>

        <div class="ai-result-stage" id="studioResultStage">
            <div style="color: #94a3b8; font-size: 13.5px; padding: 30px;">
                <i class="fa-solid fa-sparkles" style="font-size: 36px; color: #f9a8d4; margin-bottom: 10px; display: block;"></i>
                Select a saree and human model on the left, then click <strong>Generate AI Saree Model</strong> to preview here.
            </div>
        </div>

        <div id="studioStatusBanner" class="ai-status-banner"></div>

        <div style="display: flex; gap: 10px; margin-top: 14px; flex-wrap: wrap;">
            <button type="button" id="studioRegenerateBtn" class="ai-action-secondary" style="display: none; flex: 1;">
                <i class="fa-solid fa-rotate"></i> Regenerate
            </button>
            <button type="button" id="studioApproveBtn" class="btn-premium" style="display: none; flex: 1.5; justify-content: center;">
                <i class="fa-solid fa-check-double"></i> Approve &amp; Save to Product Gallery
            </button>
        </div>
    </div>
</div>

<!-- Recent AI Studio Generations -->
<?php if(!empty($generations)): ?>
<div class="premium-card" style="margin-top: 24px;">
    <h3 class="section-title" style="margin-bottom: 16px;">
        <i class="fa-solid fa-clock-rotate-left" style="color: #ec4899;"></i> Recent AI Model Generations
    </h3>
    <div class="admin-ai-history-grid">
        <?php foreach($generations as $gen): ?>
            <div class="admin-ai-history-card">
                <?php if(!empty($gen['result_image_url'])): ?>
                    <img src="<?= base_url($gen['result_image_url']) ?>" alt="AI Generated">
                <?php else: ?>
                    <div style="height: 210px; display: flex; align-items: center; justify-content: center; background: #f8fafc; color: #94a3b8; font-size: 12px; padding: 12px; text-align: center;">
                        <?= esc($gen['status']) ?>
                    </div>
                <?php endif; ?>
                <div style="padding: 10px;">
                    <div style="font-size: 12.5px; font-weight: 700; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        <?= esc($gen['product_name'] ?? 'Saree #' . $gen['product_id']) ?>
                    </div>
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><?= esc($gen['status']) ?></span>
                        <?php if(!empty($gen['is_approved_to_gallery'])): ?>
                            <span style="background: #dcfce7; color: #166534; padding: 2px 6px; border-radius: 6px; font-weight: 700;">In Gallery</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<script src="<?= base_url('assets/js/ai-saree-studio.js') ?>?v=<?= time() ?>"></script>

<?= $this->endSection() ?>
