const invoiceForm = document.querySelector('[data-invoice]');

if (invoiceForm) {
    const itemList = invoiceForm.querySelector('[data-invoice-items]');
    const itemTemplate = invoiceForm.querySelector('[data-invoice-template]');
    const addButton = invoiceForm.querySelector('[data-add-item]');
    const customer = invoiceForm.querySelector('[data-customer]');
    const formatMoney = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' });
    let nextIndex = itemList.children.length;

    function refreshInvoice() {
        const lines = Array.from(itemList.children);
        const selectedProducts = lines.map(line => line.querySelector('[data-product]').value);
        let total = 0;
        let units = 0;

        for (const line of lines) {
            const select = line.querySelector('[data-product]');
            const product = select.selectedOptions[0];
            const quantity = line.querySelector('[data-quantity]');
            const stock = Number(product.dataset.stock);
            const price = Number(product.dataset.price);
            const imeis = line.querySelector('[data-imeis]');
            const requiresImei = product.dataset.requiresImei === '1';

            for (const option of select.options) {
                option.disabled = option.value !== '' && option.value !== select.value && selectedProducts.includes(option.value);
            }
            select.setCustomValidity(
                select.value && selectedProducts.filter(value => value === select.value).length > 1
                    ? 'Sản phẩm đã có trên hóa đơn.'
                    : ''
            );

            if (select.value) {
                quantity.max = stock;
            } else {
                quantity.removeAttribute('max');
            }

            const count = quantity.valueAsNumber || 0;
            const enteredImeis = imeis.value.trim().split(/[\s,;]+/).filter(Boolean);
            line.querySelector('[data-imei-field]').hidden = !requiresImei && enteredImeis.length === 0;
            line.querySelector('[data-imei-label]').textContent = requiresImei && count > 0
                ? `IMEI máy · cần ${count} mã *`
                : 'IMEI máy';
            imeis.required = requiresImei;
            imeis.setCustomValidity('');
            if (enteredImeis.some(imei => !/^[0-9]{15}$/.test(imei))) {
                imeis.setCustomValidity('Mỗi IMEI phải gồm đúng 15 chữ số.');
            } else if (new Set(enteredImeis).size !== enteredImeis.length) {
                imeis.setCustomValidity('Không nhập trùng IMEI.');
            } else if ((requiresImei || enteredImeis.length > 0) && enteredImeis.length !== count) {
                imeis.setCustomValidity(`Hãy nhập đúng ${count} IMEI.`);
            }
            const amount = select.value ? price * count : 0;
            line.querySelector('[data-stock-display]').textContent = select.value ? stock : '—';
            line.querySelector('[data-price-display]').textContent = select.value ? formatMoney.format(price) : '—';
            line.querySelector('[data-line-total]').textContent = select.value ? formatMoney.format(amount) : '—';
            line.querySelector('[data-remove-item]').disabled = lines.length === 1;
            total += amount;
            units += select.value ? count : 0;
        }

        addButton.disabled = lines.length >= 30;
        invoiceForm.querySelector('[data-unit-count]').textContent = units;
        invoiceForm.querySelector('[data-invoice-total]').textContent = formatMoney.format(total);
    }

    function refreshCustomer() {
        const selected = customer.selectedOptions[0];
        for (const field of invoiceForm.querySelectorAll('[data-customer-field]')) {
            field.value = selected.dataset[field.dataset.customerField] || '';
        }
    }

    addButton.addEventListener('click', () => {
        const line = itemTemplate.content.firstElementChild.cloneNode(true);
        for (const field of line.querySelectorAll('[name]')) {
            field.name = field.name.replace('__index__', nextIndex);
        }
        nextIndex += 1;
        itemList.append(line);
        refreshInvoice();
        line.querySelector('[data-product]').focus();
    });

    itemList.addEventListener('click', event => {
        if (event.target.closest('[data-remove-item]') && itemList.children.length > 1) {
            event.target.closest('[data-invoice-line]').remove();
            refreshInvoice();
            addButton.focus();
        }
    });
    itemList.addEventListener('input', refreshInvoice);
    itemList.addEventListener('change', refreshInvoice);
    customer.addEventListener('change', refreshCustomer);
    refreshInvoice();
}
