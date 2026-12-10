const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const multer = require('multer');
const { persistFileToDb } = require('./mediaStorage');

const AI_STUDIO_DIR = path.join(__dirname, '../public/uploads/ai_studio');
const AI_TRYON_TEMP_DIR = path.join(__dirname, '../public/uploads/ai_tryon_temp');
const PRODUCTS_DIR = path.join(__dirname, '../public/uploads/products');

for (const dir of [AI_STUDIO_DIR, AI_TRYON_TEMP_DIR, PRODUCTS_DIR]) {
    if (!fs.existsSync(dir)) {
        fs.mkdirSync(dir, { recursive: true });
    }
}

// Curated AI Human Model Library for Saree Draping
const AI_MODEL_LIBRARY = [
    {
        id: 'model_ananya',
        name: 'Ananya — Classic Studio Pose',
        style: 'Traditional Bridal & Silk',
        image_url: 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=768&q=85',
        description: 'Warm studio lighting, full-length standing pose ideal for zari borders and pallu showcase.'
    },
    {
        id: 'model_meera',
        name: 'Meera — Festive Grace',
        style: 'Festive & Soft Silk',
        image_url: 'https://images.unsplash.com/photo-1583391733956-6c78276477e2?auto=format&fit=crop&w=768&q=85',
        description: 'Natural daylight portrait highlighting saree pleats and rich fabric sheen.'
    },
    {
        id: 'model_kavya',
        name: 'Kavya — Contemporary Elegance',
        style: 'Cotton & Daily Handloom',
        image_url: 'https://images.unsplash.com/photo-1617627143750-d86bc21e42bb?auto=format&fit=crop&w=768&q=85',
        description: 'Clean minimal backdrop tailored for handloom cottons and pastel drapes.'
    },
    {
        id: 'model_divya',
        name: 'Divya — Heritage Temple',
        style: 'Kanchipuram & Zari',
        image_url: 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=768&q=85',
        description: 'Editorial full-body stance designed to preserve intricate temple borders.'
    }
];

const tryonUpload = multer({
    storage: multer.diskStorage({
        destination: (req, file, cb) => cb(null, AI_TRYON_TEMP_DIR),
        filename: (req, file, cb) => {
            const ext = path.extname(file.originalname || '.jpg') || '.jpg';
            cb(null, 'tryon-' + Date.now() + '-' + crypto.randomBytes(4).toString('hex') + ext);
        }
    }),
    limits: { fileSize: 8 * 1024 * 1024 }, // 8MB max
    fileFilter: (req, file, cb) => {
        if (/^image\/(jpeg|jpg|png|webp)$/i.test(file.mimetype)) {
            cb(null, true);
        } else {
            cb(new Error('Only JPG, PNG, or WEBP images are allowed.'));
        }
    }
});

async function ensureAiStudioTable(dbPromise) {
    try {
        await dbPromise.query(`
            CREATE TABLE IF NOT EXISTS \`ai_studio_generations\` (
                \`id\` int(10) unsigned NOT NULL AUTO_INCREMENT,
                \`product_id\` int(10) unsigned NOT NULL,
                \`source_type\` enum('admin_model','customer_tryon') NOT NULL DEFAULT 'admin_model',
                \`model_id\` varchar(100) DEFAULT NULL,
                \`garment_image_url\` varchar(500) NOT NULL,
                \`person_image_url\` varchar(500) NOT NULL,
                \`result_image_url\` varchar(500) DEFAULT NULL,
                \`provider\` varchar(50) DEFAULT NULL,
                \`status\` enum('processing','completed','failed') NOT NULL DEFAULT 'processing',
                \`error_message\` text DEFAULT NULL,
                \`is_approved_to_gallery\` tinyint(1) NOT NULL DEFAULT 0,
                \`session_id\` varchar(128) DEFAULT NULL,
                \`created_at\` datetime DEFAULT CURRENT_TIMESTAMP,
                \`updated_at\` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (\`id\`),
                KEY \`idx_ai_product\` (\`product_id\`),
                KEY \`idx_ai_session\` (\`session_id\`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        `);
    } catch (err) {
        console.warn('[AI Saree Studio] Table check warning:', err.message);
    }
}

