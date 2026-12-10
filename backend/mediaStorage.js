const fs = require('fs');
const path = require('path');

/**
 * Ensures the `uploaded_media` table exists in MySQL so uploaded files survive
 * ephemeral container restarts (e.g. Render 15-minute spin-down).
 */
async function ensureMediaTable(dbPromise) {
    try {
        await dbPromise.query(`
            CREATE TABLE IF NOT EXISTS \`uploaded_media\` (
                \`id\` int(10) unsigned NOT NULL AUTO_INCREMENT,
                \`file_path\` varchar(255) NOT NULL,
                \`mime_type\` varchar(100) NOT NULL DEFAULT 'application/octet-stream',
                \`file_size\` int(10) unsigned NOT NULL DEFAULT 0,
                \`data\` longblob NOT NULL,
                \`created_at\` datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (\`id\`),
                UNIQUE KEY \`uniq_file_path\` (\`file_path\`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        `);
    } catch (err) {
        console.warn('[MediaStorage] Table check warning:', err.message);
    }
}

function normalizeRelPath(relPath) {
    return String(relPath || '')
        .replace(/\\/g, '/')
        .replace(/^\/+/, '');
}

/**
 * Persists an uploaded file (from disk) into MySQL `uploaded_media`.
 * Never throws so an oversized file or transient DB hiccup won't break the upload route.
 */
async function persistFileToDb(dbPromise, localFilePath, relPath, mimeType = 'application/octet-stream') {
    const cleanRel = normalizeRelPath(relPath);
    if (!cleanRel || !localFilePath) return false;
    try {
        const buffer = await fs.promises.readFile(localFilePath);
        await dbPromise.query(
            `INSERT INTO uploaded_media (file_path, mime_type, file_size, data, created_at)
             VALUES (?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE mime_type = VALUES(mime_type), file_size = VALUES(file_size), data = VALUES(data)`,
            [cleanRel, mimeType || 'application/octet-stream', buffer.length, buffer]
        );
        return true;
    } catch (err) {
        console.warn(`[MediaStorage] Failed to persist ${cleanRel} to DB:`, err.message);
        return false;
    }
}

/**
 * Persists a multer file object saved under `public/<relPath>`.
 */
async function persistMulterFile(dbPromise, file, relPath) {
    if (!file || !file.path) return false;
    return persistFileToDb(dbPromise, file.path, relPath, file.mimetype);
}

/**
 * Removes a file from `uploaded_media` when its parent record is deleted or replaced.
 */
async function deletePersistedFile(dbPromise, relPath) {
    const cleanRel = normalizeRelPath(relPath);
    if (!cleanRel) return;
    try {
        await dbPromise.query('DELETE FROM uploaded_media WHERE file_path = ?', [cleanRel]);
    } catch (err) {
        console.warn(`[MediaStorage] Failed to delete ${cleanRel} from DB:`, err.message);
    }
}

/**
 * Express middleware mounted after `express.static(.../public/uploads)`.
 * When a file is missing from the ephemeral disk, restores it from MySQL and serves it.
 */
function createUploadFallbackMiddleware(dbPromise, publicUploadsDir) {
    const resolvedUploadsRoot = path.resolve(publicUploadsDir);

    return async (req, res, next) => {
        if (req.method !== 'GET' && req.method !== 'HEAD') {
            return next();
        }

        const subPath = normalizeRelPath(decodeURIComponent(req.path || ''));
        if (!subPath || subPath.includes('..')) {
            return next();
        }

        const relPath = subPath.startsWith('uploads/') ? subPath : `uploads/${subPath}`;

        try {
            const [rows] = await dbPromise.query(
                'SELECT mime_type, data FROM uploaded_media WHERE file_path = ? LIMIT 1',
                [relPath]
            );
            if (!rows || rows.length === 0 || !rows[0].data) {
                return next();
            }

            const { mime_type, data } = rows[0];

            // Warm the local disk cache asynchronously so subsequent requests hit express.static
            const diskTarget = path.resolve(resolvedUploadsRoot, subPath.replace(/^uploads\//, ''));
            if (diskTarget.startsWith(resolvedUploadsRoot + path.sep)) {
                fs.promises
                    .mkdir(path.dirname(diskTarget), { recursive: true })
                    .then(() => fs.promises.writeFile(diskTarget, data))
                    .catch(() => {});
            }

            res.setHeader('Content-Type', mime_type || 'application/octet-stream');
            res.setHeader('Cache-Control', 'public, max-age=31536000, immutable');
            if (req.method === 'HEAD') {
                res.setHeader('Content-Length', data.length);
                return res.status(200).end();
            }
            return res.status(200).send(data);
        } catch (err) {
            console.warn(`[MediaStorage] Fallback lookup failed for ${relPath}:`, err.message);
            return next();
        }
    };
}

/**
 * Restores any files stored in `uploaded_media` that are missing from `public/`
 * (e.g. after Render wakes from a 15-minute spin-down) so `file_exists()` and
 * `express.static` work immediately.
 */
async function restoreAllMediaToDisk(dbPromise, publicDir) {
    const resolvedPublic = path.resolve(publicDir);
    let restored = 0;
    try {
        const [metaRows] = await dbPromise.query('SELECT id, file_path FROM uploaded_media');
        for (const row of metaRows || []) {
            const cleanRel = normalizeRelPath(row.file_path);
            if (!cleanRel || cleanRel.includes('..')) continue;
            const diskTarget = path.resolve(resolvedPublic, cleanRel);
            if (!diskTarget.startsWith(resolvedPublic + path.sep)) continue;
            if (fs.existsSync(diskTarget)) continue;

            const [dataRows] = await dbPromise.query(
                'SELECT data FROM uploaded_media WHERE id = ? LIMIT 1',
                [row.id]
            );
            if (dataRows && dataRows[0] && dataRows[0].data) {
                await fs.promises.mkdir(path.dirname(diskTarget), { recursive: true });
                await fs.promises.writeFile(diskTarget, dataRows[0].data);
                restored++;
            }
        }
        if (restored > 0) {
            console.log(`[MediaStorage] Restored ${restored} uploaded file(s) from MySQL to disk.`);
        }
    } catch (err) {
        console.warn('[MediaStorage] Startup restore warning:', err.message);
    }
    return restored;
}

module.exports = {
    ensureMediaTable,
    persistFileToDb,
    persistMulterFile,
    deletePersistedFile,
    restoreAllMediaToDisk,
    createUploadFallbackMiddleware
};
