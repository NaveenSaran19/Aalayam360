const session = require('express-session');

/**
 * Lightweight MySQL-backed express-session Store using an existing mysql2 promise pool.
 * Prevents admin/customer sessions and carts from being wiped on Render restarts/spin-downs.
 */
class MySQLSessionStore extends session.Store {
    constructor(dbPromise, options = {}) {
        super();
        this.dbPromise = dbPromise;
        this.ttlMs = options.ttlMs || 1000 * 60 * 60 * 24 * 7; // 7 days
        this._tableReady = null;
    }

    async ensureTable() {
        if (!this._tableReady) {
            this._tableReady = this.dbPromise
                .query(`
                    CREATE TABLE IF NOT EXISTS \`user_sessions\` (
                        \`session_id\` varchar(128) NOT NULL,
                        \`expires\` bigint(20) unsigned NOT NULL,
                        \`data\` mediumtext,
                        PRIMARY KEY (\`session_id\`),
                        KEY \`idx_expires\` (\`expires\`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
                `)
                .catch((err) => {
                    this._tableReady = null;
                    console.warn('[SessionStore] Table init warning:', err.message);
                });
        }
        return this._tableReady;
    }

    get(sid, callback) {
        this.ensureTable()
            .then(() =>
                this.dbPromise.query(
                    'SELECT data, expires FROM user_sessions WHERE session_id = ? LIMIT 1',
                    [sid]
                )
            )
            .then(([rows]) => {
                if (!rows || rows.length === 0) return callback(null, null);
                const row = rows[0];
                if (Number(row.expires) < Date.now()) {
                    this.destroy(sid, () => callback(null, null));
                    return;
                }
                try {
                    const parsed = JSON.parse(row.data);
                    callback(null, parsed);
                } catch (e) {
                    callback(null, null);
                }
            })
            .catch((err) => callback(err));
    }

    set(sid, sess, callback) {
        const maxAge = sess?.cookie?.maxAge;
        const expires = Date.now() + (typeof maxAge === 'number' ? maxAge : this.ttlMs);
        const data = JSON.stringify(sess);
        this.ensureTable()
            .then(() =>
                this.dbPromise.query(
                    `INSERT INTO user_sessions (session_id, expires, data)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE expires = VALUES(expires), data = VALUES(data)`,
                    [sid, expires, data]
                )
            )
            .then(() => callback && callback(null))
            .catch((err) => callback && callback(err));
    }

    destroy(sid, callback) {
        this.ensureTable()
            .then(() => this.dbPromise.query('DELETE FROM user_sessions WHERE session_id = ?', [sid]))
            .then(() => callback && callback(null))
            .catch((err) => callback && callback(err));
    }

    touch(sid, sess, callback) {
        const maxAge = sess?.cookie?.maxAge;
        const expires = Date.now() + (typeof maxAge === 'number' ? maxAge : this.ttlMs);
        this.ensureTable()
            .then(() =>
                this.dbPromise.query('UPDATE user_sessions SET expires = ? WHERE session_id = ?', [
                    expires,
                    sid
                ])
            )
            .then(() => callback && callback(null))
            .catch((err) => callback && callback(err));
    }
}

module.exports = { MySQLSessionStore };