function toImageDataUriOrUrl(imageUrl) {
    if (!imageUrl) return null;
    if (/^https?:\/\//i.test(imageUrl)) {
        return imageUrl;
    }
    const cleanRel = String(imageUrl).replace(/^\/+/, '');
    const localPath = path.join(__dirname, '../public', cleanRel);
    if (!fs.existsSync(localPath)) {
        return null;
    }
    const ext = path.extname(localPath).toLowerCase().replace('.', '') || 'jpeg';
    const mime = ext === 'jpg' ? 'image/jpeg' : `image/${ext}`;
    const b64 = fs.readFileSync(localPath).toString('base64');
    return `data:${mime};base64,${b64}`;
}

async function saveRemoteImageLocally(remoteUrl, targetDir, prefix = 'ai-saree') {
    if (String(remoteUrl || '').startsWith('data:')) {
        const m = remoteUrl.match(/^data:([^;]+);base64,(.+)$/);
        if (!m) throw new Error('Invalid base64 image returned by AI.');
        const mime = m[1];
        const buf = Buffer.from(m[2], 'base64');
        const ext = mime.includes('jpeg') || mime.includes('jpg') ? '.jpg' : (mime.includes('webp') ? '.webp' : '.png');
        const filename = `${prefix}-${Date.now()}-${crypto.randomBytes(4).toString('hex')}${ext}`;
        fs.writeFileSync(path.join(targetDir, filename), buf);
        return filename;
    }
    const resp = await fetch(remoteUrl);
    if (!resp.ok) {
        throw new Error(`Failed to download generated image (HTTP ${resp.status})`);
    }
    const arrayBuf = await resp.arrayBuffer();
    const buf = Buffer.from(arrayBuf);
    const contentType = resp.headers.get('content-type') || 'image/png';
    const ext = contentType.includes('jpeg') || contentType.includes('jpg') ? '.jpg' : (contentType.includes('webp') ? '.webp' : '.png');
    const filename = `${prefix}-${Date.now()}-${crypto.randomBytes(4).toString('hex')}${ext}`;
    const fullPath = path.join(targetDir, filename);
    fs.writeFileSync(fullPath, buf);
    return filename;
}

async function callFalFashnTryOn({ apiKey, personImage, garmentImage }) {
    const endpoint = 'https://queue.fal.run/fal-ai/fashn/tryon/v1.6';
    const submitRes = await fetch(endpoint, {
        method: 'POST',
        headers: {
            'Authorization': `Key ${apiKey}`,
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            model_image: personImage,
            garment_image: garmentImage,
            category: 'one-pieces',
            mode: 'quality',
            garment_photo_type: 'flat-lay',
            moderation_level: 'permissive',
            num_samples: 1
        })
    });

    const submitJson = await submitRes.json();
    if (!submitRes.ok) {
        throw new Error(submitJson.detail || submitJson.message || `Fal.ai error (${submitRes.status})`);
    }

    if (submitJson.images && submitJson.images[0]?.url) {
        return submitJson.images[0].url;
    }

    const statusUrl = submitJson.status_url;
    const responseUrl = submitJson.response_url;
    if (!statusUrl || !responseUrl) {
        throw new Error('Fal.ai did not return a valid queue URL.');
    }

    // Poll up to 90s
    for (let attempt = 0; attempt < 30; attempt++) {
        await new Promise(r => setTimeout(r, 3000));
        const stRes = await fetch(statusUrl, {
            headers: { 'Authorization': `Key ${apiKey}` }
        });
        const stJson = await stRes.json();
        if (stJson.status === 'COMPLETED') {
            const finalRes = await fetch(responseUrl, {
                headers: { 'Authorization': `Key ${apiKey}` }
            });
            const finalJson = await finalRes.json();
            if (finalJson.images && finalJson.images[0]?.url) {
                return finalJson.images[0].url;
            }
            throw new Error('Fal.ai completed without returning an image.');
        }
        if (stJson.status === 'FAILED') {
            throw new Error(stJson.error || 'Fal.ai generation failed.');
        }
    }
    throw new Error('AI generation timed out. Please try again.');
}

