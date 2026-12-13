<?php declare(strict_types = 0);

namespace Modules\HoloztekOverlayRadarChart;

use Zabbix\Core\CWidget;

require_once __DIR__ . '/includes/helpers.php';

class Widget extends CWidget {

	public function getDefaultName(): string {
		return _holoztek_orc('Overlay Radar Chart');
	}

	public function getTranslationStrings(): array {
		return [
			'class.widget.js' => [
				'No data available.'
					=> _holoztek_orc('No data available.'),
				'hosts'
					=> _holoztek_orc('hosts'),
				'%1$s of %2$s hosts shown'
					=> _holoztek_orc('%1$s of %2$s hosts shown'),
				'Showing all hosts — click to hide all-missing hosts'
					=> _holoztek_orc('Showing all hosts — click to hide all-missing hosts'),
				'All-missing hosts are hidden — click to show'
					=> _holoztek_orc('All-missing hosts are hidden — click to show'),
				'Point'
					=> _holoztek_orc('Point'),
				'Line'
					=> _holoztek_orc('Line'),
				'Area'
					=> _holoztek_orc('Area'),
				'Show fewer legend rows'
					=> _holoztek_orc('Show fewer legend rows'),
				'Show more legend rows'
					=> _holoztek_orc('Show more legend rows'),
				'Previous page'
					=> _holoztek_orc('Previous page'),
				'Next page'
					=> _holoztek_orc('Next page'),
				'Reset legend filter'
					=> _holoztek_orc('Reset legend filter'),
				'Average: hidden'
					=> _holoztek_orc('Average: hidden'),
				'Population average'
					=> _holoztek_orc('Population average'),
				'Time average'
					=> _holoztek_orc('Time average'),
				'No value'
					=> _holoztek_orc('No value'),
				'Stacked'
					=> _holoztek_orc('Stacked'),
				'Cross section'
					=> _holoztek_orc('Cross section'),
			]
		];
	}
}
