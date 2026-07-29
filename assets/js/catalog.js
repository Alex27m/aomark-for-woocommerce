(function () {
	'use strict';

	var config = window.AomarkWooConfig || {};
	var instances = new WeakMap();
	var historyOwner = null;
	var historyKey = 'aomarkWooCatalog';
	var instanceRegistry = new Map();
	var lifecycleObserver = null;
	var elementorHookRegistered = false;

	function parseJson(value, fallback) {
		try {
			var parsed = JSON.parse(value);
			return parsed && typeof parsed === 'object' ? parsed : fallback;
		} catch (error) {
			return fallback;
		}
	}

	function cloneState(state) {
		return {
			page: Math.max(1, parseInt(state.page, 10) || 1),
			term_id: Math.max(0, parseInt(state.term_id, 10) || 0),
			search: typeof state.search === 'string' ? state.search : '',
			orderby: typeof state.orderby === 'string' && state.orderby ? state.orderby : 'menu_order',
		};
	}

	function statesEqual(left, right) {
		if (!left || typeof left !== 'object' || !right || typeof right !== 'object') {
			return false;
		}
		var a = cloneState(left || {});
		var b = cloneState(right || {});
		return (
			a.page === b.page &&
			a.term_id === b.term_id &&
			a.search === b.search &&
			a.orderby === b.orderby
		);
	}

	function absoluteUrl(value) {
		try {
			return new URL(value, window.location.href).href;
		} catch (error) {
			return '';
		}
	}

	function preserveScopedCatalogParams(value) {
		try {
			var target = new URL(value, window.location.href);
			var current = new URL(window.location.href);
			var scopedPattern = /^aomark_(?:term|page|search|orderby)_[a-z0-9_-]{1,24}$/;
			var targetScopedNames = [];
			target.searchParams.forEach(function (parameterValue, parameterName) {
				if (scopedPattern.test(parameterName)) {
					targetScopedNames.push(parameterName);
				}
			});
			targetScopedNames.forEach(function (parameterName) {
				target.searchParams.delete(parameterName);
			});
			current.searchParams.forEach(function (parameterValue, parameterName) {
				if (scopedPattern.test(parameterName)) {
					target.searchParams.set(parameterName, parameterValue);
				}
			});
			return target.href;
		} catch (error) {
			return value;
		}
	}

	function mergeCatalogStateUrl(instance, value) {
		if (instance.historyEnabled) {
			return preserveScopedCatalogParams(value);
		}

		try {
			var target = new URL(value, window.location.href);
			var current = new URL(window.location.href);
			var suffix = instance.urlScope ? '_' + instance.urlScope : '';
			var ownKeys = [
				'aomark_term' + suffix,
				'aomark_page' + suffix,
				'aomark_search' + suffix,
				(instance.urlScope ? 'aomark_orderby' + suffix : 'orderby'),
			];

			ownKeys.forEach(function (parameterName) {
				current.searchParams.delete(parameterName);
				if (target.searchParams.has(parameterName)) {
					current.searchParams.set(parameterName, target.searchParams.get(parameterName));
				}
			});
			return current.href;
		} catch (error) {
			return value;
		}
	}

	function debounce(callback, delay, signal) {
		var timeout = 0;
		if (signal) {
			signal.addEventListener(
				'abort',
				function () {
					window.clearTimeout(timeout);
					timeout = 0;
				},
				{ once: true },
			);
		}
		return function () {
			if (signal && signal.aborted) {
				return;
			}
			var context = this;
			var args = arguments;
			window.clearTimeout(timeout);
			timeout = window.setTimeout(function () {
				timeout = 0;
				if (signal && signal.aborted) {
					return;
				}
				callback.apply(context, args);
			}, delay);
		};
	}

	function isPlainPrimaryClick(event) {
		return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
	}

	function getFocusable(container) {
		if (!container) {
			return [];
		}

		return Array.prototype.slice
			.call(
				container.querySelectorAll(
					'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
				),
			)
			.filter(function (element) {
				return !element.hidden && element.getAttribute('aria-hidden') !== 'true' && element.offsetParent !== null;
			});
	}

	function historyPayload(instance, state) {
		var current = window.history.state && typeof window.history.state === 'object'
			? Object.assign({}, window.history.state)
			: {};
		var catalogs = current[historyKey] && typeof current[historyKey] === 'object'
			? Object.assign({}, current[historyKey])
			: {};
		catalogs[instance.id] = cloneState(state);
		current[historyKey] = catalogs;
		return current;
	}

	function assignHistoryOwner(instance) {
		if (!instance.historyEnabled) {
			return;
		}

		if (!historyOwner || !historyOwner.root.isConnected) {
			historyOwner = instance;
			instance.root.setAttribute('data-history-owner', 'true');
			instance.seedHistory();
			if (instance.initialDocumentTitle) {
				document.title = instance.initialDocumentTitle;
			}
		}
	}

	function releaseHistoryOwner(instance) {
		if (historyOwner !== instance) {
			return;
		}

		historyOwner = null;
		window.setTimeout(function () {
			instanceRegistry.forEach(function (candidate) {
				if (!historyOwner && candidate.historyEnabled && candidate.root.isConnected) {
					assignHistoryOwner(candidate);
				}
			});
		}, 0);
	}

	function syncAllStateLinks() {
		instanceRegistry.forEach(function (catalog) {
			if (catalog.root.isConnected) {
				catalog.syncStateLinks();
			}
		});
	}

	function cleanupDisconnectedInstances() {
		instanceRegistry.forEach(function (catalog) {
			if (!catalog.root.isConnected) {
				catalog.destroy();
			}
		});
	}

	function observeCatalogLifecycle() {
		if (lifecycleObserver || typeof window.MutationObserver !== 'function' || !document.documentElement) {
			return;
		}

		lifecycleObserver = new window.MutationObserver(cleanupDisconnectedInstances);
		lifecycleObserver.observe(document.documentElement, { childList: true, subtree: true });
	}

	function Catalog(root) {
		this.root = root;
		this.id = root.getAttribute('data-instance-id') || 'catalog';
		this.descriptor = root.getAttribute('data-descriptor') || '';
		this.signature = root.getAttribute('data-signature') || '';
		this.state = cloneState(parseJson(root.getAttribute('data-state') || '{}', {}));
		this.initialDocumentTitle = root.getAttribute('data-document-title') || '';
		this.historyEnabled = root.getAttribute('data-history-enabled') !== 'false';
		this.urlStateEnabled = root.getAttribute('data-url-state-enabled') !== 'false';
		this.urlScope = (root.getAttribute('data-url-scope') || '').toLowerCase().replace(/[^a-z0-9_-]/g, '').slice(0, 24);
		this.requestController = null;
		this.lifecycleController = new AbortController();
		this.requestSequence = 0;
		this.searchSessionCommitted = false;
		this.drawerOpen = false;
		this.lastFocusedElement = null;
		this.inertedBackground = [];
		this.mobileBreakpoint = Math.max(320, parseInt(root.getAttribute('data-mobile-breakpoint'), 10) || 767);
		this.mobileMedia = window.matchMedia('(max-width: ' + this.mobileBreakpoint + 'px)');
		this.results = root.querySelector('.aomark-wc-catalog__results');
		this.resultsHeading = root.querySelector('.aomark-wc-catalog__results-heading');
		this.status = root.querySelector('.aomark-wc-catalog__status');
		this.notice = root.querySelector('.aomark-wc-catalog__notice');
		this.filters = root.querySelector('.aomark-wc-catalog__filters');
		this.overlay = root.querySelector('.aomark-wc-catalog__overlay');
		this.filterToggle = root.querySelector('.aomark-wc-catalog__filters-toggle');
		this.filterClose = root.querySelector('.aomark-wc-catalog__filters-close');
		this.root.classList.add('aomark-wc-has-js');
		this.bind();
		this.syncResponsiveMode();
		var registeredCatalog = instanceRegistry.get(this.id);
		if (registeredCatalog && registeredCatalog !== this) {
			registeredCatalog.destroy();
		}
		instanceRegistry.set(this.id, this);
		assignHistoryOwner(this);
		if (historyOwner !== this && this.urlStateEnabled) {
			this.seedHistory();
		}
		this.syncStateLinks();
	}

	Catalog.prototype.bind = function () {
		var self = this;
		var signal = this.lifecycleController.signal;

		this.root.addEventListener(
			'click',
			function (event) {
				var category = event.target.closest('.aomark-wc-catalog__category-link');
				if (category && self.root.contains(category) && isPlainPrimaryClick(event)) {
					event.preventDefault();
					var termId = Math.max(0, parseInt(category.getAttribute('data-term-id'), 10) || 0);
					self.searchSessionCommitted = false;
					self.closeDrawer(true);
					self.query(
						Object.assign({}, self.state, { term_id: termId, page: 1 }),
						{ history: 'push', focusResults: true },
					);
					return;
				}

				var pageLink = event.target.closest('.aomark-wc-catalog__page[data-page]');
				if (pageLink && self.root.contains(pageLink) && isPlainPrimaryClick(event)) {
					event.preventDefault();
					var page = Math.max(1, parseInt(pageLink.getAttribute('data-page'), 10) || 1);
					self.searchSessionCommitted = false;
					self.query(Object.assign({}, self.state, { page: page }), {
						history: 'push',
						focusResults: true,
					});
				}
			},
			{ signal: signal },
		);

		this.root.addEventListener(
			'submit',
			function (event) {
				if (event.target.matches('.aomark-wc-catalog__search')) {
					event.preventDefault();
					var input = event.target.querySelector('.aomark-wc-catalog__search-input');
					self.searchSessionCommitted = false;
					self.query(
						Object.assign({}, self.state, { search: input ? input.value.trim() : '', page: 1 }),
						{ history: 'push', focusResults: true },
					);
					return;
				}

				if (event.target.matches('.aomark-wc-catalog__sorting')) {
					event.preventDefault();
					var select = event.target.querySelector('.aomark-wc-catalog__sorting-select');
					self.searchSessionCommitted = false;
					self.query(
						Object.assign({}, self.state, { orderby: select ? select.value : 'menu_order', page: 1 }),
						{ history: 'push', focusResults: true },
					);
				}
			},
			{ signal: signal },
		);

		this.root.addEventListener(
			'change',
			function (event) {
				if (!event.target.matches('.aomark-wc-catalog__sorting-select')) {
					return;
				}
				self.searchSessionCommitted = false;
				self.query(
					Object.assign({}, self.state, { orderby: event.target.value, page: 1 }),
					{ history: 'push', focusResults: true },
				);
			},
			{ signal: signal },
		);

		var searchInput = this.root.querySelector('.aomark-wc-catalog__search-input');
		if (searchInput) {
			searchInput.addEventListener(
				'input',
				debounce(function () {
					var commit = self.searchSessionCommitted ? 'replace' : 'push';
					self.query(
						Object.assign({}, self.state, { search: searchInput.value.trim(), page: 1 }),
						{ history: commit, focusResults: false, searchSession: true },
					);
				}, 350, signal),
				{ signal: signal },
			);
			searchInput.addEventListener(
				'blur',
				function () {
					self.searchSessionCommitted = false;
				},
				{ signal: signal },
			);
		}

		if (this.filterToggle) {
			this.filterToggle.addEventListener('click', function () { self.openDrawer(); }, { signal: signal });
		}
		if (this.filterClose) {
			this.filterClose.addEventListener('click', function () { self.closeDrawer(true); }, { signal: signal });
		}
		if (this.overlay) {
			this.overlay.addEventListener('click', function () { self.closeDrawer(true); }, { signal: signal });
		}
		if (this.filters) {
			this.filters.addEventListener('keydown', function (event) { self.handleDrawerKeydown(event); }, { signal: signal });
		}

		var mediaListener = function () { self.syncResponsiveMode(); };
		if (typeof this.mobileMedia.addEventListener === 'function') {
			this.mobileMedia.addEventListener('change', mediaListener, { signal: signal });
		} else if (typeof this.mobileMedia.addListener === 'function') {
			this.mobileMedia.addListener(mediaListener);
			signal.addEventListener('abort', function () { self.mobileMedia.removeListener(mediaListener); });
		}
	};

	Catalog.prototype.seedHistory = function () {
		if (!this.urlStateEnabled) {
			return;
		}
		var initialUrl = historyOwner === this
			? mergeCatalogStateUrl(this, this.root.getAttribute('data-state-url') || window.location.href)
			: window.location.href;
		window.history.replaceState(historyPayload(this, this.state), document.title, initialUrl);
	};

	Catalog.prototype.commitHistory = function (mode, url) {
		if (!this.urlStateEnabled || mode === 'none' || !url) {
			return;
		}

		url = mergeCatalogStateUrl(this, url);
		var current = window.history.state && window.history.state[historyKey];
		var currentState = current && current[this.id] ? current[this.id] : null;
		if (statesEqual(currentState, this.state) && absoluteUrl(url) === absoluteUrl(window.location.href)) {
			return;
		}

		var payload = historyPayload(this, this.state);
		if (mode === 'push') {
			window.history.pushState(payload, document.title, url);
		} else {
			window.history.replaceState(payload, document.title, url);
		}
	};

	Catalog.prototype.restoreHistory = function (state, focusResults) {
		this.searchSessionCommitted = false;
		this.query(cloneState(state), { history: 'none', focusResults: focusResults === true });
	};

	Catalog.prototype.syncStateLinks = function () {
		var self = this;
		var links = this.root.querySelectorAll(
			'.aomark-wc-catalog__category-link[href], .aomark-wc-catalog__page[href], .aomark-wc-product-card__taxonomy a[href]',
		);
		Array.prototype.forEach.call(links, function (link) {
			link.href = mergeCatalogStateUrl(self, link.href);
		});
	};

	Catalog.prototype.query = function (nextState, options) {
		var self = this;
		var settings = options || {};
		nextState = cloneState(nextState);

		if (this.lifecycleController.signal.aborted || !this.root.isConnected) {
			return;
		}
		if (this.requestController) {
			this.requestController.abort();
			this.requestController = null;
		}
		if (statesEqual(nextState, this.state)) {
			return;
		}
		var sequence = ++this.requestSequence;
		this.requestController = new AbortController();
		var requestController = this.requestController;
		var requestTimedOut = false;
		var requestTimeout = window.setTimeout(function () {
			requestTimedOut = true;
			requestController.abort();
		}, 15000);
		this.setBusy(true);
		this.showNotice('');

		var body = new URLSearchParams();
		body.set('action', config.action || 'aomark_wc_catalog_query');
		body.set('descriptor', this.descriptor);
		body.set('signature', this.signature);
		body.set('page', String(nextState.page || 1));
		body.set('term_id', String(nextState.term_id || 0));
		body.set('search', typeof nextState.search === 'string' ? nextState.search : '');
		body.set('orderby', typeof nextState.orderby === 'string' ? nextState.orderby : 'menu_order');

		window
			.fetch(config.ajaxUrl || '/wp-admin/admin-ajax.php', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
				signal: requestController.signal,
			})
			.then(function (response) {
				return response.json().then(function (json) {
					if (!response.ok || !json || json.success !== true || !json.data) {
						var message = json && json.data && json.data.message ? json.data.message : '';
						throw new Error(message || 'catalog_request_failed');
					}
					return json.data;
				});
			})
			.then(function (data) {
				if (sequence !== self.requestSequence) {
					return;
				}

				self.applyResponse(data);
				self.showNotice('');
				self.commitHistory(settings.history || 'none', data.stateUrl || '');
				syncAllStateLinks();
				if (settings.searchSession && settings.history === 'push') {
					self.searchSessionCommitted = true;
				}
				self.announce(
					(config.i18n && config.i18n.resultsLoaded ? config.i18n.resultsLoaded : 'Products updated.') +
						' ' +
						String(parseInt(data.foundPosts, 10) || 0),
				);

				if (settings.focusResults && self.resultsHeading) {
					self.resultsHeading.focus({ preventScroll: true });
					var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
					self.resultsHeading.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
				}
			})
			.catch(function (error) {
				if (error && error.name === 'AbortError' && !requestTimedOut) {
					return;
				}
				if (sequence === self.requestSequence) {
					var errorMessage = config.i18n && config.i18n.error ? config.i18n.error : 'Products could not be loaded.';
					if (self.notice) {
						self.showNotice(errorMessage);
					} else {
						self.announce(errorMessage);
					}
				}
			})
			.finally(function () {
				window.clearTimeout(requestTimeout);
				if (sequence === self.requestSequence) {
					self.setBusy(false);
					self.requestController = null;
				}
			});
	};

	Catalog.prototype.applyResponse = function (data) {
		this.state = cloneState(data.state || this.state);

		if (this.results && typeof data.productsHtml === 'string') {
			this.results.innerHTML = data.productsHtml;
		}

		var resultCount = this.root.querySelector('.aomark-wc-catalog__result-count');
		if (resultCount && typeof data.resultCountHtml === 'string') {
			resultCount.innerHTML = data.resultCountHtml;
		}

		var pagination = this.root.querySelector('.aomark-wc-catalog__pagination-slot');
		if (pagination && typeof data.paginationHtml === 'string') {
			pagination.innerHTML = data.paginationHtml;
		}

		var categories = this.root.querySelector('.aomark-wc-catalog__categories-slot');
		if (categories && typeof data.categoriesHtml === 'string') {
			categories.innerHTML = data.categoriesHtml;
		}

		var description = this.root.querySelector('.aomark-wc-catalog__description');
		if (description && typeof data.descriptionHtml === 'string') {
			description.innerHTML = data.descriptionHtml;
			description.hidden = data.descriptionHtml === '';
		}

		var title = this.root.querySelector('.aomark-wc-catalog__archive-title');
		if (title && typeof data.archiveTitle === 'string') {
			title.textContent = data.archiveTitle;
		}

		var searchInput = this.root.querySelector('.aomark-wc-catalog__search-input');
		if (searchInput && searchInput !== document.activeElement) {
			searchInput.value = this.state.search;
		}

		var sorting = this.root.querySelector('.aomark-wc-catalog__sorting-select');
		if (sorting) {
			sorting.value = this.state.orderby;
		}

		if (typeof data.baseUrl === 'string' && data.baseUrl) {
			var forms = this.root.querySelectorAll('.aomark-wc-catalog__search, .aomark-wc-catalog__sorting');
			Array.prototype.forEach.call(forms, function (form) {
				form.action = data.baseUrl;
			});
		}

		if (historyOwner === this && typeof data.documentTitle === 'string' && data.documentTitle) {
			document.title = data.documentTitle;
		}
	};

	Catalog.prototype.setBusy = function (busy) {
		if (this.results) {
			this.results.setAttribute('aria-busy', busy ? 'true' : 'false');
		}
		this.root.classList.toggle('is-loading', busy);
		if (busy) {
			this.announce(config.i18n && config.i18n.loading ? config.i18n.loading : 'Loading products…');
		}
	};

	Catalog.prototype.announce = function (message) {
		if (this.status) {
			this.status.textContent = message || '';
		}
	};

	Catalog.prototype.showNotice = function (message) {
		if (!this.notice) {
			return;
		}
		this.notice.textContent = message || '';
		this.notice.hidden = !message;
	};

	Catalog.prototype.syncResponsiveMode = function () {
		var mobile = this.mobileMedia.matches;
		this.root.classList.toggle('is-mobile', mobile);

		if (!this.filters) {
			return;
		}

		if (!mobile) {
			this.restoreBackground();
			this.drawerOpen = false;
			this.root.classList.remove('is-drawer-open');
			this.filters.hidden = false;
			this.filters.removeAttribute('inert');
			this.filters.removeAttribute('aria-hidden');
			this.filters.removeAttribute('role');
			this.filters.removeAttribute('aria-modal');
			this.filters.removeAttribute('aria-label');
			if (this.overlay) {
				this.overlay.hidden = true;
			}
			if (this.filterToggle) {
				this.filterToggle.setAttribute('aria-expanded', 'false');
			}
			return;
		}

		if (!this.drawerOpen) {
			this.root.classList.remove('is-drawer-open');
			this.filters.hidden = true;
			this.filters.setAttribute('inert', '');
			this.filters.setAttribute('aria-hidden', 'true');
			this.filters.removeAttribute('role');
			this.filters.removeAttribute('aria-modal');
			this.filters.removeAttribute('aria-label');
			if (this.overlay) {
				this.overlay.hidden = true;
			}
			if (this.filterToggle) {
				this.filterToggle.setAttribute('aria-expanded', 'false');
			}
		}
	};

	Catalog.prototype.openDrawer = function () {
		if (!this.filters || !this.mobileMedia.matches) {
			return;
		}

		this.drawerOpen = true;
		this.lastFocusedElement = document.activeElement;
		this.root.classList.add('is-drawer-open');
		this.filters.hidden = false;
		this.filters.removeAttribute('inert');
		this.filters.setAttribute('aria-hidden', 'false');
		this.filters.setAttribute('role', 'dialog');
		this.filters.setAttribute('aria-modal', 'true');
		this.filters.setAttribute('aria-label', config.i18n && config.i18n.filtersDialog ? config.i18n.filtersDialog : 'Product filters');
		this.inertBackground();
		if (this.overlay) {
			this.overlay.hidden = false;
		}
		if (this.filterToggle) {
			this.filterToggle.setAttribute('aria-expanded', 'true');
		}

		var focusable = getFocusable(this.filters);
		if (focusable.length) {
			focusable[0].focus();
		}
	};

	Catalog.prototype.closeDrawer = function (returnFocus) {
		if (!this.filters || !this.mobileMedia.matches) {
			return;
		}

		this.drawerOpen = false;
		this.root.classList.remove('is-drawer-open');
		this.filters.hidden = true;
		this.filters.setAttribute('inert', '');
		this.filters.setAttribute('aria-hidden', 'true');
		this.filters.removeAttribute('role');
		this.filters.removeAttribute('aria-modal');
		this.filters.removeAttribute('aria-label');
		this.restoreBackground();
		if (this.overlay) {
			this.overlay.hidden = true;
		}
		if (this.filterToggle) {
			this.filterToggle.setAttribute('aria-expanded', 'false');
		}
		if (returnFocus && this.lastFocusedElement && this.lastFocusedElement.isConnected) {
			this.lastFocusedElement.focus();
		}
	};

	Catalog.prototype.inertBackground = function () {
		this.restoreBackground();
		var current = this.filters;

		while (current && current.parentElement) {
			var parent = current.parentElement;
			var self = this;
			Array.prototype.forEach.call(parent.children, function (sibling) {
				if (sibling === current || sibling === self.overlay || sibling.hasAttribute('inert')) {
					return;
				}
				sibling.setAttribute('inert', '');
				self.inertedBackground.push(sibling);
			});
			if (parent === document.body) {
				break;
			}
			current = parent;
		}
	};

	Catalog.prototype.restoreBackground = function () {
		this.inertedBackground.forEach(function (element) {
			if (element) {
				element.removeAttribute('inert');
			}
		});
		this.inertedBackground = [];
	};

	Catalog.prototype.handleDrawerKeydown = function (event) {
		if (!this.drawerOpen) {
			return;
		}
		if (event.key === 'Escape') {
			event.preventDefault();
			this.closeDrawer(true);
			return;
		}
		if (event.key !== 'Tab') {
			return;
		}

		var focusable = getFocusable(this.filters);
		if (!focusable.length) {
			event.preventDefault();
			return;
		}

		var first = focusable[0];
		var last = focusable[focusable.length - 1];
		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	};

	Catalog.prototype.destroy = function () {
		this.requestSequence++;
		if (this.requestController) {
			this.requestController.abort();
		}
		this.lifecycleController.abort();
		this.restoreBackground();
		if (instanceRegistry.get(this.id) === this) {
			instanceRegistry.delete(this.id);
		}
		releaseHistoryOwner(this);
		instances.delete(this.root);
	};

	function initializeCatalog(root) {
		if (!root || !root.matches('.aomark-wc-catalog')) {
			return;
		}

		var existing = instances.get(root);
		if (existing) {
			existing.destroy();
		}

		var catalog = new Catalog(root);
		instances.set(root, catalog);
	}

	function initializeScope(scope) {
		if (!scope) {
			return;
		}
		if (scope.matches && scope.matches('.aomark-wc-catalog')) {
			initializeCatalog(scope);
		}
		var catalogs = scope.querySelectorAll ? scope.querySelectorAll('.aomark-wc-catalog') : [];
		Array.prototype.forEach.call(catalogs, initializeCatalog);
	}

	window.addEventListener('popstate', function (event) {
		var catalogs = event.state && event.state[historyKey];
		var mustReload = !catalogs;

		if (!mustReload) {
			instanceRegistry.forEach(function (catalog) {
				if (!catalog.urlStateEnabled || !catalog.root.isConnected) {
					return;
				}
				if (!catalogs[catalog.id]) {
					mustReload = true;
					return;
				}
				if (!statesEqual(catalog.state, catalogs[catalog.id])) {
					catalog.restoreHistory(catalogs[catalog.id], catalog === historyOwner);
				}
			});
			syncAllStateLinks();
		}

		if (mustReload) {
			window.location.reload();
		}
	});

	function initializeDocument() {
		initializeScope(document);
		observeCatalogLifecycle();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initializeDocument, { once: true });
	} else {
		initializeDocument();
	}

	if (window.jQuery) {
		var pendingCartButtons = new WeakMap();
		var rejectedDuplicateButtons = new WeakSet();
		var clearPendingCartButton = function ($button) {
			var button = $button && $button[0] ? $button[0] : null;
			if (!button) {
				return;
			}
			var timeout = pendingCartButtons.get(button);
			if (timeout) {
				window.clearTimeout(timeout);
			}
			pendingCartButtons.delete(button);
			rejectedDuplicateButtons.delete(button);
			$button.removeClass('is-adding').removeAttr('aria-disabled');
		};

		var registerElementorCatalogHook = function () {
			if (
				elementorHookRegistered
				|| !window.elementorFrontend
				|| !window.elementorFrontend.hooks
			) {
				return;
			}
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/aomark_wc_product_catalog.default',
				function ($scope) {
					initializeScope($scope && $scope[0] ? $scope[0] : document);
				},
			);
			elementorHookRegistered = true;
		};
		window.jQuery(window).on('elementor/frontend/init', registerElementorCatalogHook);
		registerElementorCatalogHook();

		window.jQuery(document.body).on(
			'should_send_ajax_request.adding_to_cart.aomarkWoo',
			function (event, $button) {
				var button = $button && $button[0] ? $button[0] : null;
				var root = button ? button.closest('.aomark-wc-catalog') : null;
				if (!root) {
					return undefined;
				}
				if (pendingCartButtons.has(button)) {
					rejectedDuplicateButtons.add(button);
					event.stopImmediatePropagation();
					return false;
				}

				var timeout = window.setTimeout(function () {
					clearPendingCartButton($button);
				}, 60000);
				pendingCartButtons.set(button, timeout);
				$button.addClass('is-adding').attr('aria-disabled', 'true');
				return undefined;
			},
		);
		window.jQuery(document.body).on(
			'ajax_request_not_sent.adding_to_cart.aomarkWoo',
			function (event, fragments, cartHash, $button) {
				var button = $button && $button[0] ? $button[0] : null;
				if (button && rejectedDuplicateButtons.has(button)) {
					rejectedDuplicateButtons.delete(button);
					return;
				}
				clearPendingCartButton($button);
			},
		);
		window.jQuery(document.body).on('adding_to_cart.aomarkWoo', function (event, $button) {
			var root = $button && $button[0] ? $button[0].closest('.aomark-wc-catalog') : null;
			if (root && $button.addClass) {
				$button.addClass('is-adding');
			}
		});
		window.jQuery(document.body).on('added_to_cart.aomarkWoo', function (event, fragments, cartHash, $button) {
			var root = $button && $button[0] ? $button[0].closest('.aomark-wc-catalog') : null;
			if (!root || !$button.removeClass) {
				return;
			}
			clearPendingCartButton($button);
			$button.addClass('is-added');
			var catalog = instances.get(root);
			if (catalog) {
				catalog.announce(config.i18n && config.i18n.added ? config.i18n.added : 'Added to cart');
			}
			window.setTimeout(function () {
				$button.removeClass('is-added');
			}, 1800);
		});
	}
})();
