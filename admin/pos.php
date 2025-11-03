<?php
require_once '../includes/Auth.php';
require_once '../includes/Database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// Orders management view (no local PHP actions; uses AJAX)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>uaPOS - Orders</title>
    <link rel="stylesheet" href="../styles/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #e8e8eb !important; }
        .card, .card-header, .card-body { border-radius: 12px; }
        .btn-success, .btn-success:active, .btn-success:focus {
            background-color: #a5661e !important;
            border: none;
        }
        .btn-success:hover {
            background-color: #7a4201 !important;
        }
        .form-control, .form-label { font-family: 'Montserrat', sans-serif; }
    </style>
    <style>
        .product-card {
            cursor: pointer;
            transition: transform 0.2s;
        }
        .product-card:hover {
            transform: translateY(-5px);
        }
        .cart-item {
            animation: slideIn 0.3s ease-out;
        }
        @keyframes slideIn {
            from { transform: translateX(-100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #a5661e;">
        <div class="container-fluid" style="background-color: #a5661e; width: 100%">
            <a class="navbar-brand" href="dashboard.php" style="background-color: #a5661e;">uaPOS - Cashier</a>
            <button class="navbar-toggler bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" >
                <span class="navbar-toggler-icon bg-transparent"></span>
            </button>
            <div class="collapse navbar-collapse bg-transparent" id="navbarNav" style="background-color: #a5661e;">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item" style="background-color: #a5661e;">
                        <a class="nav-link " href="dashboard.php" style="background-color: #a5661e;">
                            <i class="bi bi-speedometer2" style="background-color: #a5661e;"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #a5661e;">
                        <a class="nav-link active" href="pos.php" style="background-color: #a5661e;">
                            <i class="bi bi-bell" style="background-color: #a5661e;"></i> Orders
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #a5661e;">
                        <a class="nav-link" href="products.php" style="background-color: #a5661e;">
                            <i class="bi bi-box" style="background-color: #a5661e;"></i> Products
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #a5661e;">
                        <a class="nav-link" href="reports.php" style="background-color: #a5661e;">
                            <i class="bi bi-file-text" style="background-color: #a5661e;"></i> Reports
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item" >
                        <a class="nav-link" href="../logout.php" style="background-color: #a5661e;">
                            <i class="bi bi-box-arrow-right" style="background-color: #a5661e;"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex align-items-center mb-3">
                    <h4 class="me-3 mb-0">Incoming Orders</h4>
                    <span class="badge bg-danger" id="new-count" style="display:none"></span>
                </div>
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span style="background-color: transparent;">New Orders</span>
                        <div>
                            <button class="btn btn-sm btn-outline-secondary" onclick="refreshOrders()">
                                <i class="bi bi-arrow-clockwise bg-transparent"></i> Refresh
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped mb-0 bg-transparent">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Placed</th>
                                        <th>Customer</th>
                                        <th>Items</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="orders-new-body">
                                    <tr><td colspan="6" class="text-center py-4">Loading…</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-transparent">Active Orders (accepted / preparing)</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped mb-0 bg-transparent">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Status</th>
                                        <th>Assigned</th>
                                        <th>Customer</th>
                                        <th>Items</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="orders-active-body">
                                    <tr><td colspan="7" class="text-center py-4">Loading…</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const POLL_MS = 5000;
        let lastNewCount = 0;
        let pollTimer = null;
        let audioCtx;

        function playBeep() {
            try {
                if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const o = audioCtx.createOscillator();
                const g = audioCtx.createGain();
                o.type = 'sine';
                o.frequency.value = 880;
                o.connect(g);
                g.connect(audioCtx.destination);
                g.gain.setValueAtTime(0.001, audioCtx.currentTime);
                g.gain.exponentialRampToValueAtTime(0.2, audioCtx.currentTime + 0.01);
                g.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.3);
                o.start();
                o.stop(audioCtx.currentTime + 0.3);
            } catch (e) {}
        }

        async function fetchOrders(kind) {
            const res = await fetch(`api/get_orders.php?status=${encodeURIComponent(kind)}`);
            if (!res.ok) throw new Error('Failed to fetch orders');
            return res.json();
        }

        function itemsSummary(items) {
            return items.map(it => `${it.product_name} ×${it.quantity}`).join(', ');
        }

        function peso(n) { return `₱${Number(n).toFixed(2)}`; }

        async function renderNew() {
            const tbody = document.getElementById('orders-new-body');
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4">Loading…</td></tr>';
            try {
                const data = await fetchOrders('new');
                const list = data.orders || [];
                const countEl = document.getElementById('new-count');
                if (list.length !== lastNewCount && list.length > lastNewCount) {
                    playBeep();
                }
                lastNewCount = list.length;
                if (list.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4">No new orders</td></tr>';
                    countEl.style.display = 'none';
                } else {
                    countEl.style.display = '';
                    countEl.textContent = `${list.length} new`;
                    tbody.innerHTML = list.map(o => `
                        <tr>
                            <td>#${o.order_id}</td>
                            <td>${new Date(o.date_added).toLocaleString()}</td>
                            <td>${o.guest_name ? o.guest_name : 'Guest'}<br><small>${o.guest_contact || ''}${o.guest_address ? ' · ' + o.guest_address : ''}</small></td>
                            <td>${itemsSummary(o.items)}</td>
                            <td class="text-end">${peso(o.total_amount)}</td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-success" onclick="updateOrder(${o.order_id}, 'accept')"><i class="bi bi-check2-circle bg-transparent"></i> Accept</button>
                                <button class="btn btn-sm btn-outline-danger" onclick="updateOrder(${o.order_id}, 'cancel')"><i class="bi bi-x-circle bg-transparent"></i> Cancel</button>
                            </td>
                        </tr>
                    `).join('');
                }
            } catch (e) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">Failed to load</td></tr>';
            }
        }

        async function renderActive() {
            const tbody = document.getElementById('orders-active-body');
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">Loading…</td></tr>';
            try {
                const data = await fetchOrders('active');
                const list = data.orders || [];
                if (list.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">No active orders</td></tr>';
                } else {
                    tbody.innerHTML = list.map(o => `
                        <tr>
                            <td>#${o.order_id}</td>
                            <td><span class="badge bg-secondary">${o.status}</span></td>
                            <td>${o.cashier_name}</td>
                            <td>${o.guest_name ? o.guest_name : 'Guest'}<br><small>${o.guest_contact || ''}${o.guest_address ? ' · ' + o.guest_address : ''}</small></td>
                            <td>${itemsSummary(o.items)}</td>
                            <td class="text-end">${peso(o.total_amount)}</td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-primary" onclick="updateOrder(${o.order_id}, 'prepare')"><i class="bi bi-fire bg-transparent"></i> Preparing</button>
                                    <button class="btn btn-sm btn-success" onclick="updateOrder(${o.order_id}, 'complete')"><i class="bi bi-check2 bg-transparent"></i> Complete</button>
                                </div>
                            </td>
                        </tr>
                    `).join('');
                }
            } catch (e) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-danger">Failed to load</td></tr>';
            }
        }

        async function updateOrder(orderId, action) {
            const form = new FormData();
            form.append('order_id', orderId);
            form.append('action', action);
            const res = await fetch('api/update_order.php', { method: 'POST', body: form });
            if (res.ok) {
                await refreshOrders();
            } else {
                alert('Failed to update order');
            }
        }

        async function refreshOrders() {
            await Promise.all([renderNew(), renderActive()]);
        }

        function startPolling() {
            if (pollTimer) clearInterval(pollTimer);
            pollTimer = setInterval(refreshOrders, POLL_MS);
        }

        document.addEventListener('DOMContentLoaded', async () => {
            await refreshOrders();
            startPolling();
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>