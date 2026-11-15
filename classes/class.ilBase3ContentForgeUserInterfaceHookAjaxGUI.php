<?php declare(strict_types=1);

use Base3\CoreFoundation\Api\IClassMap;
use Base3\CoreFoundation\Api\IDisplay;
use Base3\Base3Ilias\Base3\Base3IliasRuntime;
use ILIAS\DI\Container;

/**
 * @ilCtrl_IsCalledBy ilBase3ContentForgeUserInterfaceHookAjaxGUI: ilUIPluginRouterGUI
 */
class ilBase3ContentForgeUserInterfaceHookAjaxGUI {

	protected Container $dic;
	protected ilCtrl $ctrl;
	protected IClassMap $classmap;

	public function __construct() {
		Base3IliasRuntime::bootOnce(false, true);

		$this->dic = $GLOBALS['DIC'];
		$this->ctrl = $this->dic->ctrl();
		$this->classmap = $this->dic[IClassMap::class];
	}

	public function executeCommand(): void {
		$cmd = $this->ctrl->getCmd('render');

		if (!method_exists($this, $cmd)) {
			$cmd = 'render';
		}

		$this->$cmd();
	}

	protected function render(): void {
		$parentRefId = $this->getParentRefId();
		$integration = $this->getIntegrationType();

		if ($parentRefId <= 0) {
			$this->sendHtml($this->renderError('Missing repository target.'));
		}

		$display = $this->getContentForgeDisplay();

		if ($display === null) {
			$this->sendHtml($this->renderError('ContentForge display not found.'));
		}

		$display->setData($this->getContentForgeDisplayData($integration, $parentRefId));
		$this->sendHtml($display->getOutput());
	}

	protected function getContentForgeDisplayData(string $integration, int $parentRefId): array {
		if ($integration === 'scorm') {
			return [
				'default_project_title' => 'Generated SCORM learning module',
				'generator_type' => 'html_micro_module',
				'export_template' => 'scorm12',
				'export_template_locked' => true,
				'export_target' => 'contentforgeiliasscormexporttarget',
				'export_target_config' => [
					'integration' => 'ilias_scorm_create',
					'parent_ref_id' => $parentRefId,
					'return_url' => $this->getReturnUrl($parentRefId),
					'object_type' => 'sahs',
					'scorm_sub_type' => 'scorm'
				],
				'show_debug' => false
			];
		}

		return [
			'default_project_title' => 'Generated file',
			'generator_type' => 'html_micro_module',
			'export_template' => '',
			'export_template_locked' => false,
			'export_target' => 'contentforgeiliasfileexporttarget',
			'export_target_config' => [
				'integration' => 'ilias_file_create',
				'parent_ref_id' => $parentRefId,
				'return_url' => $this->getReturnUrl($parentRefId),
				'object_type' => 'file'
			],
			'show_debug' => false
		];
	}

	protected function getIntegrationType(): string {
		$params = $this->getQueryParams();
		$integration = strtolower(trim((string) ($params['integration'] ?? 'file')));

		return in_array($integration, ['file', 'scorm'], true) ? $integration : 'file';
	}

	protected function getContentForgeDisplay(): ?IDisplay {
		foreach (['contentforgestepwidgetdisplay', 'contentforgeworkbenchdisplay'] as $name) {
			$instances = $this->classmap->getInstances([
				'interface' => IDisplay::class,
				'name' => $name
			]);

			if (!empty($instances) && $instances[0] instanceof IDisplay) {
				return $instances[0];
			}
		}

		return null;
	}

	protected function getParentRefId(): int {
		$params = $this->getQueryParams();

		return max(0, (int) ($params['parent_ref_id'] ?? $params['ref_id'] ?? 0));
	}

	protected function getQueryParams(): array {
		try {
			$params = $this->dic->http()->request()->getQueryParams();
			return is_array($params) ? $params : [];
		} catch (Throwable) {
			return [];
		}
	}

	protected function getReturnUrl(int $parentRefId): string {
		if (class_exists(ilLink::class)) {
			return ilLink::_getLink($parentRefId);
		}

		return '';
	}

	protected function renderError(string $message): string {
		return '<div class="alert alert-danger" role="alert">'
			. htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
			. '</div>';
	}

	protected function sendHtml(string $html): void {
		if (!headers_sent()) {
			header('Content-Type: text/html; charset=UTF-8');
		}

		echo $html;
		exit;
	}
}