async function callReplicateIdmVton({ apiKey, personImage, garmentImage, productName }) {
    const createRes = await fetch('https://api.replicate.com/v1/predictions', {
        method: 'POST',
        headers: {
            'Authorization': `Bearer ${apiKey}`,
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            version: 'c871bb9b046607b680449ecbae55fd8c6d945e0a1948644bf2361b3d021d3ff4',
            input: {
                human_img: personImage,
                garm_img: garmentImage,
                garment_des: `Traditional Indian saree (${productName || 'silk handloom saree'}), preserving exact original saree colors, zari borders, pallu patterns, and woven motifs`,
                category: 'dresses',
                steps: 30
            }
        })
    });

    const pred = await createRes.json();
    if (!createRes.ok) {
        throw new Error(pred.detail || pred.title || `Replicate API error (${createRes.status})`);
    }

    let getUrl = pred.urls?.get;
    if (!getUrl) throw new Error('Replicate did not return a prediction status URL.');

    for (let attempt = 0; attempt < 30; attempt++) {
        await new Promise(r => setTimeout(r, 3000));
        const pollRes = await fetch(getUrl, {
            headers: { 'Authorization': `Bearer ${apiKey}` }
        });
        const pollJson = await pollRes.json();
        if (pollJson.status === 'succeeded') {
            const out = Array.isArray(pollJson.output) ? pollJson.output[0] : pollJson.output;
            if (!out) throw new Error('Replicate succeeded with empty output.');
            return out;
        }
        if (pollJson.status === 'failed' || pollJson.status === 'canceled') {
            throw new Error(pollJson.error || 'Replicate generation failed.');
        }
    }
    throw new Error('AI generation timed out. Please try again.');
}

async function uploadToGradio(spaceBase, imageUrl, hfToken) {
    let buffer;
    let filename = 'image.jpg';
    let mimeType = 'image/jpeg';

    if (/^https?:\/\//i.test(imageUrl)) {
        const res = await fetch(imageUrl);
        if (!res.ok) throw new Error(`Failed to fetch image for AI upload (HTTP ${res.status})`);
        buffer = Buffer.from(await res.arrayBuffer());
        mimeType = res.headers.get('content-type') || 'image/jpeg';
    } else {
        const cleanRel = String(imageUrl).replace(/^\/+/, '');
        const localPath = path.join(__dirname, '../public', cleanRel);
        if (!fs.existsSync(localPath)) throw new Error('Local image file not found: ' + cleanRel);
        buffer = fs.readFileSync(localPath);
        filename = path.basename(localPath);
        const ext = path.extname(localPath).toLowerCase().replace('.', '');
        mimeType = ext === 'png' ? 'image/png' : (ext === 'webp' ? 'image/webp' : 'image/jpeg');
    }

    const fd = new FormData();
    fd.append('files', new Blob([buffer], { type: mimeType }), filename);

    const headers = {};
    if (hfToken) headers['Authorization'] = `Bearer ${hfToken}`;

    const upRes = await fetch(`${spaceBase}/upload`, { method: 'POST', headers, body: fd });
    if (!upRes.ok) throw new Error(`Hugging Face upload failed (HTTP ${upRes.status})`);
    const paths = await upRes.json();
    if (!Array.isArray(paths) || !paths[0]) throw new Error('Hugging Face upload returned empty path.');
    return paths[0];
}

