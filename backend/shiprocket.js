/**
 * Shiprocket REST API v2 integration helper.
 * Uses Node's built-in fetch (Node 18+).
 */

const SHIPROCKET_BASE = 'https://apiv2.shiprocket.in/v1/external';

async function getShiprocketToken(settings) {
    const email = String(settings?.shiprocket_email || '').trim();
    const password = String(settings?.shiprocket_password || '').trim();
    if (!email || !password) {
        throw new Error('Shiprocket API email and password are required.');
    }

    const res = await fetch(`${SHIPROCKET_BASE}/auth/login`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password })
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || !data.token) {
        throw new Error(data.message || `Shiprocket auth failed (HTTP ${res.status})`);
    }
    return { token: data.token, companyId: data.company_id || null, email: data.email || email };
}

async function testShiprocketConnection(settings) {
    try {
        const auth = await getShiprocketToken(settings);
        return {
            success: true,
            message: `Connected to Shiprocket successfully (${auth.email}${auth.companyId ? `, Company ID: ${auth.companyId}` : ''}).`
        };
    } catch (err) {
        return { success: false, message: err.message };
    }
}

function splitCustomerName(fullName) {
    const parts = String(fullName || 'Customer').trim().split(/\s+/);
    const first = parts[0] || 'Customer';
    const last = parts.slice(1).join(' ') || '.';
    return { first, last };
}

async function createShiprocketOrder(settings, order) {
    const { token } = await getShiprocketToken(settings);
    const { first, last } = splitCustomerName(order.customer_name);
    const items = Array.isArray(order.items) ? order.items : [];
    const isCod = /cod|cash/i.test(String(order.payment_method || ''));
    const orderDate = order.created_at
        ? new Date(order.created_at).toISOString().slice(0, 16).replace('T', ' ')
        : new Date().toISOString().slice(0, 16).replace('T', ' ');

    const payload = {
        order_id: String(order.order_number || order.id),
        order_date: orderDate,
        pickup_location: String(settings?.shiprocket_pickup_location || 'Primary').trim() || 'Primary',
        billing_customer_name: first,
        billing_last_name: last,
        billing_address: String(order.shipping_address || 'Salem').slice(0, 190),
        billing_city: String(order.shipping_city || 'Salem'),
        billing_pincode: String(order.shipping_pincode || '637502'),
        billing_state: String(order.shipping_state || 'Tamil Nadu'),
        billing_country: String(order.shipping_country || 'India'),
        billing_email: String(order.customer_email || 'orders@aalayam360.com'),
        billing_phone: String(order.customer_phone || '9087590967').replace(/\D/g, '').slice(-10) || '9087590967',
        shipping_is_billing: true,
        order_items: (items.length > 0 ? items : [{ product_name: 'Saree Order', product_id: order.id, quantity: 1, price: order.total_amount }]).map((it, idx) => ({
            name: String(it.product_name || 'Saree').slice(0, 100),
            sku: String(it.variant_id ? `SKU-${it.product_id}-V${it.variant_id}` : `SKU-${it.product_id || idx + 1}`),
            units: Math.max(1, parseInt(it.quantity, 10) || 1),
            selling_price: Number(it.price) || Number(order.total_amount) || 1
        })),
        payment_method: isCod ? 'COD' : 'Prepaid',
        sub_total: Number(order.total_amount) || 1,
        length: Number(settings?.shiprocket_default_length) || 30,
        breadth: Number(settings?.shiprocket_default_breadth) || 25,
        height: Number(settings?.shiprocket_default_height) || 5,
        weight: Number(settings?.shiprocket_default_weight) || 0.5
    };

    const res = await fetch(`${SHIPROCKET_BASE}/orders/create/adhoc`, {
        method: 'POST',
        headers: {
            Authorization: `Bearer ${token}`,
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || (!data.order_id && !data.shipment_id)) {
        const msg = data.message || (data.errors ? JSON.stringify(data.errors) : `Shiprocket error (HTTP ${res.status})`);
        throw new Error(msg);
    }
    return {
        shiprocket_order_id: data.order_id,
        shipment_id: data.shipment_id,
        status: data.status || 'NEW'
    };
}

module.exports = {
    getShiprocketToken,
    testShiprocketConnection,
    createShiprocketOrder
};
