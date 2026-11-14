<?php declare(strict_types = 0);

/**
 * @var CView $this
 * @var array $data
 */

use Modules\OverlayRadarChart\Includes\CWidgetFieldItemsView;
use Modules\OverlayRadarChart\Includes\CWidgetFieldMultiSelectBroadcastSourceView;

// カラーピッカー: Zabbix 7.0 は CColor、8.0以降は CColorPicker（CColor は8.0で廃止）。
$color_picker = static function(string $name, $value) {
	return class_exists('CColor')
		? new CColor($name, $value)
		: (new CColorPicker($name))->setColor($value);
};

(new CWidgetFormView($data))
	->addField(
		new CWidgetFieldSelectView($data['fields']['role'])
	)
	->addField(
		(new CWidgetFieldMultiSelectBroadcastSourceView($data['fields']['source_ref']))
			->addRowClass('js-row-cross-section-only')
	)
	->addField(
		(new CWidgetFieldSelectView($data['fields']['data_source']))
			->addRowClass('js-row-stacked-only')
	)
	->addField(
		(new CWidgetFieldMultiSelectBroadcastSourceView($data['fields']['mn_source']))
			->addRowClass('js-row-mn-only')
	)
	->addField(
		(new CWidgetFieldMultiSelectGroupView($data['fields']['groupids']))
			->addRowClass('js-row-fixed-only')
	)
	->addField(
		(new CWidgetFieldMultiSelectHostView($data['fields']['hostids']))
			->addRowClass('js-row-fixed-only')
	)
	->addField(
		(new CWidgetFieldPatternSelectHostView($data['fields']['host_patterns']))
			->addRowClass('js-row-fixed-only')
	)
	->addField(
		(new CWidgetFieldItemsView($data['fields']['items']))
			->addRowClass('js-row-fixed-only')
	)
	->addItem([
		(new CLabel(_orc('Grid')))->addClass('js-row-cross-section-only'),
		(new CFormField(
			(new CDiv([
				(new CNumericBox('grid_columns', $data['fields']['grid_columns']->getValue(), 2)),
				(new CTag('span', true, _orc('columns ×'))),
				(new CNumericBox('grid_rows', $data['fields']['grid_rows']->getValue(), 2)),
				(new CTag('span', true, _orc('rows'))),
			]))->addClass('orc-style-row')
		))->addClass('js-row-cross-section-only')
	])
	->addField(
		(new CWidgetFieldIntegerBoxView($data['fields']['min_available_metrics']))
			->addRowClass('js-row-stacked-only')
	)
	->addItem([
		(new CLabel(_orc('Style')))->addClass('js-row-stacked-only'),
		(new CFormField(
			(new CDiv([
				(new CDiv([
					(new CTag('span', true, _orc('Line width')))->addClass('orc-style-label'),
					(new CNumericBox('line_width', $data['fields']['line_width']->getValue(), 2)),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Point size')))->addClass('orc-style-label'),
					(new CNumericBox('point_size', $data['fields']['point_size']->getValue(), 2)),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Overlay opacity')))->addClass('orc-style-label'),
					(new CNumericBox('fill_opacity', $data['fields']['fill_opacity']->getValue(), 3)),
					(new CTag('span', true, '%')),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Chart')))->addClass('orc-style-label'),
					($color_picker('chart_color', $data['fields']['chart_color']->getValue())),
					(new CNumericBox('chart_line_width', $data['fields']['chart_line_width']->getValue(), 2)),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Default display')))->addClass('orc-style-label'),
					(new CVar('point_default', '0'))->removeId(),
					(new CCheckBox('point_default'))
						->setChecked((bool) $data['fields']['point_default']->getValue())
						->setLabel(_orc('Point')),
					(new CVar('line_default', '0'))->removeId(),
					(new CCheckBox('line_default'))
						->setChecked((bool) $data['fields']['line_default']->getValue())
						->setLabel(_orc('Line')),
					(new CVar('area_default', '0'))->removeId(),
					(new CCheckBox('area_default'))
						->setChecked((bool) $data['fields']['area_default']->getValue())
						->setLabel(_orc('Area')),
				]))->addClass('orc-style-row'),
			]))->addClass('orc-style-block')
		))->addClass('js-row-stacked-only')
	])
	->addItem([
		(new CLabel(_orc('Average style')))->addClass('js-row-stacked-only'),
		(new CFormField(
			(new CDiv([
				(new CDiv([
					(new CTag('span', true, _orc('Color')))->addClass('orc-style-label'),
					($color_picker('avg_color', $data['fields']['avg_color']->getValue())),
					(new CNumericBox('avg_line_width', $data['fields']['avg_line_width']->getValue(), 2)),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Point size')))->addClass('orc-style-label'),
					(new CNumericBox('avg_point_size', $data['fields']['avg_point_size']->getValue(), 2)),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Line style')))->addClass('orc-style-label'),
					(new CWidgetFieldSelectView($data['fields']['avg_line_style']))->getView(),
				]))->addClass('orc-style-row'),
			]))->addClass('orc-style-block')
		))->addClass('js-row-stacked-only')
	])
	->addItem([
		(new CLabel(_orc('Data limits')))->addClass('js-row-stacked-only'),
		(new CFormField(
			(new CDiv([
				(new CDiv([
					(new CTag('span', true, _orc('History rows')))->addClass('orc-style-label'),
					(new CNumericBox('hist_limit', $data['fields']['hist_limit']->getValue(), 7)),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Latest fetch warning')))->addClass('orc-style-label'),
					(new CNumericBox('latest_warn_threshold', $data['fields']['latest_warn_threshold']->getValue(), 6)),
				]))->addClass('orc-style-row'),
			]))->addClass('orc-style-block orc-limits-block')
		))->addClass('js-row-stacked-only')
	])
	->addField(
		(new CWidgetFieldTimePeriodView($data['fields']['time_period']))
			->addRowClass('js-row-stacked-only')
	)
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_overlay_radarchart_form.init();')
	->show();
