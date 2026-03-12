$(document).ready(function() {
    // Handle sidebar navigation
    $('.sidebar-menu a').on('click', function(e) {
        const target = $(this).data('target');
        if (!target) {
            return;
        }
        e.preventDefault();
        
        // Remove active class from all links
        $('.sidebar-menu a').removeClass('active');
        // Add active class to clicked link
        $(this).addClass('active');
        
        // Hide all content sections
        $('.content-section').removeClass('active');
        
        // Show the selected content section
        if (target) {
            $('#' + target).addClass('active');
            // Update URL hash to allow deep-linking
            window.location.hash = target;
            
            // Re-render charts if analytics tab is opened (fix for chart sizing in hidden tabs)
            if (target === 'analytics-content' && window.myCharts) {
                window.myCharts.forEach(chart => chart.resize());
            }
        }
    });
    
    // Initialize content based on URL hash (fallback to dashboard)
    const hash = window.location.hash ? window.location.hash.replace('#', '') : '';
    if (hash) {
        $('.content-section').removeClass('active');
        $('#' + hash).addClass('active');
        $('.sidebar-menu a').removeClass('active');
        const $link = $('.sidebar-menu a[data-target="' + hash + '"]');
        if ($link.length) $link.addClass('active');
    } else {
        $('#dashboard-content').addClass('active');
    }
    const $searchInput = $('#menuSearch');
    const $menuItems = $('.sidebar-menu a');
    let searchTimer;
    $searchInput.on('input', function() {
        const self = this;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
            const searchTerm = $(self).val().toLowerCase().trim();
            if (searchTerm.length > 0) {
                $menuItems.each(function() {
                    const $item = $(this);
                    const text = $item.text().toLowerCase();
                    if (text.includes(searchTerm)) {
                        $item.removeClass('hidden');
                    } else {
                        $item.addClass('hidden');
                    }
                });
            } else {
                $menuItems.removeClass('hidden');
            }
        }, 150);
    });
    $searchInput.on('keydown', function(e) {
        if (e.key === 'Escape') {
            $(this).val('');
            $menuItems.removeClass('hidden');
        }
    });
    
    // Toggle sidebar on phone and tablet widths (<=992px)
    $('#menuToggle').on('click', function() {
        const isMobile = window.innerWidth <= 992;
        if (!isMobile) return;
        document.body.classList.add('overlay-mode');
        $('body').toggleClass('sidebar-open');
    });
    // Close via backdrop
    $(document).on('click', '.sidebar-backdrop', function() {
        $('.sidebar').removeClass('active');
        $('.main-content').removeClass('active');
        $('body').removeClass('sidebar-open');
        document.body.classList.remove('overlay-mode');
    });
    // Reset on resize
    $(window).on('resize', function() {
        const isMobile = window.innerWidth <= 992;
        if (!isMobile) {
            $('body').removeClass('sidebar-open');
            document.body.classList.remove('overlay-mode');
        }
    });

    // Hide loading spinner when page is loaded
    const pageLoading = document.querySelector('.page-loading');
    if (pageLoading) {
        pageLoading.style.display = 'none';
    }
    function initTableEnhancements(opts) {
        const table = document.querySelector(opts.table);
        const searchInput = document.querySelector(opts.search);
        const pageSizeSelect = document.querySelector(opts.pageSize);
        const prevBtn = document.querySelector(opts.prev);
        const nextBtn = document.querySelector(opts.next);
        const info = document.querySelector(opts.info);
        if (!table || !searchInput || !pageSizeSelect || !prevBtn || !nextBtn || !info) return;
        const tbody = table.querySelector('tbody');
        let rows = Array.from(tbody.querySelectorAll('tr'));
        let filtered = rows.slice();
        let pageSize = parseInt(pageSizeSelect.value, 10) || 10;
        let page = 1;
        function applyFilter() {
            const q = searchInput.value.toLowerCase().trim();
            filtered = rows.filter(r => r.textContent.toLowerCase().includes(q));
            page = 1;
            render();
        }
        function render() {
            const total = filtered.length;
            const pages = Math.max(1, Math.ceil(total / pageSize));
            page = Math.min(page, pages);
            const start = (page - 1) * pageSize;
            const end = start + pageSize;
            tbody.innerHTML = '';
            filtered.slice(start, end).forEach(r => tbody.appendChild(r));
            info.textContent = `Showing ${Math.min(total, start + 1)}-${Math.min(end, total)} of ${total}`;
            prevBtn.disabled = page <= 1;
            nextBtn.disabled = page >= pages;
        }
        searchInput.addEventListener('input', function() {
            clearTimeout(searchInput._t);
            searchInput._t = setTimeout(applyFilter, 150);
        });
        pageSizeSelect.addEventListener('change', function() {
            pageSize = parseInt(this.value, 10) || 10;
            page = 1;
            render();
        });
        prevBtn.addEventListener('click', function() {
            if (page > 1) { page--; render(); }
        });
        nextBtn.addEventListener('click', function() {
            const total = filtered.length;
            const pages = Math.max(1, Math.ceil(total / pageSize));
            if (page < pages) { page++; render(); }
        });
        render();
    }
    initTableEnhancements({
        table: '#clientsTable',
        search: '#clientsSearch',
        pageSize: '#clientsPageSize',
        prev: '#clientsPrev',
        next: '#clientsNext',
        info: '#clientsInfo'
    });
    initTableEnhancements({
        table: '#projectsTable',
        search: '#projectsSearch',
        pageSize: '#projectsPageSize',
        prev: '#projectsPrev',
        next: '#projectsNext',
        info: '#projectsInfo'
    });
    const avatarInput = document.getElementById('avatarInput');
    if (avatarInput) {
        avatarInput.addEventListener('change', function() {
            const file = this.files && this.files[0];
            if (!file) return;
            const url = URL.createObjectURL(file);
            const preview = document.getElementById('avatarPreview');
            if (preview) preview.src = url;
        });
    }
    
    const editClientModal = document.getElementById('editClientModal');
    if (editClientModal) {
        editClientModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) return;
            document.body.classList.remove('sidebar-open');
            document.body.classList.remove('overlay-mode');
            const id = button.getAttribute('data-id');
            const name = button.getAttribute('data-name');
            const email = button.getAttribute('data-email');
            const phone = button.getAttribute('data-phone');
            const industry = button.getAttribute('data-industry');
            const status = button.getAttribute('data-status');
            const projects = button.getAttribute('data-projects');
            editClientModal.querySelector('#editClientId').value = id || '';
            editClientModal.querySelector('#editClientName').value = name || '';
            editClientModal.querySelector('#editClientEmail').value = email || '';
            editClientModal.querySelector('#editClientPhone').value = phone || '';
            editClientModal.querySelector('#editClientIndustry').value = industry || '';
            editClientModal.querySelector('#editClientStatus').value = status || 'active';
            editClientModal.querySelector('#editClientProjects').value = projects || 0;
            const imgInput = editClientModal.querySelector('#editClientImage');
            if (imgInput) imgInput.value = '';
        });
    }

    // Initialize Charts
    initCharts();
    
    const editModal = document.getElementById('editUserModal');
    if (editModal) {
        editModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) return;
            const id = button.getAttribute('data-id');
            const name = button.getAttribute('data-name');
            const email = button.getAttribute('data-email');
            const role = button.getAttribute('data-role');
            const idInput = editModal.querySelector('#editUserId');
            const nameInput = editModal.querySelector('#editUserName');
            const emailInput = editModal.querySelector('#editUserEmail');
            const roleSelect = editModal.querySelector('#editUserRole');
            if (idInput) idInput.value = id || '';
            if (nameInput) nameInput.value = name || '';
            if (emailInput) emailInput.value = email || '';
            if (roleSelect) roleSelect.value = role || 'viewer';
            const pwdInput = editModal.querySelector('#editUserPassword');
            if (pwdInput) pwdInput.value = '';
        });
    }
    
    const editBlogModal = document.getElementById('editBlogModal');
    if (editBlogModal) {
        editBlogModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) return;
            const id = button.getAttribute('data-id');
            const title = button.getAttribute('data-title');
            const content = button.getAttribute('data-content');
            const status = button.getAttribute('data-status');
            const idInput = editBlogModal.querySelector('#editBlogId');
            const titleInput = editBlogModal.querySelector('#editBlogTitle');
            const contentInput = editBlogModal.querySelector('#editBlogContent');
            const publishCheckbox = editBlogModal.querySelector('#editBlogPublish');
            if (idInput) idInput.value = id || '';
            if (titleInput) titleInput.value = title || '';
            if (contentInput) contentInput.value = content || '';
            if (publishCheckbox) publishCheckbox.value = (status || 'draft');
        });
    }
    const editPublicationModal = document.getElementById('editPublicationModal');
    if (editPublicationModal) {
        editPublicationModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) return;
            const id = button.getAttribute('data-id');
            const title = button.getAttribute('data-title');
            const content = button.getAttribute('data-content');
            const status = button.getAttribute('data-status');
            const idInput = editPublicationModal.querySelector('#editBlogId');
            const titleInput = editPublicationModal.querySelector('#editBlogTitle');
            const contentInput = editPublicationModal.querySelector('#editBlogContent');
            const statusSelect = editPublicationModal.querySelector('#editBlogPublish');
            if (idInput) idInput.value = id || '';
            if (titleInput) titleInput.value = title || '';
            if (contentInput) contentInput.value = content || '';
            if (statusSelect) statusSelect.value = (status || 'draft');
        });
    }
    
    // Invoice Items management
    function recalcTotals() {
        let subtotal = 0;
        document.querySelectorAll('#invoiceItemsTable tbody tr').forEach(row => {
            const qty = parseFloat(row.querySelector('.item-qty')?.value || '0');
            const price = parseFloat(row.querySelector('.item-price')?.value || '0');
            const amount = qty * price;
            const amtInput = row.querySelector('.item-amount');
            if (amtInput) amtInput.value = amount.toFixed(2);
            subtotal += amount;
        });
        const taxPercentInput = document.querySelector('#addInvoiceForm [name=\"tax_percent\"]');
        const taxPercent = parseFloat(taxPercentInput?.value || '0');
        const taxAmount = subtotal * (taxPercent / 100);
        const total = subtotal + taxAmount;
        document.getElementById('invSubtotal').textContent = subtotal.toFixed(2);
        document.getElementById('invTax').textContent = taxAmount.toFixed(2);
        document.getElementById('invTotal').textContent = total.toFixed(2);
    }
    document.addEventListener('input', function(e) {
        if (e.target.matches('.item-qty') || e.target.matches('.item-price') || e.target.matches('#addInvoiceForm [name=\"tax_percent\"]')) {
            recalcTotals();
        }
    });
    const addBtn = document.getElementById('addInvoiceItemBtn');
    if (addBtn) {
        addBtn.addEventListener('click', function() {
            const tbody = document.querySelector('#invoiceItemsTable tbody');
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><input type="text" class="form-control" name="item_desc[]" placeholder="Item description" required></td>
                <td><input type="number" step="0.01" class="form-control item-qty" name="item_qty[]" value="1" required></td>
                <td><input type="number" step="0.01" class="form-control item-price" name="item_price[]" value="0" required></td>
                <td><input type="text" class="form-control item-amount" value="0.00" readonly></td>
                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-item">&times;</button></td>
            `;
            tbody.appendChild(tr);
            recalcTotals();
        });
    }
    document.addEventListener('click', function(e) {
        if (e.target.matches('.remove-item')) {
            const row = e.target.closest('tr');
            row?.remove();
            recalcTotals();
        }
    });
    // Recalculate when modal opens
    const addInvoiceModal = document.getElementById('addInvoiceModal');
    if (addInvoiceModal) {
        addInvoiceModal.addEventListener('shown.bs.modal', recalcTotals);
        const addRowBtn = document.getElementById('addItemRow');
        const itemsTable = document.getElementById('invoiceItemsTable');
        function bindRowEvents(row) {
            const qty = row.querySelector('.item-qty');
            const price = row.querySelector('.item-price');
            const removeBtn = row.querySelector('.remove-row');
            if (qty) qty.addEventListener('input', recalcTotals);
            if (price) price.addEventListener('input', recalcTotals);
            if (removeBtn) removeBtn.addEventListener('click', function() {
                row.remove();
                recalcTotals();
            });
        }
        if (itemsTable) {
            itemsTable.querySelectorAll('tbody tr').forEach(bindRowEvents);
        }
        if (addRowBtn && itemsTable) {
            addRowBtn.addEventListener('click', function() {
                const tbody = itemsTable.querySelector('tbody');
                const index = tbody.querySelectorAll('tr').length;
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><input type="text" class="form-control" name="items[${index}][description]" placeholder="Service description"></td>
                    <td><input type="number" class="form-control item-qty" name="items[${index}][qty]" step="0.01" value="1"></td>
                    <td><input type="number" class="form-control item-price" name="items[${index}][price]" step="0.01" value="0.00"></td>
                    <td><input type="text" class="form-control item-amount" readonly value="0.00"></td>
                    <td><button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="fas fa-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                bindRowEvents(tr);
                recalcTotals();
            });
        }
        const taxPercentInput = document.querySelector('#addInvoiceForm [name="tax_percent"]');
        if (taxPercentInput) taxPercentInput.addEventListener('input', recalcTotals);
    }
    // Close sidebar overlay when any Bootstrap modal opens to avoid focus issues
    document.addEventListener('show.bs.modal', function() {
        document.body.classList.remove('sidebar-open');
        document.body.classList.remove('overlay-mode');
    }, true);
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.password-toggle');
        if (!btn) return;
        const target = btn.getAttribute('data-target');
        if (!target) return;
        const input = document.querySelector(target);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            }
        } else {
            input.type = 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
    });
});

// Pure JS fallback/additions if needed
document.addEventListener('DOMContentLoaded', function() {
    const addClientModal = document.getElementById('addClientModal');
    if (addClientModal) {
        addClientModal.addEventListener('show.bs.modal', function () {
            document.body.classList.remove('sidebar-open');
            document.body.classList.remove('overlay-mode');
        });
        addClientModal.addEventListener('shown.bs.modal', function () {
            const nameInput = document.getElementById('addClientName');
            if (nameInput) {
                nameInput.focus();
            }
        });
    }
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.querySelector('.sidebar');
    
    // removed duplicate toggle handler; jQuery handler handles this
    // Close when selecting a menu item on narrow screens
    document.querySelectorAll('.sidebar-menu a[data-target]').forEach(function(el){
        el.addEventListener('click', function(){
            if (window.innerWidth <= 992 && document.body.classList.contains('sidebar-open')) {
                // keep sidebar open on mobile/tablet per user preference
                return;
            }
        });
    });
    const closeBtn = document.getElementById('sidebarClose');
    if (closeBtn) {
        closeBtn.addEventListener('click', function(){
            const sidebar = document.querySelector('.sidebar');
            const content = document.querySelector('.main-content');
            document.body.classList.remove('sidebar-open');
            document.body.classList.remove('overlay-mode');
        });
    }
});

function initCharts() {
    // Global Chart Defaults
    Chart.defaults.font.family = "'Open Sans', sans-serif";
    Chart.defaults.color = '#6c757d';
    
    // Check for real data
    const data = window.dashboardData || {
        revenue: [0, 0, 0, 0, 0, 0],
        months: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        projectStatus: {not_started: 0, in_progress: 0, on_hold: 0, completed: 0},
        clientGrowth: [0, 0, 0, 0, 0, 0]
    };

    // Helper to create gradient
    const createGradient = (ctx, colorStart, colorEnd) => {
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, colorStart);
        gradient.addColorStop(1, colorEnd);
        return gradient;
    };

    // 1. Revenue Trend Chart (Line)
    const revenueCtx = document.getElementById('revenueChart');
    if (revenueCtx) {
        const ctx = revenueCtx.getContext('2d');
        const gradient1 = createGradient(ctx, 'rgba(51, 122, 131, 0.2)', 'rgba(51, 122, 131, 0.0)');

        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: data.months,
                datasets: [{
                    label: 'Revenue ($)',
                    data: data.revenue,
                    borderColor: '#337A83',
                    backgroundColor: gradient1,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#337A83',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' Revenue: $' + context.raw.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value;
                            }
                        }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 2. Project Status Chart (Doughnut)
    const projectStatusCtx = document.getElementById('projectStatusChart');
    if (projectStatusCtx) {
        const pStats = data.projectStatus;
        new Chart(projectStatusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Not Started', 'In Progress', 'On Hold', 'Completed'],
                datasets: [{
                    data: [pStats.not_started, pStats.in_progress, pStats.on_hold, pStats.completed],
                    backgroundColor: ['#6c757d', '#17a2b8', '#ffc107', '#28a745'],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    // 3. Client Growth Chart (Bar)
    const clientGrowthCtx = document.getElementById('clientGrowthChart');
    if (clientGrowthCtx) {
        const ctx = clientGrowthCtx.getContext('2d');
        const gradientBar = ctx.createLinearGradient(0, 0, 0, 200);
        gradientBar.addColorStop(0, '#337A83');
        gradientBar.addColorStop(1, '#4399a4');

        new Chart(clientGrowthCtx, {
            type: 'bar',
            data: {
                labels: data.months,
                datasets: [{
                    label: 'New Clients',
                    data: data.clientGrowth,
                    backgroundColor: gradientBar,
                    borderRadius: 4,
                    barThickness: 30
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 4. Device Usage Chart (Doughnut)
    const deviceCtx = document.getElementById('deviceChart');
    if (deviceCtx && data.deviceUsage) {
        const labels = Object.keys(data.deviceUsage);
        const values = labels.map(k => data.deviceUsage[k]);
        new Chart(deviceCtx, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: ['#337A83', '#17a2b8', '#ffc107'],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
}
