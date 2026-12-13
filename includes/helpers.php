<?php declare(strict_types = 0);

if (!function_exists('_holoztek_orc')) {
	bindtextdomain('holoztek-overlay-radar-chart', __DIR__ . '/../locale');
	bind_textdomain_codeset('holoztek-overlay-radar-chart', 'UTF-8');

	function _holoztek_orc(string $string): string {
		return dgettext('holoztek-overlay-radar-chart', $string);
	}
}
