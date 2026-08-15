/**
 * JobConnect - AJAX Real-Time Search & Filtering Script
 */

document.addEventListener('DOMContentLoaded', function () {
    const searchForm   = document.getElementById('jobSearchForm');
    const jobsContainer = document.getElementById('jobsResultsContainer');
    const paginationBox = document.getElementById('paginationContainer');
    const jobCountBox   = document.getElementById('totalJobCount');
    const loaderBox     = document.getElementById('ajaxSearchLoader');

    if (!jobsContainer) return; // Exit if not on jobs search page

    let debounceTimer;

    // Fetch matching jobs from backend AJAX endpoint
    function performSearch(page = 1) {
        if (loaderBox) loaderBox.classList.remove('d-none');
        jobsContainer.style.opacity = '0.5';

        // Gather all filter values
        const keyword    = document.getElementById('filter_keyword')?.value || '';
        const location   = document.getElementById('filter_location')?.value || '';
        const categoryId = document.getElementById('filter_category')?.value || '';
        const jobType    = document.getElementById('filter_job_type')?.value || '';
        const experience = document.getElementById('filter_experience')?.value || '';
        const salaryMin  = document.getElementById('filter_salary_min')?.value || '';

        const queryParams = new URLSearchParams({
            keyword: keyword,
            location: location,
            category_id: categoryId,
            job_type: jobType,
            experience: experience,
            salary_min: salaryMin,
            page: page
        });

        fetch(BASE_URL + '/ajax/search_jobs.php?' + queryParams.toString())
            .then(response => response.json())
            .then(data => {
                if (loaderBox) loaderBox.classList.add('d-none');
                jobsContainer.style.opacity = '1';

                if (data.success) {
                    jobsContainer.innerHTML = data.html;
                    if (paginationBox) paginationBox.innerHTML = data.pagination_html;
                    if (jobCountBox) jobCountBox.textContent = data.total_jobs;
                } else {
                    jobsContainer.innerHTML = `<div class="col-12 text-center text-danger py-4">Error loading jobs: ${data.error}</div>`;
                }
            })
            .catch(error => {
                if (loaderBox) loaderBox.classList.add('d-none');
                jobsContainer.style.opacity = '1';
                console.error('AJAX Search Error:', error);
            });
    }

    // Debounced input handler for keyword & location fields
    function triggerDebouncedSearch() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => performSearch(1), 300);
    }

    // Attach event listeners to filter controls
    const textInputs = document.querySelectorAll('.ajax-filter-text');
    textInputs.forEach(input => {
        input.addEventListener('keyup', triggerDebouncedSearch);
        input.addEventListener('search', () => performSearch(1));
    });

    const selectInputs = document.querySelectorAll('.ajax-filter-select');
    selectInputs.forEach(select => {
        select.addEventListener('change', () => performSearch(1));
    });

    // Pagination click handler
    if (paginationBox) {
        paginationBox.addEventListener('click', function (e) {
            const pageLink = e.target.closest('.page-link');
            if (pageLink && !pageLink.parentElement.classList.contains('disabled')) {
                e.preventDefault();
                const targetPage = pageLink.getAttribute('data-page');
                if (targetPage) {
                    performSearch(targetPage);
                    window.scrollTo({ top: 300, behavior: 'smooth' });
                }
            }
        });
    }

    // Initial search load if page parameters exist
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('keyword') || urlParams.has('location') || urlParams.has('category')) {
        performSearch(1);
    }
});
