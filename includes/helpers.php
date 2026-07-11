<?php declare(strict_types = 0);

if (!function_exists('_orc')) {
	bindtextdomain('overlay-radarchart', __DIR__ . '/../locale');
	bind_textdomain_codeset('overlay-radarchart', 'UTF-8');

	function _orc(string $string): string {
		return dgettext('overlay-radarchart', $string);
	}
}
