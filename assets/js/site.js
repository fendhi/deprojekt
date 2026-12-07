const menuButton = document.querySelector('.menu-toggle');
const navigation = document.querySelector('.main-nav');
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const isCompactViewport = window.matchMedia('(max-width: 650px)').matches;
const pageTransitionStorageKey = 'deprojekt-page-transition';
const pageContent = document.querySelector('main');
const productResults = document.querySelector('.shop-results .shop-products');
const categoryStatus = document.querySelector('.shop-category-status');
const pendingPageTransition = window.sessionStorage.getItem(pageTransitionStorageKey);
let pageNavigationPending = false;
let productCategoryController = null;

if (pendingPageTransition) {
    window.sessionStorage.removeItem(pageTransitionStorageKey);
    const [rawDirection, rawTimestamp, transitionType] = pendingPageTransition.split(':');
    const direction = Number(rawDirection);
    const timestamp = Number(rawTimestamp);
    const age = Date.now() - timestamp;
    const isSwipeTransition = transitionType === 'swipe';

    if (pageContent && !prefersReducedMotion && [-1, 0, 1].includes(direction) && age >= 0 && age < 5000) {
        const keepContentVisible = isSwipeTransition || isCompactViewport;
        const entryOffset = keepContentVisible
            ? (direction === 1 ? -24 : direction === -1 ? 24 : 0)
            : (direction === 1 ? -18 : direction === -1 ? 18 : 0);
        pageContent.classList.add('is-page-transitioning');
        pageContent.style.transition = 'none';
        pageContent.style.transform = `translate3d(${entryOffset}px,0,0)`;
        pageContent.style.opacity = keepContentVisible && direction !== 0 ? '1' : '0';
        window.requestAnimationFrame(() => window.requestAnimationFrame(() => {
            pageContent.style.transition = keepContentVisible
                ? 'transform 180ms cubic-bezier(.22,.61,.36,1)'
                : 'transform 260ms cubic-bezier(.22,.61,.36,1), opacity 260ms ease';
            pageContent.style.transform = 'translate3d(0,0,0)';
            pageContent.style.opacity = '1';
        }));
        window.setTimeout(() => {
            pageContent.classList.remove('is-page-transitioning');
            pageContent.style.transition = '';
            pageContent.style.transform = '';
            pageContent.style.opacity = '';
        }, 300);
    }
}

const navigateWithPageTransition = (destination, direction, isSwipeTransition = false) => {
    if (pageNavigationPending) return;
    pageNavigationPending = true;

    if (prefersReducedMotion || !pageContent) {
        window.location.assign(destination);
        return;
    }

    const travelDirection = direction || 1;
    window.sessionStorage.setItem(pageTransitionStorageKey, `${travelDirection}:${Date.now()}${isSwipeTransition ? ':swipe' : ''}`);
    pageContent.classList.add('is-page-swiping');
    if (isSwipeTransition || isCompactViewport) {
        pageContent.style.transition = 'transform 150ms cubic-bezier(.22,.61,.36,1)';
        pageContent.style.transform = `translate3d(${travelDirection * 70}px,0,0)`;
        pageContent.style.opacity = '1';
        window.setTimeout(() => window.location.assign(destination), 150);
        return;
    }

    pageContent.style.transition = 'transform 240ms cubic-bezier(.22,.61,.36,1), opacity 240ms ease';
    pageContent.style.transform = `translate3d(${travelDirection * 105}vw,0,0)`;
    pageContent.style.opacity = '0';
    window.setTimeout(() => window.location.assign(destination), 240);
};

