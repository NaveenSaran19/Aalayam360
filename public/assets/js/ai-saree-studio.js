/* ==========================================================================
   AI Saree Studio & Customer Virtual Try-On Controller (Isolated External JS)
   ========================================================================== */
(function () {
    function getBaseUrl() {
        var meta = document.querySelector('meta[name="base-url"]');
        if (meta && meta.content) return meta.content.replace(/\/+$/, '');
        return window.location.origin;
    }

    function initAiSareeStudio() {
    // ----------------------------------------------------------------------
    // CUSTOMER VIRTUAL TRY-ON MODAL
    // ----------------------------------------------------------------------
    var modalBackdrop = document.getElementById('aiTryonModalBackdrop');
    if (modalBackdrop) {
        var openBtn = document.getElementById('openAiTryonBtn');
        var closeBtn = document.getElementById('closeAiTryonBtn');
        var tabUpload = document.getElementById('tryonTabUpload');
        var tabModels = document.getElementById('tryonTabModels');
        var panelUpload = document.getElementById('tryonPanelUpload');
        var panelModels = document.getElementById('tryonPanelModels');
        var fileInput = document.getElementById('tryonPhotoInput');
        var uploadPreview = document.getElementById('tryonUploadPreview');
        var generateBtn = document.getElementById('tryonGenerateBtn');
        var statusBanner = document.getElementById('tryonStatusBanner');
        var resultStage = document.getElementById('tryonResultStage');
        var resultActions = document.getElementById('tryonResultActions');
        var downloadBtn = document.getElementById('tryonDownloadBtn');
        var deletePrivacyBtn = document.getElementById('tryonDeletePrivacyBtn');
        var addCartBtn = document.getElementById('tryonAddToCartBtn');

        var activeMode = 'upload';
        var selectedModelId = '';
        var currentGenId = null;

        function setTryonStatus(type, msg) {
            if (!statusBanner) return;
            statusBanner.className = 'ai-status-banner ' + type;
            statusBanner.textContent = msg;
            statusBanner.style.display = msg ? 'block' : 'none';
        }

        function openModal() {
            modalBackdrop.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            modalBackdrop.classList.remove('active');
            document.body.style.overflow = '';
        }

        window.openAiTryonModal = openModal;
        window.closeAiTryonModal = closeModal;

        if (openBtn) {
            openBtn.addEventListener('click', openModal);
        }
        document.addEventListener('click', function (e) {
            if (e.target && e.target.closest('#openAiTryonBtn')) {
                openModal();
            } else if (e.target && e.target.closest('#closeAiTryonBtn')) {
                closeModal();
            }
        });

        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        modalBackdrop.addEventListener('click', function (e) {
            if (e.target === modalBackdrop) closeModal();
        });

        if (tabUpload && tabModels) {
            tabUpload.addEventListener('click', function () {
                activeMode = 'upload';
                tabUpload.classList.add('active');
                tabModels.classList.remove('active');
                panelUpload.style.display = 'block';
                panelModels.style.display = 'none';
            });
            tabModels.addEventListener('click', function () {
                activeMode = 'model';
                tabModels.classList.add('active');
                tabUpload.classList.remove('active');
                panelModels.style.display = 'block';
                panelUpload.style.display = 'none';
            });
        }

        if (fileInput && uploadPreview) {
            fileInput.addEventListener('change', function () {
                var file = fileInput.files && fileInput.files[0];
                if (!file) return;
                if (file.size > 8 * 1024 * 1024) {
                    setTryonStatus('error', 'Photo is larger than 8MB. Please choose a smaller image.');
                    fileInput.value = '';
                    return;
                }
                setTryonStatus('', '');
                try {
                    uploadPreview.src = URL.createObjectURL(file);
                    uploadPreview.style.display = 'block';
                } catch (err) {
                    var reader = new FileReader();
                    reader.onload = function (ev) {
                        uploadPreview.src = ev.target.result;
                        uploadPreview.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        document.querySelectorAll('#tryonPanelModels .ai-model-card').forEach(function (card) {
            card.addEventListener('click', function () {
                document.querySelectorAll('#tryonPanelModels .ai-model-card').forEach(function (c) {
                    c.classList.remove('selected');
                });
                card.classList.add('selected');
                selectedModelId = card.dataset.modelId || '';
            });
        });

        if (generateBtn) {
            generateBtn.addEventListener('click', async function () {
                setTryonStatus('', '');
                var productId = generateBtn.dataset.productId;
                var garmentImg = generateBtn.dataset.garmentImage || '';

                var fd = new FormData();
                fd.append('product_id', productId);
                fd.append('garment_image_url', garmentImg);

                if (activeMode === 'upload') {
                    if (!fileInput || !fileInput.files || !fileInput.files[0]) {
                        setTryonStatus('error', 'Please upload your full-body photo or switch to "Choose AI Model".');
                        return;
                    }
                    fd.append('customer_photo', fileInput.files[0]);
                } else {
                    if (!selectedModelId) {
                        setTryonStatus('error', 'Please select an AI human model first.');
                        return;
                    }
                    fd.append('model_id', selectedModelId);
                }

                generateBtn.disabled = true;
                var origText = generateBtn.innerHTML;
                generateBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Draping Saree with AI...';
                resultStage.innerHTML = '<div style="padding: 30px; color: #64748b;"><i class="fa-solid fa-wand-magic-sparkles fa-beat" style="font-size: 32px; color: #ec4899; margin-bottom: 12px; display: block;"></i><strong>Generating your virtual saree preview...</strong><br><span style="font-size: 12px;">Preserving original saree colors, zari border &amp; pallu</span></div>';

                try {
                    var res = await fetch(getBaseUrl() + '/api/ai-tryon/generate', {
                        method: 'POST',
                        body: fd
                    });
                    var data = await res.json();
                    if (data.status === 'success') {
                        currentGenId = data.generation_id;
                        resultStage.innerHTML = '<img src="' + data.result_url + '" alt="Virtual Saree Try-On Preview">';
                        if (downloadBtn) downloadBtn.href = data.result_url;
                        if (resultActions) resultActions.style.display = 'grid';
                        setTryonStatus('success', 'Virtual saree preview ready!');
                    } else {
                        resultStage.innerHTML = '<div style="color: #94a3b8; font-size: 13px;">Preview could not be generated.</div>';
                        setTryonStatus('error', data.message || 'AI generation failed.');
                    }
                } catch (err) {
                    resultStage.innerHTML = '<div style="color: #94a3b8; font-size: 13px;">Network error occurred.</div>';
                    setTryonStatus('error', 'Failed to reach AI service. Please try again.');
                } finally {
                    generateBtn.disabled = false;
                    generateBtn.innerHTML = origText;
                }
            });
        }

        if (deletePrivacyBtn) {
            deletePrivacyBtn.addEventListener('click', async function () {
                if (!currentGenId) return;
                deletePrivacyBtn.disabled = true;
                try {
                    var res = await fetch(getBaseUrl() + '/api/ai-tryon/delete', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ generation_id: currentGenId })
                    });
                    var data = await res.json();
                    if (data.status === 'success') {
                        currentGenId = null;
                        if (fileInput) fileInput.value = '';
                        if (uploadPreview) { uploadPreview.src = ''; uploadPreview.style.display = 'none'; }
                        if (resultActions) resultActions.style.display = 'none';
                        resultStage.innerHTML = '<div style="color: #16a34a; font-size: 13px;"><i class="fa-solid fa-shield-check" style="font-size: 28px; display: block; margin-bottom: 8px;"></i>Your uploaded photo and preview were permanently deleted.</div>';
                        setTryonStatus('success', data.message);
                    } else {
                        setTryonStatus('error', data.message || 'Could not delete photo.');
                    }
                } finally {
                    deletePrivacyBtn.disabled = false;
                }
            });
        }

        if (addCartBtn) {
            addCartBtn.addEventListener('click', function () {
                closeModal();
                var detailAddBtn = document.getElementById('detail-add-cart-btn');
                if (detailAddBtn) detailAddBtn.click();
            });
        }
    }

    // ----------------------------------------------------------------------
    // ADMIN AI SAREE STUDIO CONTROLLER
    // ----------------------------------------------------------------------
    var adminStudioForm = document.getElementById('adminAiStudioWorkspace');
    if (adminStudioForm) {
        var productSelect = document.getElementById('studioProductSelect');
        var sareeThumbsWrap = document.getElementById('studioSareeThumbs');
        var selectedGarmentInput = document.getElementById('studioSelectedGarmentUrl');
        var selectedModelInput = document.getElementById('studioSelectedModelId');
        var adminGenBtn = document.getElementById('studioGenerateBtn');
        var adminRegenBtn = document.getElementById('studioRegenerateBtn');
        var adminApproveBtn = document.getElementById('studioApproveBtn');
        var adminResultStage = document.getElementById('studioResultStage');
        var adminStatus = document.getElementById('studioStatusBanner');
        var lastAdminGenId = null;

        function setAdminStatus(type, msg) {
            if (!adminStatus) return;
            adminStatus.className = 'ai-status-banner ' + type;
            adminStatus.textContent = msg;
            adminStatus.style.display = msg ? 'block' : 'none';
        }

        function renderSareeThumbsForSelectedProduct() {
            if (!productSelect || !sareeThumbsWrap) return;
            var opt = productSelect.options[productSelect.selectedIndex];
            var imgs = [];
            try {
                imgs = JSON.parse(opt.dataset.images || '[]');
            } catch (e) {}

            sareeThumbsWrap.innerHTML = '';
            if (imgs.length === 0) {
                sareeThumbsWrap.innerHTML = '<span style="font-size: 12px; color: #94a3b8;">No images found for this saree.</span>';
                selectedGarmentInput.value = '';
                return;
            }

            imgs.forEach(function (imgUrl, idx) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'admin-saree-thumb-btn' + (idx === 0 ? ' selected' : '');
                var displaySrc = imgUrl.startsWith('http') ? imgUrl : getBaseUrl() + '/' + imgUrl.replace(/^\/+/, '');
                btn.innerHTML = '<img src="' + displaySrc + '" alt="Saree">';
                btn.addEventListener('click', function () {
                    sareeThumbsWrap.querySelectorAll('.admin-saree-thumb-btn').forEach(function (b) { b.classList.remove('selected'); });
                    btn.classList.add('selected');
                    selectedGarmentInput.value = imgUrl;
                });
                sareeThumbsWrap.appendChild(btn);
                if (idx === 0) selectedGarmentInput.value = imgUrl;
            });
        }

        if (productSelect) {
            productSelect.addEventListener('change', renderSareeThumbsForSelectedProduct);
            renderSareeThumbsForSelectedProduct();
        }

        document.querySelectorAll('#studioModelGrid .ai-model-card').forEach(function (card) {
            card.addEventListener('click', function () {
                document.querySelectorAll('#studioModelGrid .ai-model-card').forEach(function (c) { c.classList.remove('selected'); });
                card.classList.add('selected');
                selectedModelInput.value = card.dataset.modelId || '';
            });
        });

        async function runAdminGeneration() {
            setAdminStatus('', '');
            var pid = productSelect ? productSelect.value : '';
            var gUrl = selectedGarmentInput ? selectedGarmentInput.value : '';
            var mId = selectedModelInput ? selectedModelInput.value : '';

            if (!pid || !gUrl) {
                setAdminStatus('error', 'Please select a saree product with at least one image.');
                return;
            }
            if (!mId) {
                setAdminStatus('error', 'Please select a human model from the library.');
                return;
            }

            adminGenBtn.disabled = true;
            if (adminRegenBtn) adminRegenBtn.style.display = 'none';
            if (adminApproveBtn) adminApproveBtn.style.display = 'none';
            adminResultStage.innerHTML = '<div style="padding: 40px; color: #64748b;"><i class="fa-solid fa-wand-magic-sparkles fa-beat" style="font-size: 36px; color: #ec4899; margin-bottom: 12px; display: block;"></i><strong>Generating AI Saree Model...</strong><br><span style="font-size: 12px;">Preserving original colors, zari border &amp; pallu design</span></div>';

            try {
                var res = await fetch(getBaseUrl() + '/admin/ai-studio/generate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ product_id: pid, garment_image_url: gUrl, model_id: mId })
                });
                var data = await res.json();
                if (data.status === 'success') {
                    lastAdminGenId = data.generation_id;
                    adminResultStage.innerHTML = '<img src="' + data.result_url + '" alt="AI Saree Model">';
                    if (adminRegenBtn) adminRegenBtn.style.display = 'inline-flex';
                    if (adminApproveBtn) adminApproveBtn.style.display = 'inline-flex';
                    setAdminStatus('success', 'AI Saree Model generated! Preview and approve to add to product gallery.');
                } else {
                    adminResultStage.innerHTML = '<div style="color: #94a3b8; font-size: 13px;">Generation failed.</div>';
                    setAdminStatus('error', data.message || 'AI generation failed.');
                }
            } catch (err) {
                adminResultStage.innerHTML = '<div style="color: #94a3b8; font-size: 13px;">Network error.</div>';
                setAdminStatus('error', 'Request failed. Please check server logs.');
            } finally {
                adminGenBtn.disabled = false;
            }
        }

        if (adminGenBtn) adminGenBtn.addEventListener('click', runAdminGeneration);
        if (adminRegenBtn) adminRegenBtn.addEventListener('click', runAdminGeneration);

        if (adminApproveBtn) {
            adminApproveBtn.addEventListener('click', async function () {
                if (!lastAdminGenId) return;
                adminApproveBtn.disabled = true;
                try {
                    var res = await fetch(getBaseUrl() + '/admin/ai-studio/approve', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ generation_id: lastAdminGenId })
                    });
                    var data = await res.json();
                    if (data.status === 'success') {
                        setAdminStatus('success', data.message);
                        adminApproveBtn.style.display = 'none';
                    } else {
                        setAdminStatus('error', data.message || 'Could not save to gallery.');
                    }
                } finally {
                    adminApproveBtn.disabled = false;
                }
            });
        }
    }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAiSareeStudio);
    } else {
        initAiSareeStudio();
    }
})();
