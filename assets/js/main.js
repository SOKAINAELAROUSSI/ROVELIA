const menuButton = document.querySelector('.menu-toggle');
const mainNav = document.querySelector('.main-nav');
menuButton?.addEventListener('click', () => {
    const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
    menuButton.setAttribute('aria-expanded', String(!isOpen));
    mainNav?.classList.toggle('is-open', !isOpen);
});

document.querySelectorAll('.hero-home-slider').forEach((slider) => {
    const slides = Array.from(slider.querySelectorAll('.hero-home-slide'));
    const dots = Array.from(slider.querySelectorAll('.hero-dots button'));
    const prev = slider.querySelector('.hero-nav-prev');
    const next = slider.querySelector('.hero-nav-next');
    if (slides.length === 0) return;
    let index = slides.findIndex((slide) => slide.classList.contains('is-active'));
    if (index < 0) index = 0;

    const render = (nextIndex) => {
        index = (nextIndex + slides.length) % slides.length;
        slides.forEach((slide, slideIndex) => slide.classList.toggle('is-active', slideIndex === index));
        dots.forEach((dot, dotIndex) => dot.classList.toggle('is-active', dotIndex === index));
    };

    prev?.addEventListener('click', () => render(index - 1));
    next?.addEventListener('click', () => render(index + 1));
    dots.forEach((dot, dotIndex) => dot.addEventListener('click', () => render(dotIndex)));
    if (slides.length > 1) {
        setInterval(() => render(index + 1), 5500);
    }
});

document.querySelectorAll('.detail-gallery').forEach((gallery) => {
    const mainImage = gallery.querySelector('[data-gallery-main]');
    const thumbnails = Array.from(gallery.querySelectorAll('[data-gallery-image]'));
    thumbnails.forEach((thumbnail) => {
        thumbnail.addEventListener('click', () => {
            if (!mainImage) return;
            mainImage.src = thumbnail.dataset.galleryImage || '';
            thumbnails.forEach((item) => {
                const isActive = item === thumbnail;
                item.classList.toggle('is-active', isActive);
                item.setAttribute('aria-pressed', String(isActive));
            });
        });
    });
});

document.querySelectorAll('.detail-color-picker').forEach((picker) => {
    const variantSelect = picker.closest('form')?.querySelector('[data-variant-select]');
    const colorChoices = Array.from(picker.querySelectorAll('[data-color-choice]'));
    const selectedColor = picker.querySelector('[data-selected-color]');
    if (!variantSelect || colorChoices.length === 0) return;

    const selectColor = (choice) => {
        const colorId = choice.dataset.colorChoice;
        const matchingOptions = [];
        Array.from(variantSelect.options).forEach((option) => {
            const matches = option.dataset.colorId === colorId;
            option.hidden = !matches;
            option.disabled = !matches;
            if (matches) matchingOptions.push(option);
        });
        if (matchingOptions.length > 0) {
            variantSelect.value = matchingOptions[0].value;
        }
        colorChoices.forEach((item) => {
            const isActive = item === choice;
            item.classList.toggle('is-active', isActive);
            item.setAttribute('aria-pressed', String(isActive));
        });
        if (selectedColor) {
            selectedColor.textContent = choice.getAttribute('title') || '';
        }
    };

    colorChoices.forEach((choice) => choice.addEventListener('click', () => selectColor(choice)));
    selectColor(colorChoices.find((choice) => choice.classList.contains('is-active')) || colorChoices[0]);
});

const filterSidebar = document.getElementById('shopFilters');
const filterSheet = filterSidebar?.querySelector('.shop-filter-sheet');
const openFilterButtons = document.querySelectorAll('[data-filter-open]');
const closeFilterButtons = filterSidebar?.querySelectorAll('[data-filter-close]') || [];
const openFilters = () => {
    if (!filterSidebar) return;
    filterSidebar.classList.add('is-open');
    document.body.classList.add('filters-open');
};
const closeFilters = () => {
    if (!filterSidebar) return;
    filterSidebar.classList.remove('is-open');
    document.body.classList.remove('filters-open');
};
openFilterButtons.forEach((button) => button.addEventListener('click', openFilters));
closeFilterButtons.forEach((button) => button.addEventListener('click', closeFilters));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeFilters();
});

