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
				'hosts'
					=> _orc('hosts'),
				'%1$s of %2$s hosts shown'
					=> _orc('%1$s of %2$s hosts shown'),
				'Showing all hosts — click to hide all-missing hosts'
					=> _orc('Showing all hosts — click to hide all-missing hosts'),
				'All-missing hosts are hidden — click to show'
					=> _orc('All-missing hosts are hidden — click to show'),
				'Point'
					=> _orc('Point'),
				'Line'
					=> _orc('Line'),
				'Area'
					=> _orc('Area'),
				'Show fewer legend rows'
					=> _orc('Show fewer legend rows'),
				'Show more legend rows'
					=> _orc('Show more legend rows'),
				'Previous page'
					=> _orc('Previous page'),
				'Next page'
					=> _orc('Next page'),
				'Reset legend filter'
					=> _orc('Reset legend filter'),
				'Average: hidden'
					=> _orc('Average: hidden'),
				'Population average'
					=> _orc('Population average'),
				'Time average'
					=> _orc('Time average'),
				'No value'
					=> _orc('No value'),
				'Stacked'
					=> _orc('Stacked'),
				'Cross section'
					=> _orc('Cross section'),
			]
		];
	}
}
