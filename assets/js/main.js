/**
 * JobConnect - Global Application JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    // Auto dismiss flash alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) {
                bsAlert.close();
            }
        }, 5000);
    });

    // Initialize Bootstrap tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Form confirmation prompts
    const confirmActions = document.querySelectorAll('[data-confirm]');
    confirmActions.forEach(function (element) {
        element.addEventListener('click', function (e) {
            const message = this.getAttribute('data-confirm') || 'Are you sure you want to perform this action?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Dynamic save/bookmark job handler via AJAX
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-save-job');
        if (btn) {
            e.preventDefault();
            const jobId = btn.getAttribute('data-job-id');
            const icon = btn.querySelector('i');
            
            fetch(BASE_URL + '/ajax/toggle_save_job.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'job_id=' + encodeURIComponent(jobId)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.saved) {
                        btn.classList.add('text-warning');
                        icon.classList.remove('far');
                        icon.classList.add('fas');
                    } else {
                        btn.classList.remove('text-warning');
                        icon.classList.remove('fas');
                        icon.classList.add('far');
                    }
                } else {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        alert(data.message || 'Action failed');
                    }
                }
            })
            .catch(error => {
                console.error('Bookmark error:', error);
            });
        }
    });
});
