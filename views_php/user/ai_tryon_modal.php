<!-- ==========================================================================
     Customer Virtual Saree Try-On Modal (AI Saree Studio)
     ========================================================================== -->
<?php
    $tryonModels = [
        ['id' => 'model_ananya', 'name' => 'Ananya — Classic Studio', 'style' => 'Bridal & Silk', 'image_url' => 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=768&q=85'],
        ['id' => 'model_meera', 'name' => 'Meera — Festive Grace', 'style' => 'Festive & Soft Silk', 'image_url' => 'https://images.unsplash.com/photo-1583391733956-6c78276477e2?auto=format&fit=crop&w=768&q=85'],
        ['id' => 'model_kavya', 'name' => 'Kavya — Contemporary', 'style' => 'Cotton & Handloom', 'image_url' => 'https://images.unsplash.com/photo-1617627143750-d86bc21e42bb?auto=format&fit=crop&w=768&q=85'],
        ['id' => 'model_divya', 'name' => 'Divya — Heritage', 'style' => 'Kanchipuram Zari', 'image_url' => 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=768&q=85']
    ];
    $tryonGarmentImg = !empty($product['image_url']) ? $product['image_url'] : '';
?>
<div id="aiTryonModalBackdrop" class="ai-tryon-modal-backdrop" role="dialog" aria-modal="true" aria-label="AI Virtual Saree Try-On">
    <div class="ai-tryon-modal">
        <div class="ai-tryon-modal-header">
            <h3 class="ai-tryon-modal-title">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                <span>Virtual Saree Try-On — <?= esc($product['name'] ?? 'Saree') ?></span>
            </h3>
            <button type="button" id="closeAiTryonBtn" class="ai-tryon-close-btn" aria-label="Close Try-On">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="ai-tryon-modal-body">
            <!-- Left: Photo Upload or AI Model Selection -->
            <div>
                <div class="ai-tryon-step-title">
                    <i class="fa-solid fa-camera" style="color: #ec4899;"></i> 1. Choose Your Photo or AI Model
                </div>

                <div class="ai-tryon-tabs">
                    <button type="button" id="tryonTabUpload" class="ai-tryon-tab-btn active">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Upload My Photo
                    </button>
                    <button type="button" id="tryonTabModels" class="ai-tryon-tab-btn">
                        <i class="fa-solid fa-user-check"></i> Choose AI Model
                    </button>
                </div>

                <!-- Upload Panel -->
                <div id="tryonPanelUpload">
                    <div id="tryonDropzone" class="ai-upload-dropzone" style="position: relative; display: block; cursor: pointer;">
                        <input type="file" id="tryonPhotoInput" accept="image/jpeg,image/png,image/webp,image/*" style="position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 3;">
                        <i class="fa-solid fa-person-dress" style="font-size: 32px; color: #ec4899; margin-bottom: 8px; display: block;"></i>
                        <strong style="color: #0f172a; font-size: 13.5px; display: block;">Click or Drop Full-Body Photograph Here</strong>
                        <span style="color: #64748b; font-size: 12px; display: block; margin-top: 4px;">JPG, PNG or WEBP (Max 8MB) • Front-facing works best</span>
                        <span style="display: inline-block; margin-top: 10px; padding: 6px 14px; border-radius: 9999px; background: #ec4899; color: #ffffff; font-size: 12px; font-weight: 700;">
                            <i class="fa-solid fa-folder-open"></i> Browse Photo
                        </span>
                        <img id="tryonUploadPreview" class="ai-upload-preview-img" alt="Uploaded Preview" style="position: relative; z-index: 4;">
                    </div>
                </div>

                <!-- AI Model Panel -->
                <div id="tryonPanelModels" style="display: none;">
                    <div class="ai-model-grid">
                        <?php foreach($tryonModels as $tm): ?>
                            <button type="button" class="ai-model-card" data-model-id="<?= esc($tm['id']) ?>">
                                <img src="<?= esc($tm['image_url']) ?>" alt="<?= esc($tm['name']) ?>">
                                <div class="ai-model-card-meta">
                                    <div class="ai-model-card-name"><?= esc($tm['name']) ?></div>
                                    <div class="ai-model-card-style"><?= esc($tm['style']) ?></div>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="ai-privacy-note">
                    <i class="fa-solid fa-shield-halved" style="color: #16a34a; margin-top: 2px;"></i>
                    <span><strong>Privacy Protected:</strong> Your photograph is used solely for your virtual saree preview and can be permanently deleted in one click at any time.</span>
                </div>

                <button type="button"
                        id="tryonGenerateBtn"
                        class="ai-generate-btn"
                        data-product-id="<?= (int)($product['id'] ?? 0) ?>"
                        data-garment-image="<?= esc($tryonGarmentImg) ?>">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Generate Virtual Saree Preview
                </button>
            </div>

            <!-- Right: AI Result Preview & Actions -->
            <div class="ai-result-pane">
                <div>
                    <div class="ai-tryon-step-title">
                        <i class="fa-solid fa-sparkles" style="color: #ec4899;"></i> 2. Virtual Try-On Preview
                    </div>
                    <div id="tryonResultStage" class="ai-result-stage">
                        <div style="color: #94a3b8; font-size: 13px; padding: 20px;">
                            <i class="fa-solid fa-image" style="font-size: 32px; color: #fbcfe8; margin-bottom: 10px; display: block;"></i>
                            Your virtual saree-wearing preview will appear here, preserving the original colors, zari borders, and pallu design.
                        </div>
                    </div>
                    <div id="tryonStatusBanner" class="ai-status-banner"></div>
                </div>

                <div id="tryonResultActions" class="ai-result-actions" style="display: none;">
                    <a id="tryonDownloadBtn" href="#" download="virtual-saree-tryon.png" class="ai-action-secondary">
                        <i class="fa-solid fa-download"></i> Download Result
                    </a>
                    <button type="button" id="tryonDeletePrivacyBtn" class="ai-action-danger">
                        <i class="fa-solid fa-trash"></i> Delete My Photo
                    </button>
                    <button type="button" id="tryonAddToCartBtn" class="ai-action-cart">
                        <i class="fa-solid fa-cart-shopping"></i> Add Original Saree to Cart
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
