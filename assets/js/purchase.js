(function (window, document, $) {
	'use strict';

	if (!$) {
		return;
	}

	var elementorHookRegistered = false;
	var maxPluginAttempts = 20;

	function initializeForm(form) {
		if (
			!form ||
			!form.isConnected ||
			form.getAttribute('data-aomark-variation-ready') === 'true' ||
			form.getAttribute('data-aomark-variation-pending') === 'true'
		) {
			return;
		}

		form.setAttribute('data-aomark-variation-pending', 'true');
		window.setTimeout(function () {
			form.removeAttribute('data-aomark-variation-pending');
			if (
				!form.isConnected ||
				form.getAttribute('data-aomark-variation-ready') === 'true' ||
				typeof $.fn.wc_variation_form !== 'function'
			) {
				return;
			}

			$(form).wc_variation_form();
		}, 180);
	}

	function initializeScope(scope, attempt) {
		if (!scope) {
			return;
		}

		var forms = scope.querySelectorAll
			? scope.querySelectorAll('.aomark-wc-purchase form.variations_form')
			: [];
		var scopeIsForm = scope.matches && scope.matches('.aomark-wc-purchase form.variations_form');
		if (!scopeIsForm && !forms.length) {
			return;
		}

		if (typeof $.fn.wc_variation_form !== 'function') {
			if (attempt < maxPluginAttempts) {
				window.setTimeout(function () {
					initializeScope(scope, attempt + 1);
				}, 100);
			}
			return;
		}

		if (scopeIsForm) {
			initializeForm(scope);
		}

		Array.prototype.forEach.call(forms, initializeForm);
	}

	function registerElementorHook() {
		if (
			elementorHookRegistered ||
			!window.elementorFrontend ||
			!window.elementorFrontend.hooks
		) {
			return;
		}

		window.elementorFrontend.hooks.addAction(
			'frontend/element_ready/aomark_wc_product_purchase.default',
			function ($scope) {
				initializeScope($scope && $scope[0] ? $scope[0] : document, 0);
			},
		);
		elementorHookRegistered = true;
	}

	$(document.body).on(
		'wc_variation_form.aomarkWooPurchase',
		'.aomark-wc-purchase form.variations_form',
		function () {
			this.setAttribute('data-aomark-variation-ready', 'true');
			this.removeAttribute('data-aomark-variation-pending');
		},
	);

	$(window).on('elementor/frontend/init.aomarkWooPurchase', registerElementorHook);
	registerElementorHook();

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', function () {
			initializeScope(document, 0);
		});
	} else {
		initializeScope(document, 0);
	}
})(window, document, window.jQuery);
