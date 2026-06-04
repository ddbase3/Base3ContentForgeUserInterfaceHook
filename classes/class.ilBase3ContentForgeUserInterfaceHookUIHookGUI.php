<?php declare(strict_types=1);

use Base3\Base3Ilias\UserInterfaceHook\AbstractBase3UserInterfaceHookGUI;

/**
 * Adds a lazy ContentForge panel to supported ILIAS object creation dialogs.
 */
class ilBase3ContentForgeUserInterfaceHookUIHookGUI extends AbstractBase3UserInterfaceHookGUI {

	protected const PLUGIN_WEB_DIR = 'Customizing/global/plugins/Services/UIComponent/UserInterfaceHook/Base3ContentForgeUserInterfaceHook';

	public function getHTML(string $a_comp, string $a_part, array $a_par = []): array {
		$this->addRequiredAssets();

		if ($a_comp !== '' || $a_part !== 'template_get') {
			return $this->keep();
		}

		$tplId = (string) ($a_par['tpl_id'] ?? '');
		if (strpos($tplId, 'tpl.standardpage.html') === false) {
			return $this->keep();
		}

		$integration = $this->getIntegrationType();

		if ($integration === '') {
			return $this->keep();
		}

		return [
			'mode' => self::APPEND,
			'html' => $this->getBootstrapHtml($integration)
		];
	}

	public function modifyGUI(string $a_comp, string $a_part, array $a_par = []): void {
	}

	protected function getIntegrationType(): string {
		$params = $this->getQueryParams();
		$cmdClass = strtolower((string) ($params['cmdClass'] ?? $params['cmdclass'] ?? $this->ctrl->getCmdClass()));
		$newType = strtolower((string) ($params['new_type'] ?? ''));

		if ($cmdClass === 'ilobjfilegui' && $newType === 'file') {
			return 'file';
		}

		if ($cmdClass === 'ilobjsahslearningmodulegui' && $newType === 'sahs') {
			return 'scorm';
		}

		return '';
	}

	protected function addRequiredAssets(): void {
		static $assetsAdded = false;

		if ($assetsAdded) {
			return;
		}

		if (!isset($GLOBALS['DIC']['tpl'])) {
			return;
		}

		$tpl = $GLOBALS['DIC']['tpl'];
		$tpl->addCss(self::PLUGIN_WEB_DIR . '/assets/base3contentforgeuihook.css');
		$tpl->addJavaScript(self::PLUGIN_WEB_DIR . '/assets/base3contentforgeuihook.js');

		$assetsAdded = true;
	}

	protected function getBootstrapHtml(string $integration): string {
		$parentRefId = $this->getParentRefId();
		$ajaxUrl = $this->appendQueryParams(
			$this->ctrl->getLinkTargetByClass(
				['ilUIPluginRouterGUI', 'ilBase3ContentForgeUserInterfaceHookAjaxGUI'],
				'render',
				'',
				true
			),
			[
				'parent_ref_id' => $parentRefId,
				'integration' => $integration
			]
		);

		if ($integration === 'scorm') {
			$panelTitle = $this->txt('base3_contentforge_scorm_panel_title', 'Generate SCORM with BASE3 ContentForge');
			$panelIntro = $this->txt('base3_contentforge_scorm_panel_intro', 'Create a generated SCORM 1.2 learning module at this location. The regular upload remains available above.');
			$redirectLabel = $this->txt('base3_contentforge_scorm_redirect', 'The SCORM learning module was created. Opening the module settings ...');
		} else {
			$panelTitle = $this->txt('base3_contentforge_panel_title', 'Generate with BASE3 ContentForge');
			$panelIntro = $this->txt('base3_contentforge_panel_intro', 'Create a generated file at this location. The regular upload remains available above.');
			$redirectLabel = $this->txt('base3_contentforge_redirect', 'The file was created. Returning to the page view ...');
		}

		$openLabel = $this->txt('base3_contentforge_open', 'Open generator');
		$closeLabel = $this->txt('base3_contentforge_close', 'Close generator');
		$loadingLabel = $this->txt('base3_contentforge_loading', 'Loading ContentForge ...');
		$errorLabel = $this->txt('base3_contentforge_error', 'ContentForge could not be loaded.');

		return '<div id="base3-contentforge-file-hook-config" hidden '
			. 'data-ajax-url="' . $this->escape($ajaxUrl) . '" '
			. 'data-parent-ref-id="' . $this->escape((string) $parentRefId) . '" '
			. 'data-integration="' . $this->escape($integration) . '" '
			. 'data-title="' . $this->escape($panelTitle) . '" '
			. 'data-intro="' . $this->escape($panelIntro) . '" '
			. 'data-open-label="' . $this->escape($openLabel) . '" '
			. 'data-close-label="' . $this->escape($closeLabel) . '" '
			. 'data-loading-label="' . $this->escape($loadingLabel) . '" '
			. 'data-error-label="' . $this->escape($errorLabel) . '" '
			. 'data-redirect-label="' . $this->escape($redirectLabel) . '"'
			. '></div>';
	}

	protected function getParentRefId(): int {
		$params = $this->getQueryParams();

		return max(0, (int) ($params['ref_id'] ?? 0));
	}

	protected function getQueryParams(): array {
		try {
			$params = $this->dic->http()->request()->getQueryParams();
			return is_array($params) ? $params : [];
		} catch (Throwable) {
			return [];
		}
	}

	protected function txt(string $key, string $fallback): string {
		try {
			$value = $this->plugin_object->txt($key);
			return $value !== '' && $value !== $key ? $value : $fallback;
		} catch (Throwable) {
			return $fallback;
		}
	}

	protected function appendQueryParams(string $url, array $params): string {
		$fragment = '';
		$fragmentPos = strpos($url, '#');

		if ($fragmentPos !== false) {
			$fragment = substr($url, $fragmentPos);
			$url = substr($url, 0, $fragmentPos);
		}

		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query === '') {
			return $url . $fragment;
		}

		$separator = str_contains($url, '?')
			? (str_ends_with($url, '?') || str_ends_with($url, '&') ? '' : '&')
			: '?';

		return $url . $separator . $query . $fragment;
	}

	protected function escape(string $value): string {
		return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}
}
