@php
    $productsJson = $products->map(fn ($p) => [
        'id' => $p->id,
        'name' => $p->product_name,
        'unit' => $p->unit,
        'price' => (float) $p->price,
    ])->values();
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    const products = @json($productsJson);
    const body = document.getElementById('orderItemsBody');
    const addBtn = document.getElementById('addOrderItemBtn');
    const grandTotalEl = document.getElementById('grandTotalDisplay');

    if (!body || !addBtn) return;

    function formatRupiah(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function recalc() {
        let total = 0;
        body.querySelectorAll('tr').forEach((row) => {
            const select = row.querySelector('.item-product');
            const qtyInput = row.querySelector('.item-qty');
            const priceCell = row.querySelector('.item-price');
            const subCell = row.querySelector('.item-subtotal');

            const product = products.find(p => String(p.id) === String(select.value));
            const price = product ? product.price : 0;
            const qty = Math.max(1, parseInt(qtyInput.value || '1', 10));
            const sub = price * qty;
            total += sub;

            if (priceCell) priceCell.textContent = formatRupiah(price) + (product ? ' / ' + product.unit : '');
            if (subCell) subCell.textContent = formatRupiah(sub);
        });
        if (grandTotalEl) grandTotalEl.textContent = formatRupiah(total);
    }

    function reindexRows() {
        body.querySelectorAll('tr').forEach((row, idx) => {
            const select = row.querySelector('.item-product');
            const qty = row.querySelector('.item-qty');
            if (select) select.name = `items[${idx}][product_id]`;
            if (qty) qty.name = `items[${idx}][quantity]`;
        });
    }

    body.addEventListener('change', recalc);
    body.addEventListener('input', recalc);
    body.addEventListener('click', (e) => {
        if (e.target.closest('.remove-item-btn')) {
            if (body.querySelectorAll('tr').length > 1) {
                e.target.closest('tr').remove();
                reindexRows();
                recalc();
            }
        }
    });

    addBtn.addEventListener('click', () => {
        const idx = body.querySelectorAll('tr').length;
        const tr = document.createElement('tr');
        const options = products.map(p => `<option value="${p.id}">${p.product_name} (${p.unit})</option>`).join('');
        tr.innerHTML = `
            <td>
                <select name="items[${idx}][product_id]" class="form-select item-product" required>
                    ${options}
                </select>
            </td>
            <td><input type="number" name="items[${idx}][quantity]" class="form-control item-qty" min="1" value="1" required></td>
            <td class="item-price">-</td>
            <td class="item-subtotal" style="font-weight:700;">-</td>
            <td><button type="button" class="btn btn-outline btn-sm remove-item-btn">Hapus</button></td>
        `;
        body.appendChild(tr);
        recalc();
    });

    recalc();
});
</script>