async function callHuggingFaceIdmVton({ apiKey, personImageUrl, garmentImageUrl, productName }) {
    const spaceBase = 'https://yisol-idm-vton.hf.space';
    const hfToken = (apiKey && apiKey.startsWith('hf_')) ? apiKey : '';

    const [personPath, garmentPath] = await Promise.all([
        uploadToGradio(spaceBase, personImageUrl, hfToken),
        uploadToGradio(spaceBase, garmentImageUrl, hfToken)
    ]);

    const headers = { 'Content-Type': 'application/json' };
    if (hfToken) headers['Authorization'] = `Bearer ${hfToken}`;

    const callRes = await fetch(`${spaceBase}/call/tryon`, {
        method: 'POST',
        headers,
        body: JSON.stringify({
            data: [
                { background: { path: personPath, meta: { _type: 'gradio.FileData' } }, layers: [], composite: null },
                { path: garmentPath, meta: { _type: 'gradio.FileData' } },
                `Traditional Indian saree (${productName || 'silk saree'}), preserving original colors, zari borders, pallu patterns`,
                true,
                false,
                30,
                42
            ]
        })
    });

    const callJson = await callRes.json();
    if (!callRes.ok || !callJson.event_id) {
        throw new Error(callJson.detail || callJson.message || 'Free Hugging Face AI queue is busy. Please try again in a moment.');
    }

    const sseRes = await fetch(`${spaceBase}/call/tryon/${callJson.event_id}`, { headers });
    if (!sseRes.ok) {
        throw new Error(`Hugging Face AI stream failed (HTTP ${sseRes.status})`);
    }

    const sseText = await sseRes.text();
    const lines = sseText.split(/\r?\n/);
    let currentEvent = '';
    for (const line of lines) {
        if (line.startsWith('event:')) {
            currentEvent = line.slice(6).trim();
        } else if (line.startsWith('data:')) {
            const payloadStr = line.slice(5).trim();
            if (currentEvent === 'error') {
                const detail = (payloadStr && payloadStr !== 'null') ? payloadStr : 'Anonymous ZeroGPU quota is full. Please paste a free Hugging Face token (hf_...) from https://huggingface.co/settings/tokens in Admin → AI Saree Studio → API Key (or switch to Free Google Gemini).';
                throw new Error('Hugging Face AI notice: ' + detail);
            }
            if (currentEvent === 'complete') {
                const arr = JSON.parse(payloadStr);
                const out = arr && arr[0];
                if (out && out.url) return out.url;
                if (out && out.path) return `${spaceBase}/file=${out.path}`;
                throw new Error('Hugging Face AI completed without returning an image.');
            }
        }
    }
    throw new Error('Free Hugging Face AI did not return a completed image. Please retry.');
}

