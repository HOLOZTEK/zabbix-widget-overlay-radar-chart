<?php declare(strict_types = 0);

/**
 * @var CView $this
 * @var array $data
 */

use Modules\OverlayRadarChart\Includes\CWidgetFieldItemsView;

(new CWidgetFormView($data))
	->addField(
		new CWidgetFieldMultiSelectGroupView($data['fields']['groupids'])
	)
	->addField(
		new CWidgetFieldMultiSelectHostView($data['fields']['hostids'])
	)
	->addField(
		new CWidgetFieldPatternSelectHostView($data['fields']['host_patterns'])
	)
	->addField(
		new CWidgetFieldItemsView($data['fields']['items'])
	)
	->addItem([
		new CLabel(_orc('Grid')),
		new CFormField(
			(new CDiv([
				(new CNumericBox('grid_columns', $data['fields']['grid_columns']->getValue(), 2)),
				(new CTag('span', true, _orc('columns ×'))),
				(new CNumericBox('grid_rows', $data['fields']['grid_rows']->getValue(), 2)),
				(new CTag('span', true, _orc('rows'))),
			]))->addClass('orc-style-row')
		)
	])
	->addItem([
		new CLabel(_orc('Style')),
		new CFormField(
			(new CDiv([
				(new CDiv([
					(new CTag('span', true, _orc('Line')))->addClass('orc-style-label'),
					(new CColor('line_color',  $data['fields']['line_color']->getValue())),
					(new CNumericBox('line_width', $data['fields']['line_width']->getValue(), 2)),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Point')))->addClass('orc-style-label'),
					(new CColor('point_color', $data['fields']['point_color']->getValue())),
					(new CNumericBox('point_size', $data['fields']['point_size']->getValue(), 2)),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Fill')))->addClass('orc-style-label'),
					(new CColor('fill_color',  $data['fields']['fill_color']->getValue())),
					(new CNumericBox('fill_opacity', $data['fields']['fill_opacity']->getValue(), 3)),
					(new CTag('span', true, '%')),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Chart')))->addClass('orc-style-label'),
					(new CColor('chart_color', $data['fields']['chart_color']->getValue())),
					(new CNumericBox('chart_line_width', $data['fields']['chart_line_width']->getValue(), 2)),
				]))->addClass('orc-style-row'),
				(new CDiv([
					(new CTag('span', true, _orc('Title')))->addClass('orc-style-label'),
					(new CColor('title_color', $data['fields']['title_color']->getValue())),
					(new CNumericBox('title_size', $data['fields']['title_size']->getValue(), 2)),
				]))->addClass('orc-style-row'),
			]))->addClass('orc-style-block')
		)
	])
	->addField(
		new CWidgetFieldTimePeriodView($data['fields']['time_period'])
	)
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_overlay_radarchart_form.init();')
	->show();
