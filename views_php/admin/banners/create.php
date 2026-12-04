<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/admin-banners.css') ?>?v=<?= time() ?>">

<div class="banner-form-wrapper">
    <!-- Page Header & Action Bar -->
    <div class="banner-page-header">
        <div class="banner-header-left">
            <div class="banner-header-icon">
                <i class="fa-solid fa-photo-film"></i>
            </div>
            <div>
                <h2 class="banner-header-title">Add New Banner</h2>
                <p class="banner-header-subtitle">Create a promotional banner or video showcase for your store's homepage sections.</p>
            </div>
        </div>
        <div>
            <a href="<?= base_url('admin/banners') ?>" class="btn-banner-back">
                <i class="fa-solid fa-arrow-left"></i> Back to Banners
            </a>
        </div>
    </div>

    <!-- Flash Error Notifications -->
    <?php if(session()->getFlashdata('errors')): ?>
        <div style="background: rgba(239, 68, 68, 0.08); color: #dc2626; padding: 16px 20px; border-radius: 12px; margin-bottom: 24px; border: 1.5px solid rgba(239, 68, 68, 0.25); display: flex; align-items: flex-start; gap: 12px;">
            <i class="fa-solid fa-circle-exclamation" style="font-size: 18px; margin-top: 2px;"></i>
            <div>
                <div style="font-weight: 700; margin-bottom: 4px; font-size: 14px;">Please review the following errors:</div>
                <ul style="margin: 0; padding-left: 18px; font-size: 13.5px; line-height: 1.5;">
                    <?php foreach(session()->getFlashdata('errors') as $error): ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <!-- Form Container Card -->
    <div class="banner-card-container">
        <form action="<?= base_url('admin/banners/store') ?>" method="POST" enctype="multipart/form-data" id="bannerForm">
            <?= csrf_field() ?>

            <div class="banner-card-body">
                <!-- Banner Title -->
                <div class="banner-form-group">
                    <label class="banner-form-label" for="bannerTitle">
                        <i class="fa-solid fa-heading" style="color: #ec4899;"></i>
                        <span>Banner Title</span>
                        <span class="required-star">*</span>
                    </label>
                    <div class="banner-input-wrapper">
                        <i class="fa-solid fa-pen-nib banner-input-icon"></i>
                        <input 
                            type="text" 
                            id="bannerTitle" 
                            name="title" 
                            value="<?= old('title') ?>" 
                            required 
                            placeholder="e.g. Pure Kanchipuram Silk Saree Festival Collection" 
                            class="banner-form-input"
                            autocomplete="off"
                        >
                    </div>
                    <div class="banner-form-help">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>A descriptive title used for internal identification and alt attributes.</span>
                    </div>
                </div>

                <!-- Banner Position -->
                <div class="banner-form-group">
                    <label class="banner-form-label" for="bannerPositionSelect">
                        <i class="fa-solid fa-layer-group" style="color: #ec4899;"></i>
                        <span>Banner Position</span>
                        <span class="required-star">*</span>
                    </label>
                    <div class="banner-input-wrapper">
                        <i class="fa-solid fa-sliders banner-input-icon"></i>
                        <select name="position" id="bannerPositionSelect" required class="banner-form-select">
                            <option value="hero_section" <?= (old('position') == 'hero_section' || !old('position')) ? 'selected' : '' ?>>1. Hero Section (Main Top Banner)</option>
                            <option value="secondary-banner-carousel" <?= (old('position') == 'secondary-banner-carousel') ? 'selected' : '' ?>>2. Secondary Banner Carousel (Exclusive Sarees / Festival)</option>
                            <option value="diwali-dropdownvideo-banner" <?= (old('position') == 'diwali-dropdownvideo-banner') ? 'selected' : '' ?>>3. Diwali Saree Section (Scrolling Background Saree Banners)</option>
                            <option value="page_banner" <?= (old('position') == 'page_banner') ? 'selected' : '' ?>>4. Page Banner (Category / Collections Pages)</option>
                        </select>
                    </div>

                    <!-- Visual Position Cards -->
                    <div class="banner-position-hints">
                        <div class="banner-pos-card active" data-position="hero_section">
                            <span class="banner-pos-num">1</span>
                            <div class="banner-pos-name">Hero Section</div>
                            <div class="banner-pos-desc">Main top slideshow or autoplay hero video at the very top of the homepage.</div>
                        </div>
                        <div class="banner-pos-card" data-position="secondary-banner-carousel">
                            <span class="banner-pos-num">2</span>
                            <div class="banner-pos-name">Secondary Carousel</div>
                            <div class="banner-pos-desc">Exclusive sarees, festive offers & season launches carousel showcase.</div>
                        </div>
                        <div class="banner-pos-card" data-position="diwali-dropdownvideo-banner">
                            <span class="banner-pos-num">3</span>
                            <div class="banner-pos-name">Diwali Section</div>
                            <div class="banner-pos-desc">Atmospheric scrolling background banners highlighting wedding silk collections.</div>
                        </div>
                        <div class="banner-pos-card" data-position="page_banner">
                            <span class="banner-pos-num">4</span>
                            <div class="banner-pos-name">Page Banner</div>
                            <div class="banner-pos-desc">Header banner displayed on inner Category, Collections, and New Arrivals pages.</div>
                        </div>
                    </div>
                </div>

                <!-- Banner Size -->
                <div class="banner-form-group">
                    <label class="banner-form-label" for="bannerSizeSelect">
                        <i class="fa-solid fa-maximize" style="color: #ec4899;"></i>
                        <span>Banner Size (Width × Height)</span>
                    </label>
                    <div class="banner-input-wrapper">
                        <i class="fa-solid fa-up-right-and-down-left-from-center banner-input-icon"></i>
                        <select name="banner_size" id="bannerSizeSelect" class="banner-form-select">
                            <option value="auto" selected>Auto / Default Fit</option>
                            <option value="1920x350">1920 × 350 px (Standard Page Banner)</option>
                            <option value="1920x450">1920 × 450 px (Medium Page Banner)</option>
                            <option value="1920x620">1920 × 620 px (Hero Banner)</option>
                            <option value="1920x720">1920 × 720 px (Tall Hero Banner)</option>
                            <option value="1200x600">1200 × 600 px (Secondary Carousel)</option>
                        </select>
                    </div>
                    <div class="banner-form-help">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>Choose the display dimensions for this banner (e.g. 1920×350 for Page Banners, 1920×620 for Hero).</span>
                    </div>
                </div>

                <!-- Banner Media (Image or Video) Redesign -->
                <div class="banner-form-group">
                    <label class="banner-form-label">
                        <i class="fa-solid fa-photo-film" style="color: #ec4899;"></i>
                        <span>Banner Media (Image or Video)</span>
                        <span class="required-star">*</span>
                        <span class="banner-label-badge">High Resolution</span>
                    </label>

                    <div class="banner-upload-dropzone" id="bannerDropzone">
                        <input 
                            type="file" 
                            name="media_url" 
                            id="bannerMediaInput" 
                            accept="image/png,image/jpeg,image/webp,image/gif,video/mp4,video/webm" 
                            required 
                            class="banner-hidden-file-input"
                        >
                        <div class="banner-upload-icon-circle">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </div>
                        <div class="banner-upload-title">Drop your banner file here, or click to browse</div>
                        <div class="banner-upload-subtitle">Supports high quality images or MP4 / WEBM video</div>
                        <div class="banner-upload-tags">
                            <span class="banner-tag-badge badge-image"><i class="fa-solid fa-image"></i> PNG, JPG, WEBP</span>
                            <span class="banner-tag-badge badge-video"><i class="fa-solid fa-video"></i> MP4, WEBM</span>
                            <span class="banner-tag-badge">Max 50MB</span>
                        </div>
                    </div>

                    <!-- Live Media Preview Box (Hidden until file selected) -->
                    <div class="banner-preview-box" id="bannerPreviewContainer" style="display: none;">
                        <div class="banner-preview-media-holder" id="bannerPreviewMedia">
                            <!-- Populated dynamically by JS -->
                        </div>
                        <div class="banner-preview-info">
                            <div class="banner-preview-filename" id="bannerPreviewName">filename.ext</div>
                            <div class="banner-preview-meta">
                                <span class="banner-preview-type-pill type-image" id="bannerPreviewType">IMAGE</span>
                                <span id="bannerPreviewSize">0 KB</span>
                            </div>
                        </div>
                        <div>
                            <button type="button" class="btn-banner-remove-media" id="btnRemoveMedia">
                                <i class="fa-solid fa-trash-can"></i> Remove
                            </button>
                        </div>
                    </div>

                    <div class="banner-form-help">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>For Hero & Secondary banners, 1920×720 or 1920×650 is recommended. For videos, use 1080p MP4.</span>
                    </div>

                    <!-- Quick Default Banner Presets -->
                    <input type="hidden" name="default_media_url" id="defaultMediaUrlInput" value="">
                    <div style="margin-top: 16px; padding: 14px 16px; background: #fdf2f8; border: 1px dashed #f472b6; border-radius: 12px;">
                        <div style="font-size: 12.5px; font-weight: 700; color: #9d174d; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-images"></i>
                            <span>Or Choose a Default Banner (no upload needed):</span>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px;" id="defaultBannerPresetGrid">
                            <?php
                                $presetBanners = [
                                    ['title' => 'Hero Silk Heritage', 'pos' => 'hero_section', 'url' => 'uploads/banners/1792256260_2e7797b550d005a4a588.jpg'],
                                    ['title' => 'Royal Silk Showcase', 'pos' => 'hero_section', 'url' => 'uploads/banners/1792256451_970f59219b93b6f8c8b7.jpg'],
                                    ['title' => 'Exclusive Festive Sarees', 'pos' => 'secondary-banner-carousel', 'url' => 'uploads/banners/1792256432_76c94968dbe895206f1d.jpg'],
                                    ['title' => 'Timeless Elegance', 'pos' => 'secondary-banner-carousel', 'url' => 'uploads/banners/1792256292_b925d05a6ab280291f8d.jpg'],
                                    ['title' => 'Diwali Silk Offers', 'pos' => 'diwali-dropdownvideo-banner', 'url' => 'uploads/banners/1792256338_98d132610e2105380f00.jpg']
                                ];
                                foreach($presetBanners as $pb):
                            ?>
                            <button type="button" class="default-banner-preset-btn" data-url="<?= esc($pb['url']) ?>" data-title="<?= esc($pb['title']) ?>" data-pos="<?= esc($pb['pos']) ?>" style="border: 2px solid #fbcfe8; border-radius: 10px; background: #fff; padding: 5px; cursor: pointer; text-align: left; transition: all 0.2s;">
                                <img src="<?= base_url($pb['url']) ?>" alt="<?= esc($pb['title']) ?>" style="width: 100%; height: 56px; object-fit: cover; border-radius: 6px; display: block; margin-bottom: 5px;">
                                <span style="font-size: 11px; font-weight: 700; color: #1e293b; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= esc($pb['title']) ?></span>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Is Active Toggle -->
                <div class="banner-form-group">
                    <div class="banner-status-container">
                        <div class="banner-status-info">
                            <div class="banner-status-icon">
                                <i class="fa-solid fa-eye"></i>
                            </div>
                            <div>
                                <div class="banner-status-title">Display Status</div>
                                <p class="banner-status-desc">When enabled, this banner will be actively displayed to customers in the selected position.</p>
                            </div>
                        </div>
                        <div>
                            <label class="banner-toggle-switch">
                                <input type="checkbox" name="is_active" value="1" <?= (old('is_active', '1') == '1') ? 'checked' : '' ?>>
                                <span class="banner-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Footer -->
            <div class="banner-card-footer">
                <div class="banner-footer-left">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>All changes are published immediately to the storefront.</span>
                </div>
                <div class="banner-footer-actions">
                    <a href="<?= base_url('admin/banners') ?>" class="btn-banner-cancel">Cancel</a>
                    <button type="submit" class="btn-banner-submit" id="btnSubmitBanner">
                        <i class="fa-solid fa-floppy-disk"></i> Save Banner
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="<?= base_url('assets/js/admin-banners.js') ?>?v=<?= time() ?>"></script>
<script>
document.querySelectorAll('.default-banner-preset-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.default-banner-preset-btn').forEach(function(b) {
            b.style.borderColor = '#fbcfe8';
            b.style.boxShadow = 'none';
        });
        btn.style.borderColor = '#ec4899';
        btn.style.boxShadow = '0 0 0 3px rgba(236, 72, 153, 0.2)';

        var hiddenInput = document.getElementById('defaultMediaUrlInput');
        if (hiddenInput) hiddenInput.value = btn.getAttribute('data-url') || '';

        var fileInput = document.getElementById('bannerMediaInput');
        if (fileInput) {
            fileInput.removeAttribute('required');
            fileInput.value = '';
        }

        var titleInput = document.getElementById('bannerTitle');
        if (titleInput && !titleInput.value.trim()) {
            titleInput.value = btn.getAttribute('data-title') || '';
        }

        var posSelect = document.getElementById('bannerPositionSelect');
        if (posSelect && btn.getAttribute('data-pos')) {
            posSelect.value = btn.getAttribute('data-pos');
        }
    });
});
</script>

<?= $this->endSection() ?>
