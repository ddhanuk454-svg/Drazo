'use strict';

const menuToggle = document.querySelector('.menu-toggle');
const navigation = document.querySelector('.main-nav');

if (menuToggle && navigation) {
    menuToggle.addEventListener('click', () => {
        const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!isOpen));
        navigation.classList.toggle('is-open', !isOpen);
    });

    navigation.addEventListener('click', (event) => {
        if (event.target instanceof HTMLAnchorElement) {
            menuToggle.setAttribute('aria-expanded', 'false');
            navigation.classList.remove('is-open');
        }
    });
}

const sortForm = document.querySelector('.sort-form');
const sortSelect = document.querySelector('#sort-products');

if (sortForm && sortSelect) {
    sortSelect.addEventListener('change', () => sortForm.requestSubmit());
}

document.querySelectorAll('[data-hero-slideshow]').forEach((slideshow) => {
    const slides = Array.from(slideshow.querySelectorAll('.hero-slide'));
    const currentSlide = slideshow.parentElement?.querySelector('[data-hero-slide-current]');
    if (slides.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    let activeIndex = 0;
    const showSlide = (nextIndex) => {
        slides[activeIndex].classList.remove('is-active');
        slides[activeIndex].setAttribute('aria-hidden', 'true');
        slides[activeIndex].tabIndex = -1;
        activeIndex = nextIndex;
        slides[activeIndex].classList.add('is-active');
        slides[activeIndex].setAttribute('aria-hidden', 'false');
        slides[activeIndex].tabIndex = 0;
        if (currentSlide) {
            currentSlide.textContent = String(activeIndex + 1);
        }
    };

    const interval = Number(slideshow.dataset.heroInterval) || 1000;
    window.setInterval(() => showSlide((activeIndex + 1) % slides.length), interval);
});

const searchInput = document.querySelector('#site-search');
const searchForm = searchInput instanceof HTMLInputElement ? searchInput.form : null;
const searchSuggestions = document.querySelector('#search-suggestions');

if (searchInput instanceof HTMLInputElement && searchForm && searchSuggestions instanceof HTMLElement) {
    let searchTimer = 0;
    let requestController = null;

    const hideSearchSuggestions = () => {
        searchSuggestions.hidden = true;
        searchSuggestions.replaceChildren();
        searchInput.setAttribute('aria-expanded', 'false');
    };

    const showSearchMessage = (message, isError) => {
        searchSuggestions.replaceChildren();
        const status = document.createElement('div');
        status.className = isError ? 'search-suggestion-message is-error' : 'search-suggestion-message';
        status.setAttribute('role', 'status');
        status.textContent = message;
        searchSuggestions.append(status);
        searchSuggestions.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
    };

    const renderSearchResults = (results) => {
        searchSuggestions.replaceChildren();
        if (results.length === 0) {
            showSearchMessage('No matching products found.', false);
            return;
        }

        results.forEach((result) => {
            const link = document.createElement('a');
            link.className = 'search-suggestion';
            link.href = result.url;
            link.setAttribute('role', 'option');

            const details = document.createElement('span');
            details.className = 'search-suggestion-details';
            const name = document.createElement('strong');
            name.textContent = result.name;
            const category = document.createElement('span');
            category.textContent = result.category;
            details.append(name, category);

            const price = document.createElement('span');
            price.className = 'search-suggestion-price';
            price.textContent = `₹${result.price}`;
            link.append(details, price);
            searchSuggestions.append(link);
        });

        searchSuggestions.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
    };

    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        if (requestController) {
            requestController.abort();
            requestController = null;
        }

        const query = searchInput.value.trim();
        if (query.length < 2) {
            hideSearchSuggestions();
            return;
        }

        showSearchMessage('Searching products…', false);
        searchTimer = window.setTimeout(async () => {
            const controller = new AbortController();
            requestController = controller;
            try {
                const endpoint = searchInput.dataset.suggestionsUrl;
                if (!endpoint) {
                    throw new Error('Search endpoint is not configured.');
                }
                const response = await fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                if (!response.ok) {
                    throw new Error(`Search request failed with status ${response.status}.`);
                }
                const payload = await response.json();
                if (searchInput.value.trim() === query) {
                    renderSearchResults(Array.isArray(payload.results) ? payload.results : []);
                }
            } catch (error) {
                if (error instanceof DOMException && error.name === 'AbortError') {
                    return;
                }
                showSearchMessage('Live search is unavailable. Press Enter to search.', true);
            } finally {
                if (requestController === controller) {
                    requestController = null;
                }
            }
        }, 180);
    });

    searchInput.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hideSearchSuggestions();
        } else if (event.key === 'ArrowDown') {
            const firstSuggestion = searchSuggestions.querySelector('a');
            if (firstSuggestion instanceof HTMLAnchorElement) {
                event.preventDefault();
                firstSuggestion.focus();
            }
        }
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Node && !searchForm.contains(event.target)) {
            hideSearchSuggestions();
        }
    });

    searchForm.addEventListener('submit', hideSearchSuggestions);
}
