document.addEventListener('DOMContentLoaded', function () {
    // Mobile sidebar toggle
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarClose');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('show');
        if (backdrop) backdrop.classList.add('show');
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // Auto-dismiss flash alerts after 5 seconds
    document.querySelectorAll('[data-auto-dismiss="true"]').forEach(function (el) {
        setTimeout(function () {
            if (window.bootstrap && window.bootstrap.Alert) {
                window.bootstrap.Alert.getOrCreateInstance(el).close();
            }
        }, 5000);
    });

    // Admin Dashboard Charts
    if (window.Chart && window.DASHBOARD_CHARTS) {
        const cfg = window.DASHBOARD_CHARTS;
        const deptCanvas = document.getElementById('adminDeptChart');
        if (deptCanvas) {
            new Chart(deptCanvas, {
                type: 'bar',
                data: {
                    labels: cfg.deptLabels,
                    datasets: [{
                        label: 'Total Complaints',
                        data: cfg.deptValues,
                        backgroundColor: '#1d4ed8',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        const statusCanvas = document.getElementById('adminStatusChart');
        if (statusCanvas) {
            new Chart(statusCanvas, {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'In Progress', 'Resolved', 'Rejected'],
                    datasets: [{
                        data: cfg.statusValues,
                        backgroundColor: ['#d97706', '#2563eb', '#16a34a', '#dc2626'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }
    }

    // Admin Reports & Analytics Charts
    if (window.Chart && window.REPORTS_CHARTS) {
        const rep = window.REPORTS_CHARTS;

        const monthlyCanvas = document.getElementById('reportMonthlyChart');
        if (monthlyCanvas) {
            new Chart(monthlyCanvas, {
                type: 'line',
                data: {
                    labels: rep.monthlyLabels,
                    datasets: [
                        {
                            label: 'Submitted',
                            data: rep.monthlyTotals,
                            borderColor: '#1d4ed8',
                            backgroundColor: 'rgba(29, 78, 216, 0.1)',
                            fill: true,
                            tension: 0.3
                        },
                        {
                            label: 'Resolved',
                            data: rep.monthlyResolved,
                            borderColor: '#16a34a',
                            backgroundColor: 'rgba(22, 163, 74, 0.08)',
                            fill: true,
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        const repDeptCanvas = document.getElementById('reportDeptChart');
        if (repDeptCanvas) {
            new Chart(repDeptCanvas, {
                type: 'bar',
                data: {
                    labels: rep.deptLabels,
                    datasets: [{
                        label: 'Complaints',
                        data: rep.deptValues,
                        backgroundColor: '#2563eb',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        const repCatCanvas = document.getElementById('reportCategoryChart');
        if (repCatCanvas) {
            new Chart(repCatCanvas, {
                type: 'pie',
                data: {
                    labels: rep.catLabels,
                    datasets: [{
                        data: rep.catValues,
                        backgroundColor: ['#1d4ed8', '#0284c7', '#16a34a', '#d97706', '#7c3aed', '#dc2626'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }
    }
});
