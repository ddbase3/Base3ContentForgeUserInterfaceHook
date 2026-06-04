(function() {
	'use strict';

	function ready(callback) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', callback);
			return;
		}

		callback();
	}

	function getConfig() {
		return document.getElementById('base3-contentforge-file-hook-config');
	}


	function patchContentForgeFetchRedirect(config) {
		if (window.__base3ContentForgeFetchRedirectPatched) return;
		if (!window.fetch) return;

		const originalFetch = window.fetch.bind(window);
		window.__base3ContentForgeFetchRedirectPatched = true;

		window.fetch = function() {
			return originalFetch.apply(window, arguments).then(function(response) {
				try {
					response.clone().json().then(function(payload) {
						const redirectUrl = findContentForgeRedirectUrl(payload);

						if (redirectUrl) {
							redirectToIliasPage(config, redirectUrl);
						}
					}).catch(function() {});
				} catch (error) {
					// The original response must never be affected by redirect detection.
				}

				return response;
			});
		};
	}

	function findContentForgeRedirectUrl(value) {
		if (!value || typeof value !== 'object') return '';

		if (hasContentForgeRedirectFlag(value)) {
			return getRedirectCandidate(value);
		}

		if (value.meta && typeof value.meta === 'object' && hasContentForgeRedirectFlag(value.meta)) {
			return getRedirectCandidate(value.meta);
		}

		for (const key in value) {
			if (!Object.prototype.hasOwnProperty.call(value, key)) continue;

			const nested = value[key];
			if (nested && typeof nested === 'object') {
				const redirectUrl = findContentForgeRedirectUrl(nested);
				if (redirectUrl) return redirectUrl;
			}
		}

		return '';
	}

	function hasContentForgeRedirectFlag(value) {
		return value.contentForgeAutoRedirect === true
			|| value.autoRedirect === true
			|| value.auto_redirect === true;
	}

	function getRedirectCandidate(value) {
		return String(value.redirectUrl || value.redirect_url || value.returnUrl || value.return_url || value.url || '').trim();
	}

	function redirectToIliasPage(config, url) {
		if (!url || window.__base3ContentForgeRedirecting) return;

		window.__base3ContentForgeRedirecting = true;
		showRedirectNotice(config);

		window.setTimeout(function() {
			window.location.href = url;
		}, 450);
	}

	function showRedirectNotice(config) {
		const panel = document.querySelector('[data-base3-contentforge-uihook-panel]');
		if (!panel) return;

		let notice = panel.querySelector('[data-base3-contentforge-redirect-notice]');
		if (!notice) {
			notice = document.createElement('div');
			notice.className = 'alert alert-success base3-contentforge-uihook-redirect-notice';
			notice.setAttribute('role', 'status');
			notice.setAttribute('data-base3-contentforge-redirect-notice', '1');
			panel.insertAdjacentElement('afterbegin', notice);
		}

		notice.textContent = config.dataset.redirectLabel || 'The file was created. Returning to the page view ...';
	}

	function findFileUploadPanel() {
		const fileInput = document.querySelector('[data-il-ui-component="file-field-input"]');
		if (!fileInput) return null;

		const form = fileInput.closest('form');
		if (!form) return null;

		const action = form.getAttribute('action') || '';
		if (action.indexOf('cmdClass=ilObjFileGUI') === -1 && action.indexOf('cmdClass=ilobjfilegui') === -1) return null;
		if (action.indexOf('new_type=file') === -1) return null;

		return form.closest('.panel-body') || form.parentElement;
	}

	function findScormUploadPanel() {
		const fileInput = document.querySelector('input[type="file"][name="scormfile"], #il_prop_cont_scormfile input[type="file"]');
		if (!fileInput) return null;

		const form = fileInput.closest('form');
		if (!form) return null;

		const action = form.getAttribute('action') || '';
		if (action.indexOf('cmdClass=ilObjSAHSLearningModuleGUI') === -1 && action.indexOf('cmdClass=ilobjsahslearningmodulegui') === -1) return null;
		if (action.indexOf('new_type=sahs') === -1) return null;

		return form.closest('.panel-body') || form.parentElement;
	}

	function findTargetPanel(config) {
		return config.dataset.integration === 'scorm'
			? findScormUploadPanel()
			: findFileUploadPanel();
	}

	function createPanel(config) {
		const panel = document.createElement('section');
		panel.className = 'base3-contentforge-uihook-panel';
		panel.setAttribute('data-base3-contentforge-uihook-panel', '1');

		const header = document.createElement('div');
		header.className = 'base3-contentforge-uihook-panel__header';

		const text = document.createElement('div');

		const title = document.createElement('h3');
		title.className = 'base3-contentforge-uihook-panel__title';
		title.textContent = config.dataset.title || 'Generate with BASE3 ContentForge';

		const intro = document.createElement('p');
		intro.className = 'base3-contentforge-uihook-panel__intro';
		intro.textContent = config.dataset.intro || 'Create a generated file at this location.';

		text.appendChild(title);
		text.appendChild(intro);

		const toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.className = 'btn btn-default';
		toggle.textContent = config.dataset.openLabel || 'Open generator';
		toggle.setAttribute('aria-expanded', 'false');

		const body = document.createElement('div');
		body.className = 'base3-contentforge-uihook-panel__body';
		body.hidden = true;

		const placeholder = document.createElement('div');
		placeholder.className = 'base3-contentforge-uihook-panel__placeholder';
		placeholder.textContent = config.dataset.loadingLabel || 'Loading ContentForge ...';
		body.appendChild(placeholder);

		header.appendChild(text);
		header.appendChild(toggle);
		panel.appendChild(header);
		panel.appendChild(body);

		toggle.addEventListener('click', function() {
			const open = body.hidden;
			body.hidden = !open;
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			toggle.textContent = open
				? (config.dataset.closeLabel || 'Close generator')
				: (config.dataset.openLabel || 'Open generator');

			if (open && !panel.__contentForgeLoaded) {
				loadWidget(config, body, panel);
			}
		});

		return panel;
	}

	function loadWidget(config, body, panel) {
		const url = config.dataset.ajaxUrl || '';
		if (!url) {
			showError(config, body);
			return;
		}

		fetch(url, {
			method: 'GET',
			credentials: 'same-origin',
			headers: {'X-Requested-With': 'XMLHttpRequest'}
		})
			.then(function(response) {
				if (!response.ok) throw new Error('HTTP ' + response.status);
				return response.text();
			})
			.then(function(html) {
				body.innerHTML = html;
				panel.__contentForgeLoaded = true;
				reexecuteScripts(body);
			})
			.catch(function() {
				showError(config, body);
			});
	}

	function reexecuteScripts(container) {
		container.querySelectorAll('script').forEach(function(oldScript) {
			const script = document.createElement('script');
			Array.from(oldScript.attributes).forEach(function(attribute) {
				script.setAttribute(attribute.name, attribute.value);
			});
			script.textContent = oldScript.textContent;
			oldScript.parentNode.replaceChild(script, oldScript);
		});
	}

	function showError(config, body) {
		body.innerHTML = '';
		const message = document.createElement('div');
		message.className = 'alert alert-danger';
		message.setAttribute('role', 'alert');
		message.textContent = config.dataset.errorLabel || 'ContentForge could not be loaded.';
		body.appendChild(message);
	}

	ready(function() {
		const config = getConfig();
		if (!config) return;
		patchContentForgeFetchRedirect(config);
		if (document.querySelector('[data-base3-contentforge-uihook-panel]')) return;

		const target = findTargetPanel(config);
		if (!target) return;

		const form = target.querySelector('form');
		const panel = createPanel(config);

		if (form && form.parentNode === target) {
			form.insertAdjacentElement('afterend', panel);
			return;
		}

		target.appendChild(panel);
	});
})();
