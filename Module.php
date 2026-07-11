<?php declare(strict_types = 0);

namespace Modules\OverlayRadarChart;

use Zabbix\Core\CModule;

class Module extends CModule {

	public function init(): void {
		require_once __DIR__ . '/includes/helpers.php';
	}
}
