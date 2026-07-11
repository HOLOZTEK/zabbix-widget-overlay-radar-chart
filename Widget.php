<?php declare(strict_types = 0);

namespace Modules\OverlayRadarChart;

use Zabbix\Core\CWidget;

require_once __DIR__ . '/includes/helpers.php';

class Widget extends CWidget {

	public function getDefaultName(): string {
		return _orc('Overlay Radar Chart');
	}

	public function getTranslationStrings(): array {
		return [
			'class.widget.js' => [
				'No data available.'
					=> _orc('No data available.'),
				'Previous page'
					=> _orc('Previous page'),
				'Next page'
					=> _orc('Next page'),
				'Showing all hosts — click to hide all-missing hosts'
					=> _orc('Showing all hosts — click to hide all-missing hosts'),
				'All-missing hosts are hidden — click to show'
					=> _orc('All-missing hosts are hidden — click to show'),
				'History data limit reached. Aggregated values may be incomplete.'
					=> _orc('History data limit reached. Aggregated values may be incomplete.'),
			]
		];
	}
}