async function callGeminiVirtualTryOn({ apiKey, personImageUrl, garmentImageUrl, productName }) {
    async function toInlinePart(imgUrl) {
        if (/^https?:\/\//i.test(imgUrl)) {
            const r = await fetch(imgUrl);
            if (!r.ok) throw new Error('Failed to load image for Gemini AI');
            const mime = r.headers.get('content-type') || 'image/jpeg';
            const b64 = Buffer.from(await r.arrayBuffer()).toString('base64');
            return { inlineData: { mimeType: mime, data: b64 } };
        }
        const cleanRel = String(imgUrl).replace(/^\/+/, '');
        const localPath = path.join(__dirname, '../public', cleanRel);
        if (!fs.existsSync(localPath)) throw new Error('Image not found: ' + cleanRel);
        const ext = path.extname(localPath).toLowerCase().replace('.', '');
        const mime = ext === 'png' ? 'image/png' : (ext === 'webp' ? 'image/webp' : 'image/jpeg');
        return { inlineData: { mimeType: mime, data: fs.readFileSync(localPath).toString('base64') } };
    }

    const [personPart, garmentPart] = await Promise.all([
        toInlinePart(personImageUrl),
        toInlinePart(garmentImageUrl)
    ]);

    const prompt = `Generate a photorealistic full-body studio photograph of the person in the first image wearing the exact Indian saree shown in the second image (${productName || 'silk saree'}). Preserve the person's face, skin tone, hair, and pose, and strictly preserve the saree's exact original colors, zari border, pallu design, and woven patterns.`;

    const url = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-image:generateContent?key=${encodeURIComponent(apiKey)}`;
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            contents: [{ parts: [{ text: prompt }, personPart, garmentPart] }],
            generationConfig: { responseModalities: ['TEXT', 'IMAGE'] }
        })
    });
    const json = await res.json();
    if (!res.ok) {
        throw new Error(json.error?.message || `Gemini API error (${res.status})`);
    }
    const parts = json.candidates?.[0]?.content?.parts || [];
    const imgPart = parts.find(p => p.inlineData && p.inlineData.data);
    if (!imgPart) {
        throw new Error('Gemini did not return an image. Please try another photo or model.');
    }
    const mime = imgPart.inlineData.mimeType || 'image/png';
    return `data:${mime};base64,${imgPart.inlineData.data}`;
}

async function callPollinationsSareeGenerator({ personImageUrl, garmentImageUrl, productName, productDesc, modelObj }) {
    const modelStyle = modelObj
        ? `${modelObj.name.replace(/—.*/, '').trim()}, Indian woman in ${modelObj.style} studio pose, ${modelObj.description}`
        : 'graceful Indian woman standing full-length in a luxury boutique studio';

    const cleanDesc = String(productDesc || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 180);
    const seed = Math.floor(Math.random() * 999999) + 1;

    const prompt = [
        `Photorealistic full-body fashion catalog photograph of ${modelStyle}`,
        `wearing a traditional Indian ${productName || 'silk handloom saree'}`,
        cleanDesc ? `featuring ${cleanDesc}` : 'with authentic woven zari border, intricate pallu design, and neat pleats',
        'soft natural studio lighting, sharp textile details, high fashion editorial photography, 8k'
    ].join(', ');

    const url = `https://image.pollinations.ai/prompt/${encodeURIComponent(prompt)}?width=768&height=1024&nologo=true&model=flux&seed=${seed}`;
    let resp;
    for (let attempt = 0; attempt < 3; attempt++) {
        resp = await fetch(url);
        if (resp.ok && (resp.headers.get('content-type') || '').startsWith('image/')) {
            break;
        }
        await new Promise(r => setTimeout(r, 2000));
    }
    if (!resp || !resp.ok) {
        throw new Error(`Free AI generator is temporarily busy (HTTP ${resp ? resp.status : 'timeout'}). Please click Generate again.`);
    }
    const contentType = resp.headers.get('content-type') || '';
    if (!contentType.startsWith('image/')) {
        throw new Error('Free AI generator did not return an image. Please click Generate again.');
    }
    const buf = Buffer.from(await resp.arrayBuffer());
    const ext = contentType.includes('png') ? '.png' : '.jpg';
    return { buf, ext };
}

async function runVirtualTryOn({ settings, personImageUrl, garmentImageUrl, productName, productDesc, modelObj }) {
    const provider = settings.ai_studio_provider || 'free_pollinations';
    const apiKey = (settings.ai_studio_api_key || '').trim()
        || (provider === 'fal_fashn' ? (process.env.FAL_KEY || '')
            : (provider === 'replicate_idm_vton' ? (process.env.REPLICATE_API_TOKEN || '')
                : (provider === 'gemini_image' ? (process.env.GEMINI_API_KEY || '') : (process.env.HF_TOKEN || ''))));

    if (provider === 'free_pollinations') {
        const { buf, ext } = await callPollinationsSareeGenerator({
            personImageUrl,
            garmentImageUrl,
            productName,
            productDesc,
            modelObj
        });
        return { provider, directBuffer: buf, directExt: ext };
    }

    if (provider === 'hf_idm_vton') {
        const remoteResultUrl = await callHuggingFaceIdmVton({
            apiKey,
            personImageUrl,
            garmentImageUrl,
            productName
        });
        return { provider, remoteResultUrl };
    }

    if (!apiKey) {
        throw new Error(
            'API key is not configured for this provider. Please paste your API key in Admin → AI Saree Studio.'
        );
    }

    if (provider === 'gemini_image') {
        const remoteResultUrl = await callGeminiVirtualTryOn({
            apiKey,
            personImageUrl,
            garmentImageUrl,
            productName
        });
        return { provider, remoteResultUrl };
    }

    const personInput = toImageDataUriOrUrl(personImageUrl);
    const garmentInput = toImageDataUriOrUrl(garmentImageUrl);

    if (!personInput) throw new Error('Model / customer photograph could not be read.');
    if (!garmentInput) throw new Error('Original saree product image could not be read.');

    let remoteResultUrl;
    if (provider === 'fal_fashn') {
        remoteResultUrl = await callFalFashnTryOn({ apiKey, personImage: personInput, garmentImage: garmentInput });
    } else {
        remoteResultUrl = await callReplicateIdmVton({ apiKey, personImage: personInput, garmentImage: garmentInput, productName });
    }

    return { provider, remoteResultUrl };
}

