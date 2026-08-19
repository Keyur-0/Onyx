/**
 * ONYX Watch Store - Admin Portal JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Live Table Search Filter
    const searchInputs = document.querySelectorAll('[data-table-search]');
    searchInputs.forEach((input) => {
        const tableId = input.getAttribute('data-table-search');
        const table = document.getElementById(tableId);
        if (!table) return;

        input.addEventListener('input', () => {
            const query = input.value.toLowerCase().trim();
            const rows = table.querySelectorAll('tbody tr');

            rows.forEach((row) => {
                const text = row.textContent.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });

    // 2. Image Preview for File Inputs
    const fileInputs = document.querySelectorAll('.image-file-input');
    fileInputs.forEach((input) => {
        const previewId = input.getAttribute('data-preview-target');
        const previewEl = document.getElementById(previewId);
        if (!previewEl) return;

        input.addEventListener('change', () => {
            const file = input.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    previewEl.src = e.target.result;
                    previewEl.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    });

    // 3. Confirm Delete Actions
    const deleteBtns = document.querySelectorAll('.confirm-delete');
    deleteBtns.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            const name = btn.getAttribute('data-item-name') || 'this item';
            if (!confirm(`Are you sure you want to permanently delete ${name}? This action cannot be undone.`)) {
                e.preventDefault();
            }
        });
    });
});