if (filterSheet) {
    const minInput = filterSheet.querySelector('input[name="prix_min"]');
    const maxInput = filterSheet.querySelector('input[name="prix_max"]');
    const minRange = filterSheet.querySelector('.shop-range-min');
    const maxRange = filterSheet.querySelector('.shop-range-max');
    const track = filterSheet.querySelector('.shop-price-track');
    const minLabel = filterSheet.querySelector('.shop-price-min-label');
    const maxLabel = filterSheet.querySelector('.shop-price-max-label');
    const minLimit = Number(minRange?.min || 0);
    const maxLimit = Number(minRange?.max || 2000);

    const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
    const updateTrack = () => {
        if (!minRange || !maxRange || !track) return;
        const minValue = clamp(Number(minRange.value), minLimit, maxLimit);
        const maxValue = clamp(Number(maxRange.value), minLimit, maxLimit);
        const start = ((minValue - minLimit) / (maxLimit - minLimit)) * 100;
        const end = ((maxValue - minLimit) / (maxLimit - minLimit)) * 100;
        track.style.background = `linear-gradient(90deg, #e7d6d8 ${start}%, #72253b ${start}%, #72253b ${end}%, #e7d6d8 ${end}%)`;
        if (minLabel) minLabel.textContent = `${minValue} DH`;
        if (maxLabel) maxLabel.textContent = `${maxValue} DH`;
    };
    const syncFromInputs = () => {
        if (!minInput || !maxInput || !minRange || !maxRange) return;
        let minValue = clamp(Number(minInput.value || 0), minLimit, maxLimit);
        let maxValue = clamp(Number(maxInput.value || maxLimit), minLimit, maxLimit);
        if (minValue > maxValue) [minValue, maxValue] = [maxValue, minValue];
        minRange.value = String(minValue);
        maxRange.value = String(maxValue);
        updateTrack();
    };
    const syncFromRange = (source) => {
        if (!minInput || !maxInput || !minRange || !maxRange) return;
        let minValue = Number(minRange.value);
        let maxValue = Number(maxRange.value);
        if (minValue > maxValue) {
            if (source === 'min') { maxValue = minValue; maxRange.value = String(maxValue); }
            else { minValue = maxValue; minRange.value = String(minValue); }
        }
        minInput.value = String(minValue);
        maxInput.value = String(maxValue);
        updateTrack();
    };

    minRange?.addEventListener('input', () => syncFromRange('min'));
    maxRange?.addEventListener('input', () => syncFromRange('max'));
    minInput?.addEventListener('change', syncFromInputs);
    maxInput?.addEventListener('change', syncFromInputs);
    syncFromInputs();
}
document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const inputId = button.getAttribute('data-password-toggle');
        const input = inputId ? document.getElementById(inputId) : null;
        if (!input) return;
        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        button.setAttribute('aria-label', showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        const icon = button.querySelector('i');
        if (icon) {
            icon.className = showPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        }
    });
});
const searchToggle = document.querySelector('[data-search-toggle]');
const headerSearch = document.getElementById('headerSearchForm');
headerSearch?.addEventListener('submit', (event) => {
    event.preventDefault();
    const input = headerSearch.querySelector('input[name="q"]');
    const query = input?.value.trim() || '';
    if (!query) {
        input?.focus();
        return;
    }
    const url = new URL(headerSearch.action, window.location.href);
    url.search = '';
    url.searchParams.set('q', query);
    url.hash = 'catalogue';
    window.location.href = url.toString();
});
searchToggle?.addEventListener('click', () => {
    const open = searchToggle.getAttribute('aria-expanded') === 'true';
    searchToggle.setAttribute('aria-expanded', String(!open));
    headerSearch?.classList.toggle('is-open', !open);
    if (!open) headerSearch?.querySelector('input')?.focus();
});
document.addEventListener('click', (event) => {
    if (!searchToggle || !headerSearch) return;
    if (!headerSearch.classList.contains('is-open')) return;
    if (headerSearch.contains(event.target) || searchToggle.contains(event.target)) return;
    if (window.innerWidth > 991) return;
    searchToggle.setAttribute('aria-expanded', 'false');
    headerSearch.classList.remove('is-open');
});