function registerAiStudioRoutes(app, { requireAdmin, models, renderView, commonViewData }) {
    const dbPromise = models.dbPromise;

    // 1. Admin AI Saree Studio Page
    app.get('/admin/ai-studio', requireAdmin, async (req, res) => {
        try {
            const common = await commonViewData(req);
            const products = await models.getProducts();
            await models.attachVariantsAndMedia(products);

            let generations = [];
            try {
                const [rows] = await dbPromise.query(`
                    SELECT g.*, p.name AS product_name, p.slug AS product_slug
                    FROM ai_studio_generations g
                    LEFT JOIN products p ON p.id = g.product_id
                    WHERE g.source_type = 'admin_model'
                    ORDER BY g.id DESC
                    LIMIT 24
                `);
                generations = rows || [];
            } catch (e) {
                console.warn('[AI Saree Studio] History fetch warning:', e.message);
            }

            res.send(renderView('admin/ai_studio/index', {
                ...common,
                products,
                modelLibrary: AI_MODEL_LIBRARY,
                generations
            }));
        } catch (err) {
            res.status(500).send('AI Saree Studio Error: ' + err.message);
        }
    });

    // 2. Admin Save AI Provider Key
    app.post('/admin/ai-studio/settings', requireAdmin, async (req, res) => {
        try {
            const { ai_studio_provider, ai_studio_api_key } = req.body;
            const pairs = [
                ['ai_studio_provider', ai_studio_provider || 'hf_idm_vton'],
                ['ai_studio_api_key', (ai_studio_api_key || '').trim()]
            ];
            for (const [k, v] of pairs) {
                await dbPromise.query(
                    'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                    [k, v]
                );
            }
            req.session.flash_success = 'AI Saree Studio provider settings saved!';
        } catch (err) {
            req.session.flash_error = 'Error saving AI settings: ' + err.message;
        }
        res.redirect('/admin/ai-studio');
    });

    // 3. Admin Generate AI Saree Model Image
    app.post('/admin/ai-studio/generate', requireAdmin, async (req, res) => {
        let genId = null;
        try {
            const { product_id, garment_image_url, model_id } = req.body;
            const product = await models.getProductBySlugOrId(product_id);
            if (!product) {
                return res.status(404).json({ status: 'error', message: 'Selected saree product not found.' });
            }

            const modelObj = AI_MODEL_LIBRARY.find(m => m.id === model_id);
            if (!modelObj) {
                return res.status(400).json({ status: 'error', message: 'Please select a valid human model from the library.' });
            }

            const sareeImg = garment_image_url || product.image_url;
            if (!sareeImg) {
                return res.status(400).json({ status: 'error', message: 'This product does not have an image to drape.' });
            }

            const settings = await models.getSettings();
            const [ins] = await dbPromise.query(
                `INSERT INTO ai_studio_generations (product_id, source_type, model_id, garment_image_url, person_image_url, status, session_id)
                 VALUES (?, 'admin_model', ?, ?, ?, 'processing', ?)`,
                [product.id, modelObj.id, sareeImg, modelObj.image_url, req.sessionID || null]
            );
            genId = ins.insertId;

            const { provider, remoteResultUrl, directBuffer, directExt } = await runVirtualTryOn({
                settings,
                personImageUrl: modelObj.image_url,
                garmentImageUrl: sareeImg,
                productName: product.name,
                productDesc: product.description,
                modelObj
            });

            let savedFilename;
            if (directBuffer) {
                savedFilename = `studio-p${product.id}-${Date.now()}-${crypto.randomBytes(4).toString('hex')}${directExt || '.jpg'}`;
                fs.writeFileSync(path.join(AI_STUDIO_DIR, savedFilename), directBuffer);
            } else {
                savedFilename = await saveRemoteImageLocally(remoteResultUrl, AI_STUDIO_DIR, `studio-p${product.id}`);
            }
            const localResultUrl = `uploads/ai_studio/${savedFilename}`;
            await persistFileToDb(
                dbPromise,
                path.join(AI_STUDIO_DIR, savedFilename),
                localResultUrl,
                /\.png$/i.test(savedFilename) ? 'image/png' : 'image/jpeg'
            );

            await dbPromise.query(
                `UPDATE ai_studio_generations SET result_image_url = ?, provider = ?, status = 'completed' WHERE id = ?`,
                [localResultUrl, provider, genId]
            );

            res.json({
                status: 'success',
                generation_id: genId,
                result_url: '/' + localResultUrl,
                relative_url: localResultUrl,
                product_id: product.id
            });
        } catch (err) {
            if (genId) {
                await dbPromise.query(
                    `UPDATE ai_studio_generations SET status = 'failed', error_message = ? WHERE id = ?`,
                    [err.message, genId]
                ).catch(() => {});
            }
            res.status(400).json({ status: 'error', message: err.message });
        }
    });

    // 4. Admin Approve & Save Generated Image into Existing Product Gallery (product_media)
    app.post('/admin/ai-studio/approve', requireAdmin, async (req, res) => {
        try {
            const { generation_id } = req.body;
            const [rows] = await dbPromise.query('SELECT * FROM ai_studio_generations WHERE id = ? LIMIT 1', [generation_id]);
            const gen = rows && rows[0];
            if (!gen || !gen.result_image_url) {
                return res.status(404).json({ status: 'error', message: 'Generated image not found.' });
            }

            const srcPath = path.join(__dirname, '../public', gen.result_image_url.replace(/^\/+/, ''));
            if (!fs.existsSync(srcPath)) {
                return res.status(404).json({ status: 'error', message: 'Generated file no longer exists on disk.' });
            }

            const ext = path.extname(srcPath) || '.png';
            const galleryFilename = `ai-model-${gen.product_id}-${Date.now()}${ext}`;
            const destPath = path.join(PRODUCTS_DIR, galleryFilename);
            fs.copyFileSync(srcPath, destPath);
            const galleryRelUrl = `uploads/products/${galleryFilename}`;
            await persistFileToDb(
                dbPromise,
                destPath,
                galleryRelUrl,
                /\.png$/i.test(galleryFilename) ? 'image/png' : 'image/jpeg'
            );

            await dbPromise.query(
                `INSERT INTO product_media (product_id, variant_id, media_url, media_type, is_active, is_primary, sort_order, created_at, updated_at)
                 VALUES (?, NULL, ?, 'image', 1, 0, 99, NOW(), NOW())`,
                [gen.product_id, galleryRelUrl]
            );

            await dbPromise.query('UPDATE ai_studio_generations SET is_approved_to_gallery = 1 WHERE id = ?', [gen.id]);

            res.json({
                status: 'success',
                message: 'Approved image saved directly to product gallery!',
                gallery_url: '/' + galleryRelUrl
            });
        } catch (err) {
            res.status(500).json({ status: 'error', message: err.message });
        }
    });

    // 5. Customer Virtual Try-On: Get AI Model Library
    app.get('/api/ai-tryon/models', (req, res) => {
        res.json({ status: 'success', models: AI_MODEL_LIBRARY });
    });

    // 6. Customer Virtual Try-On: Generate Preview
    app.post('/api/ai-tryon/generate', tryonUpload.single('customer_photo'), async (req, res) => {
        let genId = null;
        try {
            const { product_id, garment_image_url, model_id } = req.body;
            const product = await models.getProductBySlugOrId(product_id);
            if (!product) {
                return res.status(404).json({ status: 'error', message: 'Saree product not found.' });
            }

            let personImageUrl = null;
            let usedModelId = null;

            if (req.file) {
                personImageUrl = `uploads/ai_tryon_temp/${req.file.filename}`;
            } else if (model_id) {
                const modelObj = AI_MODEL_LIBRARY.find(m => m.id === model_id);
                if (modelObj) {
                    personImageUrl = modelObj.image_url;
                    usedModelId = modelObj.id;
                }
            }

            if (!personImageUrl) {
                return res.status(400).json({ status: 'error', message: 'Please upload your full-body photo or choose an AI human model.' });
            }

            const sareeImg = garment_image_url || product.image_url;
            if (!sareeImg) {
                return res.status(400).json({ status: 'error', message: 'No saree image available for this product.' });
            }

            const settings = await models.getSettings();
            const [ins] = await dbPromise.query(
                `INSERT INTO ai_studio_generations (product_id, source_type, model_id, garment_image_url, person_image_url, status, session_id)
                 VALUES (?, 'customer_tryon', ?, ?, ?, 'processing', ?)`,
                [product.id, usedModelId, sareeImg, personImageUrl, req.sessionID || null]
            );
            genId = ins.insertId;

            const modelObjForPrompt = usedModelId ? AI_MODEL_LIBRARY.find(m => m.id === usedModelId) : null;
            const { provider, remoteResultUrl, directBuffer, directExt } = await runVirtualTryOn({
                settings,
                personImageUrl,
                garmentImageUrl: sareeImg,
                productName: product.name,
                productDesc: product.description,
                modelObj: modelObjForPrompt
            });

            let savedFilename;
            if (directBuffer) {
                savedFilename = `tryon-res-p${product.id}-${Date.now()}-${crypto.randomBytes(4).toString('hex')}${directExt || '.jpg'}`;
                fs.writeFileSync(path.join(AI_TRYON_TEMP_DIR, savedFilename), directBuffer);
            } else {
                savedFilename = await saveRemoteImageLocally(remoteResultUrl, AI_TRYON_TEMP_DIR, `tryon-res-p${product.id}`);
            }
            const localResultUrl = `uploads/ai_tryon_temp/${savedFilename}`;

            await dbPromise.query(
                `UPDATE ai_studio_generations SET result_image_url = ?, provider = ?, status = 'completed' WHERE id = ?`,
                [localResultUrl, provider, genId]
            );

            res.json({
                status: 'success',
                generation_id: genId,
                result_url: '/' + localResultUrl,
                uploaded_photo_url: req.file ? '/' + personImageUrl : null
            });
        } catch (err) {
            if (genId) {
                await dbPromise.query(
                    `UPDATE ai_studio_generations SET status = 'failed', error_message = ? WHERE id = ?`,
                    [err.message, genId]
                ).catch(() => {});
            }
            res.status(400).json({ status: 'error', message: err.message });
        }
    });

    // 7. Customer Privacy Deletion: Permanently delete uploaded photo & generated preview
    app.post('/api/ai-tryon/delete', async (req, res) => {
        try {
            const { generation_id } = req.body;
            if (!generation_id) {
                return res.status(400).json({ status: 'error', message: 'Missing generation ID.' });
            }

            const [rows] = await dbPromise.query(
                `SELECT * FROM ai_studio_generations WHERE id = ? AND source_type = 'customer_tryon' LIMIT 1`,
                [generation_id]
            );
            const gen = rows && rows[0];
            if (!gen) {
                return res.status(404).json({ status: 'error', message: 'Record not found.' });
            }

            if (gen.session_id && req.sessionID && gen.session_id !== req.sessionID && !req.session?.admin_logged_in) {
                return res.status(403).json({ status: 'error', message: 'Unauthorized deletion request.' });
            }

            for (const rel of [gen.person_image_url, gen.result_image_url]) {
                if (rel && rel.startsWith('uploads/ai_tryon_temp/')) {
                    const fp = path.join(__dirname, '../public', rel);
                    if (fs.existsSync(fp)) {
                        fs.unlinkSync(fp);
                    }
                }
            }

            await dbPromise.query('DELETE FROM ai_studio_generations WHERE id = ?', [gen.id]);
            res.json({ status: 'success', message: 'Your uploaded photo and AI preview have been permanently deleted.' });
        } catch (err) {
            res.status(500).json({ status: 'error', message: err.message });
        }
    });
}

module.exports = {
    AI_MODEL_LIBRARY,
    ensureAiStudioTable,
    registerAiStudioRoutes
};
