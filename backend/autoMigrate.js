const fs = require('fs');
const path = require('path');
const db = require('./db');

function splitSqlStatements(sql) {
    const rawStatements = [];
    let current = '';
    let inString = false;
    let stringChar = '';

    for (let i = 0; i < sql.length; i++) {
        const c = sql[i];
        const next = sql[i + 1];

        if (!inString) {
            if (c === '-' && next === '-') {
                const endLine = sql.indexOf('\n', i);
                i = endLine === -1 ? sql.length : endLine;
                continue;
            }
            if (c === '/' && next === '*') {
                const endBlock = sql.indexOf('*/', i);
                i = endBlock === -1 ? sql.length : endBlock + 1;
                continue;
            }
            if (c === "'" || c === '"' || c === '`') {
                inString = true;
                stringChar = c;
                current += c;
                continue;
            }
            if (c === ';') {
                const trimmed = current.trim();
                if (trimmed) rawStatements.push(trimmed);
                current = '';
                continue;
            }
            current += c;
        } else {
            if (c === '\\') {
                current += c + (next || '');
                i++;
                continue;
            }
            if (c === stringChar) {
                inString = false;
            }
            current += c;
        }
    }
    if (current.trim()) rawStatements.push(current.trim());
    return rawStatements;
}

async function autoMigrate() {
    const dbPromise = db.promise();
    const requiredTables = [
        'settings',
        'users',
        'categories',
        'subcategories',
        'products',
        'product_variants',
        'product_media',
        'orders',
        'order_items',
        'banners',
        'blogs',
        'faqs',
        'testimonials'
    ];

    try {
        console.log('[AutoMigrate] Checking remote database schema...');
        const [existingRows] = await dbPromise.query("SHOW TABLES");
        const existingTables = new Set(existingRows.map(r => Object.values(r)[0].toLowerCase()));
        
        const missingTables = requiredTables.filter(t => !existingTables.has(t.toLowerCase()));

        if (missingTables.length === 0) {
            console.log('[AutoMigrate] All core tables verified in database. Checking branding settings...');
            try {
                const [pRows] = await dbPromise.query("SELECT `value` FROM settings WHERE `key` = 'phone_no' LIMIT 1");
                const currentPhone = pRows && pRows[0] ? String(pRows[0].value || '') : '';
                if (!currentPhone || currentPhone.includes('9789296751')) {
                    const brandUpdates = [
                        ['business_name', 'Aalayam360'],
                        ['short_name', 'Aalayam360'],
                        ['business_logo', 'uploads/settings/aalayam360_logo.jpg'],
                        ['favicon', 'uploads/settings/aalayam360_logo.jpg'],
                        ['home_why_choose_title', 'Why Choose Aalayam360?'],
                        ['about_store_title', 'About Aalayam360'],
                        ['contact_us_heading_text', 'Get in Touch with Aalayam360'],
                        ['phone_no', '9087590967'],
                        ['about_store_phone', '9087590967'],
                        ['whatsapp_no', '919087590967'],
                        ['about_store_whatsapp', '919087590967'],
                        ['social_whatsapp', '919087590967'],
                        ['whatsapp_support_number', '919087590967'],
                        ['business_address', 'Salem, Tamil Nadu'],
                        ['about_store_address', 'Salem, Tamil Nadu'],
                        ['location_link', 'https://maps.google.com/?q=Salem+Tamil+Nadu'],
                        ['about_store_map_link', 'https://maps.google.com/?q=Salem+Tamil+Nadu'],
                        ['google_map_embed', 'https://maps.google.com/maps?q=Salem+Tamil+Nadu&t=&z=13&ie=UTF8&iwloc=&output=embed'],
                        ['about_store_map_embed', 'https://maps.google.com/maps?q=Salem+Tamil+Nadu&t=&z=13&ie=UTF8&iwloc=&output=embed'],
                        ['about_store_locations', JSON.stringify([{
                            name: 'Flagship Showroom (Salem)',
                            address: 'Salem, Tamil Nadu',
                            timings: 'Monday - Sunday: 9:00 AM - 9:00 PM',
                            map_link: 'https://maps.google.com/?q=Salem+Tamil+Nadu',
                            map_embed: 'https://maps.google.com/maps?q=Salem+Tamil+Nadu&t=&z=13&ie=UTF8&iwloc=&output=embed',
                            phone: '9087590967',
                            whatsapp: '919087590967'
                        }])]
                    ];
                    for (const [k, v] of brandUpdates) {
                        await dbPromise.query('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)', [k, v]);
                    }
                    console.log('[AutoMigrate] Updated branding, mobile (9087590967), and address (Salem, Tamil Nadu) to Aalayam360.');
                }
                await dbPromise.query("INSERT INTO settings (`key`, `value`) VALUES ('ai_studio_provider', 'free_pollinations') ON DUPLICATE KEY UPDATE `value` = IF(`value` IN ('', 'hf_idm_vton', 'gemini_image'), 'free_pollinations', `value`)");

                // Ensure banner_size column exists on banners table
                const [bCols] = await dbPromise.query("SHOW COLUMNS FROM banners LIKE 'banner_size'");
                if (!bCols || bCols.length === 0) {
                    await dbPromise.query("ALTER TABLE banners ADD COLUMN banner_size VARCHAR(100) NULL AFTER position");
                    console.log('[AutoMigrate] Added banner_size column to banners table.');
                }

                // Seed default banners automatically if banners table is empty
                const [bCountRows] = await dbPromise.query('SELECT COUNT(*) as cnt FROM banners');
                if ((bCountRows[0]?.cnt || 0) === 0) {
                    const defaultBanners = [
                        ['Kanchipuram Kotta Cotton Sarees – Timeless Traditional Elegance', 'hero_section', 'uploads/banners/1792256260_2e7797b550d005a4a588.jpg', 'image', '/collections/new-arrivals', 1],
                        ['Aalayam360 Royal Silk Collection', 'hero_section', 'uploads/banners/1792256451_970f59219b93b6f8c8b7.jpg', 'image', '/collections/best-sellers', 1],
                        ['Exclusive Festive Sarees', 'secondary-banner-carousel', 'uploads/banners/1792256432_76c94968dbe895206f1d.jpg', 'image', '/category/silk', 1],
                        ['Timeless Traditional Elegance', 'secondary-banner-carousel', 'uploads/banners/1792256292_b925d05a6ab280291f8d.jpg', 'image', '/category/cottons', 1],
                        ['Diwali Silk & Festive Offers', 'diwali-dropdownvideo-banner', 'uploads/banners/1792256338_98d132610e2105380f00.jpg', 'image', '/collections', 1]
                    ];
                    for (const b of defaultBanners) {
                        await dbPromise.query(
                            'INSERT INTO banners (title, position, media_url, media_type, link_url, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())',
                            b
                        );
                    }
                    console.log('[AutoMigrate] Seeded 5 default banners.');
                }
            } catch (brandErr) {
                console.warn('[AutoMigrate] Branding sync warning:', brandErr.message);
            }
            return;
        }

        console.log(`[AutoMigrate] Missing tables detected: [${missingTables.join(', ')}]. Starting automatic schema migration...`);
        const sqlPath = path.join(__dirname, 'schema.sql');
        if (!fs.existsSync(sqlPath)) {
            console.warn('[AutoMigrate] Warning: schema.sql not found at', sqlPath);
            return;
        }

        // Disable foreign key constraints during import to prevent dependency errors
        try {
            await dbPromise.query('SET FOREIGN_KEY_CHECKS = 0');
        } catch (e) {
            console.warn('[AutoMigrate] Warning setting FOREIGN_KEY_CHECKS=0:', e.message);
        }

        const sql = fs.readFileSync(sqlPath, 'utf8');
        const statements = splitSqlStatements(sql);
        console.log(`[AutoMigrate] Executing ${statements.length} SQL schema/seed statements with FOREIGN_KEY_CHECKS=0...`);

        for (let stmt of statements) {
            if (!stmt || stmt.length === 0) continue;
            // Never drop tables
            if (/^\s*DROP TABLE/i.test(stmt)) continue;

            // Use INSERT IGNORE to prevent duplicate key errors on re-run
            if (/^\s*INSERT INTO/i.test(stmt)) {
                stmt = stmt.replace(/^\s*INSERT INTO/i, 'INSERT IGNORE INTO');
            }

            try {
                await dbPromise.query(stmt);
            } catch (err) {
                if (!err.message.includes('already exists') && !err.message.includes('Duplicate entry')) {
                    console.warn('[AutoMigrate] Notice on statement:', err.message);
                }
            }
        }

        // Re-enable foreign key constraints
        try {
            await dbPromise.query('SET FOREIGN_KEY_CHECKS = 1');
        } catch (e) {
            console.warn('[AutoMigrate] Warning restoring FOREIGN_KEY_CHECKS=1:', e.message);
        }

        // Verification
        const [verifyRows] = await dbPromise.query("SHOW TABLES");
        const verifiedTables = new Set(verifyRows.map(r => Object.values(r)[0].toLowerCase()));
        const stillMissing = requiredTables.filter(t => !verifiedTables.has(t.toLowerCase()));

        if (stillMissing.length === 0) {
            console.log('[AutoMigrate] Database schema migration successfully verified! All tables ready.');
        } else {
            console.warn('[AutoMigrate] Some tables still missing after migration:', stillMissing.join(', '));
        }
    } catch (err) {
        console.error('[AutoMigrate] Auto-migration error:', err.message || err.code || String(err));
        try {
            await dbPromise.query('SET FOREIGN_KEY_CHECKS = 1');
        } catch {}
    }
}

module.exports = { autoMigrate, splitSqlStatements };
