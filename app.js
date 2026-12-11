'use strict';
document.querySelectorAll('[data-print]').forEach(button => button.addEventListener('click', () => window.print()));
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => { if (!window.confirm(form.dataset.confirm)) event.preventDefault(); }));
const form = document.getElementById('sale-form');
if (form) {
    const items = document.getElementById('items');
    const template = document.getElementById('item-template');
    const warning = document.getElementById('stock-warning');
    const submit = document.getElementById('submit-sale');
    const money = value => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
    function recalc() {
        const qtyByMenu = new Map();
        let total = 0, valid = items.children.length > 0;
        for (const row of items.children) {
            const select = row.querySelector('select');
            const option = select.selectedOptions[0];
            const input = row.querySelector('input');
            const qty = Number(input.value);
            const good = select.value && Number.isInteger(qty) && qty > 0 && qty <= 10000;
            const subtotal = good ? Number(option.dataset.price) * qty : 0;
            row.querySelector('.subtotal').textContent = money(subtotal);
            total += subtotal;
            if (!good) valid = false;
            else {
                const prev = qtyByMenu.get(select.value) || { qty: 0, stock: Number(option.dataset.stock), name: option.textContent.split(' — ')[0] };
                prev.qty += qty; qtyByMenu.set(select.value, prev);
            }
        }
        const over = [...qtyByMenu.values()].find(x => x.qty > x.stock || x.qty > 10000);
        warning.hidden = !over && total <= 2147483647;
        warning.textContent = over ? `${over.name}: jumlah melebihi stok atau batas jumlah. Stok tersedia ${over.stock}.` : total > 2147483647 ? 'Total melampaui batas transaksi.' : '';
        document.getElementById('grand-total').textContent = money(total);
        submit.disabled = !valid || !!over || total > 2147483647;
    }
    function addItem(id = '') {
        if (items.children.length >= 50) return;
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelector('select').value = id;
        items.appendChild(row);
        recalc();
    }
    items.addEventListener('input', recalc);
    items.addEventListener('change', recalc);
    items.addEventListener('click', event => {
        const remove = event.target.closest('.remove-item');
        if (remove) { remove.closest('.order-row').remove(); if (!items.children.length) addItem(); recalc(); }
    });
    document.getElementById('add-item').addEventListener('click', () => addItem());
    document.querySelectorAll('[data-menu-id]').forEach(button => button.addEventListener('click', () => {
        const id = button.dataset.menuId;
        const rows = [...items.children];
        const existing = rows.find(row => row.querySelector('select').value === id);
        const empty = rows.find(row => !row.querySelector('select').value);
        if (existing) { const input = existing.querySelector('input'); input.value = Number(input.value || 0) + 1; }
        else if (empty) empty.querySelector('select').value = id;
        else addItem(id);
        recalc();
    }));
    form.addEventListener('submit', event => { recalc(); if (submit.disabled) event.preventDefault(); else { submit.disabled = true; submit.textContent = 'Menyimpan…'; } });
    addItem();
}
