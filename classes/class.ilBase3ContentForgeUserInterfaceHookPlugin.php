<?php declare(strict_types=1);

/**
 * BASE3 ContentForge ILIAS file creation UI hook plugin.
 */
class ilBase3ContentForgeUserInterfaceHookPlugin extends ilUserInterfaceHookPlugin {

	public const PLUGIN_ID = 'base3cfuih';
	public const PLUGIN_NAME = 'Base3ContentForgeUserInterfaceHook';
	public const PLUGIN_SETTINGS = 'base3contentforgeuihook';

	protected static ?self $instance = null;

	public static function getInstance(): self {
		if (!(self::$instance instanceof self)) {
			throw new RuntimeException('Plugin instance not initialized yet.');
		}

		return self::$instance;
	}

	public function getPluginName(): string {
		return self::PLUGIN_NAME;
	}

	protected function init(): void {
		self::$instance = $this;
		$this->publishSelf();
	}

	protected function publishSelf(): void {
		global $DIC;

		if (!isset($DIC['de.qualitus.plugin.' . self::PLUGIN_ID])) {
			$DIC['de.qualitus.plugin.' . self::PLUGIN_ID] = $this;
		}
	}
}