const loadShopCategory = async (destinationUrl, addHistoryEntry = true) => {
    if (!productResults || !categoryStatus) return;

    productCategoryController?.abort();
    productResults.classList.remove('is-product-grid-transitioning');
    productResults.style.transition = '';
    productResults.style.transform = '';
    productResults.style.opacity = '';

    const controller = new AbortController();
    productCategoryController = controller;
    productResults.setAttribute('aria-busy', 'true');
    categoryStatus.hidden = true;

    try {
        const requestUrl = new URL(destinationUrl.href);
        requestUrl.hash = '';
        const response = await fetch(requestUrl.href, {
            headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            signal: controller.signal,
        });
        if (!response.ok) throw new Error(`Category request failed with status ${response.status}`);

        const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
        const nextResults = responseDocument.querySelector('.shop-results .shop-products');
        const currentFilters = [...document.querySelectorAll('.filters a')];
        const nextFilters = [...responseDocument.querySelectorAll('.filters a')];
        const nextActiveFilter = nextFilters.find((filter) => filter.classList.contains('active'));
        if (!nextResults || !nextActiveFilter || currentFilters.length !== nextFilters.length) {
            throw new Error('The category response did not contain the expected shop content.');
        }

        if (!prefersReducedMotion) {
            productResults.classList.add('is-product-grid-transitioning');
            productResults.style.transition = 'transform 120ms cubic-bezier(.22,.61,.36,1), opacity 120ms ease';
            productResults.style.transform = 'translate3d(0,8px,0)';
            productResults.style.opacity = '0';
            await new Promise((resolve) => window.setTimeout(resolve, 120));
        }
        if (controller.signal.aborted) return;

        const scrollPosition = window.scrollY;
        productResults.innerHTML = nextResults.innerHTML;
        currentFilters.forEach((filter, index) => {
            filter.classList.toggle('active', nextFilters[index].classList.contains('active'));
        });
        const currentSearch = document.querySelector('.shop-results .search-form input[name="q"]');
        const nextSearch = responseDocument.querySelector('.shop-results .search-form input[name="q"]');
        if (currentSearch && nextSearch) currentSearch.value = nextSearch.value;
        document.querySelector('.shop-layout')?.classList.toggle(
            'shop-layout-empty',
            Boolean(responseDocument.querySelector('.shop-layout-empty')),
        );
        if (addHistoryEntry) window.history.pushState({ shopCategory: true }, '', requestUrl.href);
        window.scrollTo(0, scrollPosition);

        if (!prefersReducedMotion) {
            productResults.style.transition = 'none';
            productResults.style.transform = 'translate3d(0,8px,0)';
            productResults.style.opacity = '0';
            window.requestAnimationFrame(() => window.requestAnimationFrame(() => {
                if (productCategoryController !== controller) return;
                productResults.style.transition = 'transform 220ms cubic-bezier(.22,.61,.36,1), opacity 220ms ease';
                productResults.style.transform = 'translate3d(0,0,0)';
                productResults.style.opacity = '1';
            }));
            await new Promise((resolve) => window.setTimeout(resolve, 260));
        }
        categoryStatus.hidden = true;
    } catch (error) {
        if (controller.signal.aborted) return;
        console.error('Unable to update the product category.', error);
        categoryStatus.textContent = 'Kategori gagal dimuat. Silakan coba lagi.';
        categoryStatus.hidden = false;
    } finally {
        if (productCategoryController === controller) {
            productCategoryController = null;
            productResults.removeAttribute('aria-busy');
            productResults.classList.remove('is-product-grid-transitioning');
            productResults.style.transition = '';
            productResults.style.transform = '';
            productResults.style.opacity = '';
        }
    }
};

window.addEventListener('popstate', () => {
    const currentUrl = new URL(window.location.href);
    if (productResults && /\/shop\/?$/.test(currentUrl.pathname)) {
        void loadShopCategory(currentUrl, false);
    }
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted || !pageContent) return;
    pageNavigationPending = false;
    pageContent.classList.remove('is-page-swiping', 'is-page-transitioning');
    pageContent.style.transition = '';
    pageContent.style.transform = '';
    pageContent.style.opacity = '';
    productResults?.classList.remove('is-product-grid-transitioning');
    if (productResults) {
        productResults.style.transition = '';
        productResults.style.transform = '';
        productResults.style.opacity = '';
    }
});

menuButton?.addEventListener('click', () => {
    const expanded = menuButton.getAttribute('aria-expanded') === 'true';
    menuButton.setAttribute('aria-expanded', String(!expanded));
    menuButton.setAttribute('aria-label', expanded ? 'Buka navigasi' : 'Tutup navigasi');
    navigation?.classList.toggle('is-open', !expanded);
});

