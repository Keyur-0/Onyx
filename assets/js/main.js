/**
 * ONYX Watch Store - Main Client-Side JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Search Bar Toggle
    const searchToggle = document.getElementById('searchToggle');
    const headerSearchBar = document.getElementById('headerSearchBar');
    const searchInput = document.getElementById('headerSearchInput');

    if (searchToggle && headerSearchBar) {
        searchToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            headerSearchBar.classList.toggle('active');
            if (headerSearchBar.classList.contains('active') && searchInput) {
                searchInput.focus();
            }
        });

        document.addEventListener('click', (e) => {
            if (!headerSearchBar.contains(e.target) && !searchToggle.contains(e.target)) {
                headerSearchBar.classList.remove('active');
            }
        });
    }

    // 2. Auto-dismiss Flash Toasts
    const flashToasts = document.querySelectorAll('.flash-toast');
    flashToasts.forEach((toast) => {
        setTimeout(() => {
            toast.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(50px)';
            setTimeout(() => toast.remove(), 400);
        }, 4500);
    });

    // 3. Product Detail - Gallery Thumbnail Switcher & Zoom
    const mainGalleryImg = document.getElementById('mainGalleryImg');
    const galleryThumbs = document.querySelectorAll('.gallery-thumb');

    if (mainGalleryImg && galleryThumbs.length > 0) {
        galleryThumbs.forEach((thumb) => {
            thumb.addEventListener('click', () => {
                galleryThumbs.forEach((t) => t.classList.remove('active'));
                thumb.classList.add('active');
                const newSrc = thumb.getAttribute('data-img-src');
                if (newSrc) {
                    mainGalleryImg.style.opacity = '0.4';
                    setTimeout(() => {
                        mainGalleryImg.src = newSrc;
                        mainGalleryImg.style.opacity = '1';
                    }, 150);
                }
            });
        });
    }

    // 4. Quantity Adjusters (+ / -)
    const qtyDecreasers = document.querySelectorAll('.qty-dec');
    const qtyIncreasers = document.querySelectorAll('.qty-inc');

    qtyDecreasers.forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('.qty-input');
            if (input) {
                let val = parseInt(input.value) || 1;
                if (val > 1) {
                    input.value = val - 1;
                    triggerChange(input);
                }
            }
        });
    });

    qtyIncreasers.forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('.qty-input');
            const max = parseInt(input.getAttribute('max')) || 99;
            if (input) {
                let val = parseInt(input.value) || 1;
                if (val < max) {
                    input.value = val + 1;
                    triggerChange(input);
                }
            }
        });
    });

    function triggerChange(element) {
        const event = new Event('change', { bubbles: true });
        element.dispatchEvent(event);
    }

    // 5. Checkout - Payment Method Selector
    const paymentOptions = document.querySelectorAll('.payment-option');
    paymentOptions.forEach((opt) => {
        opt.addEventListener('click', () => {
            paymentOptions.forEach((o) => o.classList.remove('selected'));
            opt.classList.add('selected');
            const radio = opt.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
            }
        });
    });

    // 6. Shop - Price Range Slider / Inputs sync
    const priceMin = document.getElementById('priceMinInput');
    const priceMax = document.getElementById('priceMaxInput');
    const filterForm = document.getElementById('shopFilterForm');

    // Auto-submit filter on sort change
    const sortSelect = document.getElementById('sortSelect');
    if (sortSelect && filterForm) {
        sortSelect.addEventListener('change', () => {
            filterForm.submit();
        });
    }
});

// Global Toast Creator
function showToast(message, type = 'info') {
    let container = document.querySelector('.flash-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'flash-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `flash-toast flash-${type}`;
    
    let icon = '✦';
    if (type === 'success') icon = '✓';
    if (type === 'error') icon = '⚠';

    toast.innerHTML = `
        <span class="flash-icon">${icon}</span>
        <span class="flash-text">${message}</span>
        <button type="button" class="flash-close" onclick="this.parentElement.remove();">&times;</button>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(50px)';
        setTimeout(() => toast.remove(), 400);
    }, 4000);
}
