document.addEventListener('DOMContentLoaded', function() {
    const cart = {};
    let total = 0;

    const orderMessage = document.getElementById('orderMessage');
    const payButton = document.getElementById('payButton');

    function showMessage(text, type = 'info') {
        if (!orderMessage) return;
        orderMessage.style.display = 'block';
        orderMessage.textContent = text;
        orderMessage.className = 'order-message ' + type;
        // auto-hide after 6s
        setTimeout(() => { orderMessage.style.display = 'none'; }, 6000);
    }

    // Add to cart buttons
    const addButtons = document.querySelectorAll('.add-btn');
    addButtons.forEach(button => {
        button.addEventListener('click', function() {
            const details = this.closest('.item-details');
            const qtyInput = details ? details.querySelector('.quantity-input') : null;
            const name = this.getAttribute('data-name');
            const price = parseFloat(this.getAttribute('data-price'));
            const productId = this.getAttribute('data-id') || null;

            // If quantity is blank or not provided, do not add
            if (!qtyInput || qtyInput.value.trim() === '') {
                // Do nothing, as requested. Optionally give subtle feedback.
                showMessage('Enter a quantity before adding.', 'warning');
                return;
            }

            const quantity = parseInt(qtyInput.value, 10);
            if (isNaN(quantity) || quantity <= 0) {
                showMessage('Quantity must be a positive number.', 'warning');
                return;
            }

            addToCart({ productId, name, price, quantity });
            updateOrderDisplay();
        });
    });

    // Pay button
    payButton.addEventListener('click', function() {
        console.log('Pay button clicked, total=', total);
        if (total === 0) {
            showMessage('Please add items to your order first.', 'warning');
            return;
        }

        const paymentAmount = parseFloat(document.getElementById('paymentInput').value);
        if (isNaN(paymentAmount) || paymentAmount < total) {
            showMessage('Not enough balance. Please try again.', 'warning');
            return;
        }

        const change = paymentAmount - total;
        document.getElementById('changeAmount').textContent = change.toFixed(2);
        document.getElementById('changeModal').style.display = 'block';
    });

    // OK button in modal
    const okButton = document.getElementById('okButton');
    okButton.addEventListener('click', function() {
        console.log('OK button clicked in change modal');
        document.getElementById('changeModal').style.display = 'none';
        // Submit order to server
        submitGuestOrder().then(resp => {
            if (resp && resp.success) {
                // Redirect to a confirmation/receipt page that shows the saved order
                // clear local cart first to avoid duplicates if user navigates back
                resetOrder();
                window.location.href = 'order_success.php?order_id=' + encodeURIComponent(resp.order_id);
                return;
            } else {
                showMessage('Failed to record order: ' + (resp && resp.message ? resp.message : 'Unknown'), 'error');
            }
            resetOrder();
        }).catch(err => {
            console.error(err);
            showMessage('Failed to submit order to server.', 'error');
            resetOrder();
        });
    });

    function addToCart({ productId, name, price, quantity }) {
        const key = productId ? `id_${productId}` : name;
        if (cart[key]) {
            cart[key].quantity += quantity;
        } else {
            cart[key] = {
                product_id: productId ? parseInt(productId, 10) : null,
                name,
                price,
                quantity
            };
        }
        calculateTotal();
    }

    function calculateTotal() {
        total = 0;
        for (const k in cart) {
            total += cart[k].price * cart[k].quantity;
        }
        document.getElementById('totalAmount').textContent = total.toFixed(2);
    }

    function updateOrderDisplay() {
        const orderContainer = document.getElementById('orderedItems');
        orderContainer.innerHTML = '';

        if (Object.keys(cart).length === 0) {
            orderContainer.innerHTML = '<div class="empty-cart-message bg-transparent">No items in your order yet.</div>';
            return;
        }

        for (const key in cart) {
            const item = cart[key];
            const orderItem = document.createElement('div');
            orderItem.className = 'order-item';

            orderItem.innerHTML = `
                <h3 class="order-item-name bg-transparent">${item.name}</h3>
                <p class="order-item-qty">Qty: ${item.quantity}</p>
                <p class="order-item-price">₱${(item.price * item.quantity).toFixed(2)}</p>
            `;

            orderContainer.appendChild(orderItem);
        }

        calculateTotal();
    }

    function resetOrder() {
        Object.keys(cart).forEach(k => delete cart[k]);
        total = 0;
        document.getElementById('totalAmount').textContent = '0.00';
        document.getElementById('paymentInput').value = '';
        document.getElementById('guestName').value = '';
        document.getElementById('guestContact').value = '';
        if (document.getElementById('guestAddress')) document.getElementById('guestAddress').value = '';
        updateOrderDisplay();
    }

    async function submitGuestOrder() {
        // build items array
        const items = Object.keys(cart).map(k => ({
            product_id: cart[k].product_id,
            name: cart[k].name,
            price: cart[k].price,
            quantity: cart[k].quantity
        }));

        const payload = {
            items: items,
            total: parseFloat(total.toFixed(2)),
            guest_name: document.getElementById('guestName').value || null,
            guest_contact: document.getElementById('guestContact').value || null,
            guest_address: document.getElementById('guestAddress') ? document.getElementById('guestAddress').value || null : null
        };

        // disable pay button while submitting
        payButton.disabled = true;
        const originalText = payButton.textContent;
        payButton.textContent = 'Submitting...';

        try {
            console.log('Submitting order payload', payload);
            const res = await fetch('order_submit.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            const json = await res.json();
            console.log('order_submit response', res.status, json);
            if (!res.ok) {
                // server returned 4xx/5xx
                throw new Error(json.message || 'Server error');
            }

            return json;
        } finally {
            payButton.disabled = false;
            payButton.textContent = originalText;
        }
    }
});