const swipePage = document.querySelector('main[data-swipe-section]');

if (swipePage) {
    let touchStart = null;
    const ignoredSwipeTargets = 'input,textarea,select,button,[contenteditable="true"],.article-community,dialog';
    const resetSwipePosition = () => {
        if (pageNavigationPending) return;
        swipePage.style.transition = prefersReducedMotion ? 'none' : 'transform 170ms ease-out, opacity 170ms ease-out';
        swipePage.style.transform = 'translate3d(0,0,0)';
        swipePage.style.opacity = '1';
        window.setTimeout(() => {
            if (!swipePage.classList.contains('is-page-swiping')) {
                swipePage.style.transition = '';
                swipePage.style.transform = '';
                swipePage.style.opacity = '';
            }
        }, prefersReducedMotion ? 0 : 180);
    };

    swipePage.addEventListener('touchstart', (event) => {
        if (pageNavigationPending || event.touches.length !== 1 || !(event.target instanceof Element) || event.target.closest(ignoredSwipeTargets)) {
            touchStart = null;
            return;
        }
        swipePage.style.transition = 'none';
        swipePage.style.transform = '';
        swipePage.style.opacity = '';
        touchStart = {
            x: event.touches[0].clientX,
            y: event.touches[0].clientY,
        };
    }, { passive: true });

    swipePage.addEventListener('touchmove', (event) => {
        if (!touchStart || event.touches.length !== 1) return;
        const deltaX = event.touches[0].clientX - touchStart.x;
        const deltaY = event.touches[0].clientY - touchStart.y;
        if (Math.abs(deltaX) > 12 && Math.abs(deltaX) > Math.abs(deltaY)) {
            event.preventDefault();
            const section = swipePage.getAttribute('data-swipe-section');
            const allowedDirection = (section === 'products' && deltaX > 0) || (section === 'journal' && deltaX < 0);
            if (allowedDirection) {
                const offset = Math.max(-42, Math.min(42, deltaX * 0.28));
                swipePage.style.transform = `translate3d(${offset}px,0,0)`;
                swipePage.style.opacity = isCompactViewport ? '1' : String(1 - Math.min(Math.abs(offset) / 300, 0.12));
            }
        }
    }, { passive: false });

    swipePage.addEventListener('touchend', (event) => {
        if (!touchStart || event.changedTouches.length !== 1) {
            resetSwipePosition();
            touchStart = null;
            return;
        }
        const deltaX = event.changedTouches[0].clientX - touchStart.x;
        const deltaY = event.changedTouches[0].clientY - touchStart.y;
        touchStart = null;

        if (Math.abs(deltaX) < 75 || Math.abs(deltaX) <= Math.abs(deltaY) * 1.25) {
            resetSwipePosition();
            return;
        }

        const section = swipePage.getAttribute('data-swipe-section');
        const destination = deltaX > 0 && section === 'products'
            ? swipePage.getAttribute('data-swipe-journal-url')
            : deltaX < 0 && section === 'journal'
                ? swipePage.getAttribute('data-swipe-products-url')
                : null;
        if (!destination) {
            resetSwipePosition();
            return;
        }

        event.preventDefault();
        navigateWithPageTransition(destination, deltaX > 0 ? 1 : -1, true);
    }, { passive: false });

    swipePage.addEventListener('touchcancel', () => {
        touchStart = null;
        resetSwipePosition();
    }, { passive: true });
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (pageNavigationPending) {
        event.preventDefault();
        return;
    }
    const link = event.target.closest('a[href]');
    if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;

    const destinationUrl = new URL(link.href, window.location.href);
    const currentUrl = new URL(window.location.href);
    const isShopCategoryPath = /\/shop\/?$/.test(destinationUrl.pathname);

    if (destinationUrl.origin !== currentUrl.origin) return;
    if (isShopCategoryPath && /\/shop\/?$/.test(currentUrl.pathname)) {
        event.preventDefault();
        if (destinationUrl.search !== currentUrl.search) void loadShopCategory(destinationUrl);
        return;
    }

    if (isShopCategoryPath && destinationUrl.searchParams.has('category')) destinationUrl.hash = 'product-categories';

    if (destinationUrl.pathname === currentUrl.pathname && destinationUrl.search === currentUrl.search) {
        return;
    }

    const destinationSection = link.dataset.sectionDestination
        || (/\/(blog|article)(\/|$)/.test(destinationUrl.pathname) ? 'journal' : (/\/(shop|product)(\/|$)/.test(destinationUrl.pathname) ? 'products' : ''));
    const direction = destinationSection === 'journal' ? 1 : destinationSection === 'products' ? -1 : 0;
    event.preventDefault();
    navigateWithPageTransition(destinationUrl.href, direction);
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const opener = event.target.closest('[data-comment-dialog-open]');
    if (opener) {
        const dialog = document.getElementById(opener.getAttribute('data-comment-dialog-open'));
        if (dialog instanceof HTMLDialogElement) dialog.showModal();
        return;
    }

    const closer = event.target.closest('[data-comment-dialog-close]');
    if (closer) {
        closer.closest('dialog')?.close();
        return;
    }

    if (event.target instanceof HTMLDialogElement && event.target.classList.contains('comment-modal')) {
        event.target.close();
    }
});

