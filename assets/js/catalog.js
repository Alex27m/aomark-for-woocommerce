(function () {
	'use strict';

	function ready(callback) {
		if (document.readyState !== 'loading') {
			callback();
		} else {
			document.addEventListener('DOMContentLoaded', callback);
		}
	}

	function debounce(callback, delay) {
		var timer = null;
		return function () {
			var context = this;
			var args = arguments;
			window.clearTimeout(timer);
			timer = window.setTimeout(function () {
				callback.apply(context, args);
			}, delay);
		};
	}

	function getConfig() {
		return window.VeltomCatalogConfig || {
			ajaxUrl: '',
			nonce: '',
			i18n: {
				loading: 'Učitavanje...',
				error: 'Došlo je do greške. Pokušajte ponovo.'
			}
		};
	}

	function parseSettings(element) {
		var raw = element.getAttribute('data-settings') || '{}';
		try {
			return JSON.parse(raw);
		} catch (error) {
			return {};
		}
	}

	function supportsHistoryState() {
		return !!(window.history && window.history.replaceState && window.history.pushState && window.URL && window.URLSearchParams);
	}

	function isPlainLeftClick(event) {
		return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
	}

	function parsePositiveInt(value, fallback) {
		var parsed = parseInt(value || '', 10);
		return parsed > 0 ? parsed : (fallback || 0);
	}

	function replaceFragments(fragments) {
		if (!fragments || typeof fragments !== 'object') {
			return;
		}

		if (window.jQuery) {
			window.jQuery.each(fragments, function (selector, html) {
				window.jQuery(selector).replaceWith(html);
			});
			window.jQuery(document.body).trigger('wc_fragments_refreshed');
			return;
		}

		Object.keys(fragments).forEach(function (selector) {
			var nodes;
			try {
				nodes = document.querySelectorAll(selector);
			} catch (error) {
				return;
			}

			nodes.forEach(function (node) {
				var temp = document.createElement('div');
				temp.innerHTML = fragments[selector];
				if (temp.firstElementChild) {
					node.replaceWith(temp.firstElementChild.cloneNode(true));
				}
			});
		});
	}

	var floatingTooltip = null;
	var floatingTooltipTimer = null;

	function getFloatingTooltip() {
		if (floatingTooltip) {
			return floatingTooltip;
		}

		floatingTooltip = document.createElement('div');
		floatingTooltip.className = 'veltom-catalog-tooltip';
		floatingTooltip.setAttribute('role', 'status');
		floatingTooltip.setAttribute('aria-live', 'polite');
		floatingTooltip.setAttribute('aria-hidden', 'true');
		document.body.appendChild(floatingTooltip);

		return floatingTooltip;
	}

	function hideElementTooltip() {
		var tooltip = getFloatingTooltip();

		window.clearTimeout(floatingTooltipTimer);
		tooltip.classList.remove('is-visible', 'is-below', 'is-toast');
		tooltip.setAttribute('aria-hidden', 'true');
	}

	function normaliseTooltipMessage(message, fallback) {
		var value = String(message || '').trim();

		if (!value || value === '✓' || value === '✔') {
			return fallback || 'Dodato!';
		}

		return value;
	}

	function showElementTooltip(element, message, duration) {
		var tooltip;
		var rect;
		var tooltipRect;
		var viewportWidth;
		var viewportHeight;
		var margin = 8;
		var gap = 10;
		var center;
		var left;
		var top;
		var arrowLeft;

		if (!element || !message) {
			return;
		}

		window.clearTimeout(floatingTooltipTimer);
		window.clearTimeout(element.veltomTooltipTimer);

		tooltip = getFloatingTooltip();
		tooltip.textContent = message;
		tooltip.classList.remove('is-visible', 'is-below', 'is-toast');
		tooltip.style.left = '0px';
		tooltip.style.top = '0px';
		tooltip.style.setProperty('--veltom-tooltip-arrow-left', '50%');
		tooltip.setAttribute('aria-hidden', 'false');

		viewportWidth = window.innerWidth || document.documentElement.clientWidth || 0;
		viewportHeight = window.innerHeight || document.documentElement.clientHeight || 0;

		if (viewportWidth && viewportWidth < 480) {
			tooltip.classList.add('is-toast', 'is-visible');
			tooltip.style.left = '50%';
			tooltip.style.top = Math.max(margin, viewportHeight - 84) + 'px';

			if (duration !== 0) {
				floatingTooltipTimer = window.setTimeout(hideElementTooltip, duration || 1700);
				element.veltomTooltipTimer = floatingTooltipTimer;
			}
			return;
		}

		tooltip.classList.add('is-visible');

		rect = element.getBoundingClientRect();
		tooltipRect = tooltip.getBoundingClientRect();
		center = rect.left + rect.width / 2;
		left = center - tooltipRect.width / 2;
		left = Math.max(margin, Math.min(left, viewportWidth - tooltipRect.width - margin));
		top = rect.top - tooltipRect.height - gap;

		if (top < margin) {
			top = rect.bottom + gap;
			tooltip.classList.add('is-below');
		}

		arrowLeft = center - left;
		arrowLeft = Math.max(12, Math.min(arrowLeft, tooltipRect.width - 12));

		tooltip.style.left = Math.round(left) + 'px';
		tooltip.style.top = Math.round(top) + 'px';
		tooltip.style.setProperty('--veltom-tooltip-arrow-left', Math.round(arrowLeft) + 'px');

		if (duration !== 0) {
			floatingTooltipTimer = window.setTimeout(hideElementTooltip, duration || 1700);
			element.veltomTooltipTimer = floatingTooltipTimer;
		}
	}

	function isFromInsideElement(event, element) {
		var relatedTarget = event.relatedTarget;

		return relatedTarget && (relatedTarget === element || element.contains(relatedTarget));
	}

	function getOptionsTooltipButton(event, root) {
		var button = event.target.closest('.veltom-catalog-card__cart-button--options');

		if (!button || !root.contains(button)) {
			return null;
		}

		return button;
	}


	function Catalog(element) {
		this.element = element;
		this.settings = parseSettings(element);
		this.state = {
			page: parseInt(element.getAttribute('data-page') || '1', 10),
			category: parseInt(element.getAttribute('data-category') || '0', 10),
			search: '',
			sorting: element.getAttribute('data-sorting') || this.settings.default_sorting || 'menu_order',
			categoryUrl: ''
		};
		this.pushNextHistoryState = false;

		this.productsTarget = element.querySelector('[data-veltom-products]');
		this.resultCountTarget = element.querySelector('[data-veltom-result-count]');
		this.paginationTarget = element.querySelector('[data-veltom-pagination]');
		this.archiveDescriptionTarget = element.querySelector('[data-veltom-archive-description]');
		this.externalDescriptionTarget = null;
		this.searchForm = element.querySelector('.veltom-catalog__search');
		this.searchInput = element.querySelector('.veltom-catalog__search-input');
		this.sortingSelect = element.querySelector('.veltom-catalog__sorting-select');
		this.filterToggle = element.querySelector('.veltom-catalog__mobile-filter-toggle');
		this.filterOverlay = element.querySelector('.veltom-catalog__mobile-filter-overlay');
		this.filterClose = element.querySelector('.veltom-catalog__filters-close');

		this.init();
	}



	Catalog.prototype.getExternalDescriptionTarget = function () {
		var selector = String(this.settings.external_description_selector || '').trim();

		if (!selector) {
			return null;
		}

		try {
			return document.querySelector(selector);
		} catch (error) {
			return null;
		}
	};

	Catalog.prototype.getCategoryUrl = function (category) {
		var selector = '.veltom-catalog__category-button[data-category="' + String(parseInt(category || 0, 10)) + '"]';
		var link = this.element.querySelector(selector);

		if (!link) {
			return '';
		}

		return link.getAttribute('data-category-url') || link.getAttribute('href') || '';
	};

	Catalog.prototype.applyState = function (state) {
		if (!state) {
			return;
		}

		this.state.category = parsePositiveInt(state.category, 0);
		this.state.page = parsePositiveInt(state.page, 1);
		this.state.search = String(state.search || '').trim();
		this.state.sorting = state.sorting || this.settings.default_sorting || 'menu_order';
		this.state.categoryUrl = state.categoryUrl || this.getCategoryUrl(this.state.category);

		if (this.searchInput) {
			this.searchInput.value = this.state.search;
		}

		if (this.sortingSelect) {
			this.sortingSelect.value = this.state.sorting;
		}

		this.updateActiveCategory();
	};

	Catalog.prototype.init = function () {
		var self = this;

		this.state.categoryUrl = this.getCategoryUrl(this.state.category) || window.location.href;
		this.externalDescriptionTarget = this.getExternalDescriptionTarget();

		if (this.filterToggle) {
			this.filterToggle.addEventListener('click', function () {
				self.openMobileFilters();
			});
		}

		if (this.filterOverlay) {
			this.filterOverlay.addEventListener('click', function () {
				self.closeMobileFilters();
			});
		}

		if (this.filterClose) {
			this.filterClose.addEventListener('click', function () {
				self.closeMobileFilters();
			});
		}

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && self.element.classList.contains('is-filter-open')) {
				self.closeMobileFilters();
			}
		});

		window.addEventListener('popstate', function (event) {
			var historyState = event.state || {};
			if (!historyState.veltomCatalog || historyState.id !== self.element.id || !historyState.catalogState) {
				return;
			}

			self.applyState(historyState.catalogState);
			self.fetch(false, false);
		});

		if (this.searchForm) {
			this.searchForm.addEventListener('submit', function (event) {
				event.preventDefault();
				self.state.search = self.searchInput ? self.searchInput.value.trim() : '';
				self.state.page = 1;
				self.fetch();
			});
		}

		if (this.searchInput) {
			this.searchInput.addEventListener('input', debounce(function () {
				self.state.search = self.searchInput.value.trim();
				self.state.page = 1;
				self.fetch();
			}, 380));
		}

		this.element.addEventListener('mouseover', function (event) {
			var optionsButton = getOptionsTooltipButton(event, self.element);

			if (!optionsButton || isFromInsideElement(event, optionsButton)) {
				return;
			}

			showElementTooltip(optionsButton, optionsButton.getAttribute('data-tooltip') || 'Izaberite opciju', 0);
		});

		this.element.addEventListener('mouseout', function (event) {
			var optionsButton = getOptionsTooltipButton(event, self.element);

			if (!optionsButton || isFromInsideElement(event, optionsButton)) {
				return;
			}

			hideElementTooltip();
		});

		this.element.addEventListener('focusin', function (event) {
			var optionsButton = getOptionsTooltipButton(event, self.element);

			if (!optionsButton) {
				return;
			}

			showElementTooltip(optionsButton, optionsButton.getAttribute('data-tooltip') || 'Izaberite opciju', 0);
		});

		this.element.addEventListener('focusout', function (event) {
			var optionsButton = getOptionsTooltipButton(event, self.element);

			if (!optionsButton || isFromInsideElement(event, optionsButton)) {
				return;
			}

			hideElementTooltip();
		});

		this.element.addEventListener('click', function (event) {
			var cartButton = event.target.closest('.veltom-catalog-card__cart-button--ajax');
			if (cartButton && self.element.contains(cartButton)) {
				event.preventDefault();
				self.addToCart(cartButton);
				return;
			}

			var optionsButton = event.target.closest('.veltom-catalog-card__cart-button--options');
			if (optionsButton && self.element.contains(optionsButton)) {
				event.preventDefault();
				showElementTooltip(optionsButton, optionsButton.getAttribute('data-tooltip') || 'Izaberite opciju', 1500);

				if (optionsButton.href) {
					if (optionsButton.target === '_blank') {
						window.open(optionsButton.href, '_blank', 'noopener');
					} else {
						window.location.href = optionsButton.href;
					}
				}

				return;
			}

			var categoryButton = event.target.closest('.veltom-catalog__category-button');
			if (categoryButton && self.element.contains(categoryButton)) {
				var category = parseInt(categoryButton.getAttribute('data-category') || '0', 10);
				var categoryUrl = categoryButton.getAttribute('data-category-url') || categoryButton.getAttribute('href') || '';

				if (!isPlainLeftClick(event)) {
					return;
				}

				// On product category archives, the "all categories" link should go back to the real shop archive.
				if (category === 0 && parseInt(self.settings.base_category_id || 0, 10) > 0 && categoryUrl) {
					return;
				}

				event.preventDefault();
				self.state.category = category;
				self.state.categoryUrl = categoryUrl;
				self.state.page = 1;
				self.pushNextHistoryState = true;
				self.updateActiveCategory(categoryButton);
				self.closeMobileFilters();
				self.fetch();
				return;
			}

			var paginationButton = event.target.closest('.veltom-catalog__pagination-button');
			if (paginationButton && self.element.contains(paginationButton)) {
				event.preventDefault();
				var page = parseInt(paginationButton.getAttribute('data-page') || '1', 10);
				if (!paginationButton.classList.contains('is-active') && page > 0) {
					self.state.page = page;
					self.fetch(true);
				}
			}
		});

		if (this.sortingSelect) {
			this.sortingSelect.addEventListener('change', function () {
				self.state.sorting = self.sortingSelect.value;
				self.state.page = 1;
				self.fetch();
			});
		}

		if (!this.restoreStateFromUrl()) {
			this.updateActiveCategory();
		}
	};


	Catalog.prototype.openMobileFilters = function () {
		this.element.classList.add('is-filter-open');

		if (this.filterToggle) {
			this.filterToggle.setAttribute('aria-expanded', 'true');
		}

		if (this.filterOverlay) {
			this.filterOverlay.setAttribute('aria-hidden', 'false');
		}

		document.documentElement.classList.add('veltom-catalog-filter-lock');
	};

	Catalog.prototype.closeMobileFilters = function () {
		this.element.classList.remove('is-filter-open');

		if (this.filterToggle) {
			this.filterToggle.setAttribute('aria-expanded', 'false');
		}

		if (this.filterOverlay) {
			this.filterOverlay.setAttribute('aria-hidden', 'true');
		}

		if (!document.querySelector('.veltom-catalog.is-filter-open')) {
			document.documentElement.classList.remove('veltom-catalog-filter-lock');
		}
	};

	Catalog.prototype.restoreStateFromUrl = function () {
		var params;
		var hasState;
		var category;
		var page;
		var search;
		var sorting;
		var defaultSorting;
		var changed = false;

		if (!supportsHistoryState()) {
			return false;
		}

		params = new URLSearchParams(window.location.search || '');
		hasState = params.has('vc_cat') || params.has('vc_page') || params.has('vc_search') || params.has('vc_sort');

		if (!hasState) {
			return false;
		}

		defaultSorting = this.settings.default_sorting || 'menu_order';
		category = params.has('vc_cat') ? parsePositiveInt(params.get('vc_cat'), 0) : parseInt(this.state.category || 0, 10);
		page = params.has('vc_page') ? parsePositiveInt(params.get('vc_page'), 1) : parseInt(this.state.page || 1, 10);
		search = params.has('vc_search') ? String(params.get('vc_search') || '').trim() : (this.state.search || '');
		sorting = params.has('vc_sort') ? String(params.get('vc_sort') || defaultSorting) : (this.state.sorting || defaultSorting);

		if (sorting !== 'menu_order' && sorting !== 'date_desc' && sorting !== 'title_asc' && sorting !== 'title_desc' && sorting !== 'price_asc' && sorting !== 'price_desc') {
			sorting = defaultSorting;
		}

		changed = category !== parseInt(this.state.category || 0, 10) || page !== parseInt(this.state.page || 1, 10) || search !== (this.state.search || '') || sorting !== (this.state.sorting || defaultSorting);

		this.state.category = category;
		this.state.page = page;
		this.state.search = search;
		this.state.sorting = sorting;
		this.state.categoryUrl = this.getCategoryUrl(category) || this.state.categoryUrl || window.location.href;

		if (this.searchInput) {
			this.searchInput.value = search;
		}

		if (this.sortingSelect) {
			this.sortingSelect.value = sorting;
		}

		this.updateActiveCategory();

		if (changed) {
			this.fetch(false, false);
		}

		return true;
	};

	Catalog.prototype.updateUrlState = function (pushState) {
		var url;
		var params;
		var defaultSorting;
		var category;
		var page;
		var search;
		var sorting;

		if (!supportsHistoryState()) {
			return;
		}

		url = new URL(this.state.categoryUrl || window.location.href, window.location.origin);
		params = url.searchParams;
		params.delete('vc_cat');
		defaultSorting = this.settings.default_sorting || 'menu_order';
		category = parseInt(this.state.category || 0, 10);
		page = parseInt(this.state.page || 1, 10);
		search = String(this.state.search || '').trim();
		sorting = this.state.sorting || defaultSorting;

		if (page > 1) {
			params.set('vc_page', String(page));
		} else {
			params.delete('vc_page');
		}

		if (search) {
			params.set('vc_search', search);
		} else {
			params.delete('vc_search');
		}

		if (sorting && sorting !== defaultSorting) {
			params.set('vc_sort', sorting);
		} else {
			params.delete('vc_sort');
		}

		var historyPayload = {
			veltomCatalog: true,
			id: this.element.id,
			catalogState: {
				category: category,
				page: page,
				search: search,
				sorting: sorting,
				categoryUrl: this.state.categoryUrl || url.toString()
			}
		};

		if (pushState) {
			window.history.pushState(historyPayload, document.title, url.toString());
		} else {
			window.history.replaceState(historyPayload, document.title, url.toString());
		}
	};

	Catalog.prototype.updateActiveCategory = function (activeButton) {
		var activeCategory = activeButton ? parseInt(activeButton.getAttribute('data-category') || '0', 10) : parseInt(this.state.category || 0, 10);
		var buttons = this.element.querySelectorAll('.veltom-catalog__category-button');

		buttons.forEach(function (button) {
			var buttonCategory = parseInt(button.getAttribute('data-category') || '0', 10);
			var isActive = buttonCategory === activeCategory;

			button.classList.toggle('is-active', isActive);
			button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
		});
	};

	Catalog.prototype.positionLoader = function () {
		var rect = this.element.getBoundingClientRect();
		var viewportHeight = window.innerHeight || document.documentElement.clientHeight || 0;
		var visibleTop;
		var visibleBottom;
		var visibleHeight;
		var loaderTop;

		if (!rect || !viewportHeight) {
			this.element.style.setProperty('--veltom-catalog-loader-top', '120px');
			return;
		}

		visibleTop = Math.max(0, -rect.top);
		visibleBottom = Math.min(rect.height, viewportHeight - rect.top);
		visibleHeight = Math.max(0, visibleBottom - visibleTop);

		if (visibleHeight > 0) {
			loaderTop = visibleTop + (visibleHeight / 2) - 34;
		} else {
			loaderTop = Math.min(Math.max(80, visibleTop + 80), Math.max(80, rect.height - 120));
		}

		loaderTop = Math.max(44, Math.min(loaderTop, Math.max(44, rect.height - 120)));
		this.element.style.setProperty('--veltom-catalog-loader-top', Math.round(loaderTop) + 'px');
	};

	Catalog.prototype.setLoading = function (isLoading) {
		if (isLoading) {
			this.positionLoader();
		}

		this.element.classList.toggle('is-loading', !!isLoading);
		this.element.setAttribute('aria-busy', isLoading ? 'true' : 'false');
	};

	Catalog.prototype.addToCart = function (button) {
		var config = getConfig();
		var productId = parseInt(button.getAttribute('data-product_id') || button.getAttribute('data-product-id') || '0', 10);
		var quantity = parseInt(button.getAttribute('data-quantity') || '1', 10);
		var addedText = normaliseTooltipMessage(button.getAttribute('data-added-text'), 'Dodato!');
		var defaultTooltip = button.getAttribute('data-default-tooltip') || button.getAttribute('data-tooltip') || 'Dodaj u korpu';

		if (!config.ajaxUrl || !productId || button.classList.contains('loading')) {
			return;
		}

		button.setAttribute('data-tooltip', defaultTooltip);
		button.classList.add('loading');
		button.setAttribute('aria-disabled', 'true');

		var formData = new FormData();
		formData.append('action', 'veltom_catalog_add_to_cart');
		formData.append('nonce', config.nonce || '');
		formData.append('product_id', String(productId));
		formData.append('quantity', String(quantity || 1));

		fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (json) {
				var data = json && json.data ? json.data : {};

				if (!json || !json.success) {
					if (data.open_product && data.product_url) {
						showElementTooltip(button, 'Izaberite opciju', 1500);
						window.open(data.product_url, '_blank', 'noopener');
						return;
					}
					throw new Error(data.message || (config.i18n && config.i18n.error ? config.i18n.error : 'Došlo je do greške. Pokušajte ponovo.'));
				}

				button.classList.remove('added');
				button.classList.add('is-added');
				button.setAttribute('aria-label', addedText);
				showElementTooltip(button, addedText, 1700);

				replaceFragments(data.fragments || {});

				if (window.jQuery) {
					window.jQuery(document.body).trigger('added_to_cart', [data.fragments || {}, data.cart_hash || '', window.jQuery(button)]);
				}
			})
			.catch(function (error) {
				showElementTooltip(button, error.message || (config.i18n && config.i18n.error ? config.i18n.error : 'Došlo je do greške. Pokušajte ponovo.'), 2200);
			})
			.finally(function () {
				button.classList.remove('loading');
				button.removeAttribute('aria-disabled');
			});
	};

	Catalog.prototype.fetch = function (scrollToCatalog, updateHistory) {
		var self = this;
		var config = getConfig();

		if (!config.ajaxUrl) {
			return;
		}

		if (updateHistory !== false) {
			this.updateUrlState(this.pushNextHistoryState);
			this.pushNextHistoryState = false;
		}

		var formData = new FormData();
		formData.append('action', 'veltom_catalog_filter');
		formData.append('nonce', config.nonce || '');
		formData.append('settings', JSON.stringify(this.settings || {}));
		formData.append('page', String(this.state.page || 1));
		formData.append('category', String(this.state.category || 0));
		formData.append('search', this.state.search || '');
		formData.append('sorting', this.state.sorting || 'menu_order');

		this.setLoading(true);

		fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (json) {
				if (!json || !json.success || !json.data) {
					throw new Error(config.i18n && config.i18n.error ? config.i18n.error : 'AJAX error');
				}

				if (self.productsTarget) {
					self.productsTarget.innerHTML = json.data.products_html || '';
				}

				if (self.resultCountTarget) {
					self.resultCountTarget.innerHTML = json.data.result_count_html || '';
				}

				if (self.paginationTarget) {
					self.paginationTarget.innerHTML = json.data.pagination_html || '';
				}

				if (self.archiveDescriptionTarget) {
					self.archiveDescriptionTarget.innerHTML = json.data.archive_description_html || '';
					self.archiveDescriptionTarget.style.display = json.data.archive_description_html ? '' : 'none';
				}

				if (self.externalDescriptionTarget) {
					self.externalDescriptionTarget.innerHTML = json.data.archive_description_html || '';
					self.externalDescriptionTarget.style.display = json.data.archive_description_html ? '' : 'none';
				}

				self.element.setAttribute('data-page', String(json.data.current_page || self.state.page));
				self.element.setAttribute('data-category', String(self.state.category || 0));
				self.element.setAttribute('data-sorting', self.state.sorting || 'menu_order');

				if (scrollToCatalog) {
					self.element.scrollIntoView({ behavior: 'smooth', block: 'start' });
				}
			})
			.catch(function () {
				if (self.productsTarget) {
					self.productsTarget.innerHTML = '<div class="veltom-catalog__empty">' + (config.i18n && config.i18n.error ? config.i18n.error : 'Došlo je do greške. Pokušajte ponovo.') + '</div>';
				}
			})
			.finally(function () {
				self.setLoading(false);
			});
	};

	function bindWooCommerceAddToCartLabels() {
		if (!window.jQuery || document.body.dataset.veltomCatalogCartLabelsReady) {
			return;
		}

		document.body.dataset.veltomCatalogCartLabelsReady = '1';

		window.jQuery(document.body).on('added_to_cart', function (event, fragments, cartHash, button) {
			var $button = button && button.jquery ? button : window.jQuery(button);

			if (!$button || !$button.length || !$button.hasClass('veltom-catalog-card__cart-button')) {
				return;
			}

			var el = $button.get(0);
			var addedText = normaliseTooltipMessage($button.attr('data-added-text'), 'Dodato!');
			$button.removeClass('added');
			$button.addClass('is-added');
			$button.attr('aria-label', addedText);
			showElementTooltip(el, addedText, 1700);
		});
	}

	ready(function () {
		bindWooCommerceAddToCartLabels();

		var catalogs = document.querySelectorAll('.veltom-catalog');
		catalogs.forEach(function (element) {
			if (!element.dataset.veltomCatalogReady) {
				element.dataset.veltomCatalogReady = '1';
				new Catalog(element);
			}
		});
	});
})();
