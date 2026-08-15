/**
 * JobConnect - Analytics Dashboard Chart.js Initializer
 */

document.addEventListener('DOMContentLoaded', function () {
    const analyticsContainer = document.getElementById('analyticsDashboard');
    if (!analyticsContainer) return; // Exit if not on analytics page

    fetch(BASE_URL + '/ajax/analytics_data.php')
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                console.error('Analytics Data Error:', data.error);
                return;
            }

            // 1. Applications Per Day (Line Chart)
            const ctxApps = document.getElementById('chartAppsPerDay');
            if (ctxApps) {
                new Chart(ctxApps, {
                    type: 'line',
                    data: {
                        labels: data.applications_per_day.labels,
                        datasets: [{
                            label: 'Applications',
                            data: data.applications_per_day.data,
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.15)',
                            fill: true,
                            tension: 0.4,
                            borderWidth: 3,
                            pointRadius: 5,
                            pointBackgroundColor: '#2563eb'
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } }
                        }
                    }
                });
            }

            // 2. Jobs by Category (Doughnut Chart)
            const ctxCat = document.getElementById('chartJobsCategory');
            if (ctxCat) {
                new Chart(ctxCat, {
                    type: 'doughnut',
                    data: {
                        labels: data.jobs_by_category.labels,
                        datasets: [{
                            data: data.jobs_by_category.data,
                            backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#64748b', '#06b6d4'],
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: { position: 'bottom' }
                        }
                    }
                });
            }

            // 3. Applications by Status (Pie Chart)
            const ctxStatus = document.getElementById('chartAppStatus');
            if (ctxStatus) {
                new Chart(ctxStatus, {
                    type: 'pie',
                    data: {
                        labels: data.applications_by_status.labels,
                        datasets: [{
                            data: data.applications_by_status.data,
                            backgroundColor: ['#f59e0b', '#06b6d4', '#10b981', '#ef4444'],
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: { position: 'bottom' }
                        }
                    }
                });
            }

            // 4. Users by Role (Bar Chart)
            const ctxRoles = document.getElementById('chartUsersRole');
            if (ctxRoles) {
                new Chart(ctxRoles, {
                    type: 'bar',
                    data: {
                        labels: data.users_by_role.labels,
                        datasets: [{
                            label: 'User Count',
                            data: data.users_by_role.data,
                            backgroundColor: ['#3b82f6', '#10b981', '#6366f1'],
                            borderRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }
        })
        .catch(err => console.error('Failed to load analytics charts:', err));
});