const articleCommunity = document.querySelector('.article-community');

if (articleCommunity) {
    let toast;
    let toastTimer;
    let lastTouchAt = 0;
    let lastTouchTarget = null;
    let lastHeartAnimationAt = 0;

    const showToast = (message) => {
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'community-toast';
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            document.body.append(toast);
        }
        toast.textContent = message;
        toast.classList.add('is-visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 1900);
    };

    const submitLike = async (form, fromDoubleTap = false) => {
        const button = form.querySelector('button[type="submit"]');
        if (!button || button.disabled) return;

        if (fromDoubleTap && button.getAttribute('aria-pressed') === 'true') {
            showToast('Artikel sudah disukai');
            return;
        }

        button.disabled = true;
        try {
            const response = await fetch(form.getAttribute('action'), {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            const result = await response.json().catch(() => null);
            if (!response.ok || !result?.success) {
                throw new Error(result?.message || 'Suka belum bisa diperbarui. Coba lagi.');
            }

            const liked = Boolean(result.liked);
            button.setAttribute('aria-pressed', String(liked));
            button.classList.toggle('is-active', liked);
            button.textContent = form.dataset.likeKind === 'post'
                ? `${liked ? '♥ Disukai' : '♡ Suka'} · ${result.count}`
                : `${liked ? '♥' : '♡'} Suka · ${result.count}`;
            showToast(liked ? 'Suka diberikan!' : 'Suka dibatalkan');
        } catch (error) {
            showToast(error instanceof Error ? error.message : 'Suka belum bisa diperbarui. Coba lagi.');
        } finally {
            button.disabled = false;
        }
    };

    articleCommunity.addEventListener('submit', (event) => {
        const form = event.target.closest('.js-like-form');
        if (!form) return;
        event.preventDefault();
        submitLike(form);
    });

    const activateDoubleTap = (cover) => {
        const now = Date.now();
        if (now - lastHeartAnimationAt < 400) return;
        lastHeartAnimationAt = now;

        cover.classList.remove('heart-pop');
        void cover.offsetWidth;
        cover.classList.add('heart-pop');
        window.setTimeout(() => cover.classList.remove('heart-pop'), 750);

        const postLikeForm = articleCommunity.querySelector('[data-like-kind="post"]');
        if (postLikeForm) submitLike(postLikeForm, true);
    };

    document.addEventListener('dblclick', (event) => {
        const cover = event.target.closest('[data-double-tap-like]');
        if (cover) activateDoubleTap(cover);
    });

    document.addEventListener('pointerup', (event) => {
        if (event.pointerType === 'mouse') return;
        const cover = event.target.closest('[data-double-tap-like]');
        if (!cover) return;

        const now = Date.now();
        if (lastTouchTarget === cover && now - lastTouchAt < 360) {
            activateDoubleTap(cover);
            lastTouchAt = 0;
            lastTouchTarget = null;
        } else {
            lastTouchAt = now;
            lastTouchTarget = cover;
        }
    });
}
