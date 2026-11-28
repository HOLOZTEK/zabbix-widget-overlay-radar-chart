<?php declare(strict_types = 0);

/**
 * Overlay Radar Chart widget configuration form.
 *
 * v0.4.7: 共通項目（タイプ・名前・ヘッダー表示・更新間隔・役割）はタブの外。
 *   - 積層: 対象／軸／表示／データ の4タブ。
 *   - 断面: タブを使わず、役割の下に参照元ウィジェットとグリッド（列数・行数）を置いて一画面で完結させる。
 *
 * @var CView $this
 * @var array $data
 */

use Modules\OverlayRadarChart\Includes\CWidgetFieldItemsView;
use Modules\OverlayRadarChart\Includes\CWidgetFieldMultiSelectBroadcastSourceView;
use Modules\OverlayRadarChart\Includes\WidgetForm;

$fields = $data['fields'];

// カラーピッカー: Zabbix 7.0 は CColor、8.0以降は CColorPicker（CColor は8.0で廃止）。
$color_picker = static function(string $name, $value) {
	return class_exists('CColor')
		? new CColor($name, $value)
		: (new CColorPicker($name))->setColor($value);
};

$form = new CWidgetFormView($data);

// CWidgetFieldView をタブ内のグリッドに置く（CWidgetFormView::addField() と同じ登録手順）。
$add_view = static function(CFormGrid $grid, CWidgetFieldView $field_view) use ($form): void {
	$form->registerField($field_view);

	foreach ($field_view->getViewCollection() as ['label' => $label, 'view' => $view, 'class' => $class]) {
		$grid->addItem([$label, (new CFormField($view))->addClass($class)]);
	}
};

// ラベルと入力が1対1の行。ラベルはフィールドのラベル（エラーメッセージの項目名と同じ）を使う。
$add_row = static function(CFormGrid $grid, $label, $content, string $class = 'js-row-stacked-only'): void {
	$grid->addItem([
		$label instanceof CLabel ? $label->addClass($class) : (new CLabel($label))->addClass($class),
		(new CFormField($content))->addClass($class)
	]);
};

$number_row = static function(CFormGrid $grid, string $name, int $maxlength, ?string $suffix = null)
		use ($fields, $add_row): void {
	$add_row($grid, new CLabel($fields[$name]->getLabel(), $name),
		(new CDiv([
			new CNumericBox($name, $fields[$name]->getValue(), $maxlength),
			$suffix !== null ? new CTag('span', true, $suffix) : null
		]))->addClass('orc-style-row')
	);
};

$color_row = static function(CFormGrid $grid, string $name) use ($fields, $add_row, $color_picker): void {
	$add_row($grid, new CLabel($fields[$name]->getLabel(), $name),
		$color_picker($name, $fields[$name]->getValue())
	);
};

// ── 共通（タブの外） ────────────────────────────────────────────────────────────
$form
	->addField(
		new CWidgetFieldSelectView($fields['role'])
	)
	->addField(
		(new CWidgetFieldMultiSelectBroadcastSourceView($fields['source_ref']))
			->addRowClass('js-row-cross-section-only')
	)
	->addItem([
		(new CLabel(_orc('Grid'), 'grid_columns'))->addClass('js-row-cross-section-only'),
		(new CFormField(
			(new CDiv([
				new CLabel(_orc('Columns'), 'grid_columns'),
				new CNumericBox('grid_columns', $fields['grid_columns']->getValue(), 2),
				new CLabel(_orc('Rows'), 'grid_rows'),
				new CNumericBox('grid_rows', $fields['grid_rows']->getValue(), 2)
			]))->addClass('orc-style-row')
		))->addClass('js-row-cross-section-only')
	]);

// ── 積層: 対象 ─────────────────────────────────────────────────────────────────
// データソース選択欄: 公開版で選べるのは固定アイテムだけのため、通常は表示しない（送信されず固定アイテムとして保存）。
// Metric Navigator を使う既存の設定を開いたときだけ表示し、その設定を表示・編集・保存できるようにする
// （Metric Navigator 連携の実装と保存済み設定は残す）。
$show_data_source = (int) $fields['data_source']->getValue() === WidgetForm::DATA_SOURCE_METRIC_NAVIGATOR;

$targets = new CFormGrid();

if ($show_data_source) {
	$add_view($targets, (new CWidgetFieldSelectView($fields['data_source']))->addRowClass('js-row-stacked-only'));
	$add_view($targets, (new CWidgetFieldMultiSelectBroadcastSourceView($fields['mn_source']))
		->addRowClass('js-row-stacked-only')
		->addRowClass('js-row-mn-only')
	);
}

foreach (['groupids' => CWidgetFieldMultiSelectGroupView::class, 'hostids' => CWidgetFieldMultiSelectHostView::class,
		'host_patterns' => CWidgetFieldPatternSelectHostView::class] as $name => $view_class) {
	$add_view($targets, (new $view_class($fields[$name]))
		->addRowClass('js-row-stacked-only')
		->addRowClass('js-row-fixed-only')
	);
}

$add_view($targets, (new CWidgetFieldIntegerBoxView($fields['min_available_metrics']))
	->addRowClass('js-row-stacked-only')
);

// ── 積層: 軸（一覧はタブの全幅を使うため、ラベル列を置かない） ──────────────────────
$axes = new CFormGrid();
$items_view = new CWidgetFieldItemsView($fields['items']);
$form->registerField($items_view);
$axes->addItem(
	(new CFormField($items_view->getView()))
		->addClass(CFormField::ZBX_STYLE_FORM_FIELD_FLUID)
		->addClass('orc-axes-field js-row-stacked-only js-row-fixed-only')
);

if ($show_data_source) {
	$axes->addItem(
		(new CFormField(_orc('Axes are taken from the Metric Navigator selection.')))
			->addClass(CFormField::ZBX_STYLE_FORM_FIELD_FLUID)
			->addClass('js-row-stacked-only js-row-mn-only')
	);
}

// ── 積層: 表示 ─────────────────────────────────────────────────────────────────
$display = new CFormGrid();

$add_row($display, _orc('Default display'),
	(new CDiv([
		(new CVar('point_default', '0'))->removeId(),
		(new CCheckBox('point_default'))
			->setChecked((bool) $fields['point_default']->getValue())
			->setLabel(_orc('Point')),
		(new CVar('line_default', '0'))->removeId(),
		(new CCheckBox('line_default'))
			->setChecked((bool) $fields['line_default']->getValue())
			->setLabel(_orc('Line')),
		(new CVar('area_default', '0'))->removeId(),
		(new CCheckBox('area_default'))
			->setChecked((bool) $fields['area_default']->getValue())
			->setLabel(_orc('Area'))
	]))->addClass('orc-style-row')
);
$number_row($display, 'line_width', 2);
$number_row($display, 'point_size', 2);
$number_row($display, 'fill_opacity', 3, '%');
$color_row($display, 'chart_color');
$number_row($display, 'chart_line_width', 2);
$color_row($display, 'avg_color');
$number_row($display, 'avg_line_width', 2);
$number_row($display, 'avg_point_size', 2);
$add_row($display, new CLabel($fields['avg_line_style']->getLabel(), 'label-avg_line_style'),
	(new CWidgetFieldSelectView($fields['avg_line_style']))->getView()
);
$color_row($display, 'nodata_label_color');

// ── 積層: データ ───────────────────────────────────────────────────────────────
$data_grid = new CFormGrid();
$add_view($data_grid, (new CWidgetFieldTimePeriodView($fields['time_period']))->addRowClass('js-row-stacked-only'));
$number_row($data_grid, 'hist_limit', 7);
$number_row($data_grid, 'latest_warn_threshold', 6);

$tabs = (new CTabView(['id' => 'orc_config_tabs']))
	->addClass('orc-config-tabs')
	->addTab('orc_tab_'.WidgetForm::TAB_TARGETS, WidgetForm::tabLabel(WidgetForm::TAB_TARGETS), $targets)
	->addTab('orc_tab_'.WidgetForm::TAB_AXES, WidgetForm::tabLabel(WidgetForm::TAB_AXES), $axes)
	->addTab('orc_tab_'.WidgetForm::TAB_DISPLAY, WidgetForm::tabLabel(WidgetForm::TAB_DISPLAY), $display)
	->addTab('orc_tab_'.WidgetForm::TAB_DATA, WidgetForm::tabLabel(WidgetForm::TAB_DATA), $data_grid)
	->setSelected(0);

$form
	->addItem(
		(new CDiv($tabs))->addClass('orc-config-tabs-wrap js-orc-tabs')
	)
	->addJavaScript($tabs->makeJavascript())
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_overlay_radarchart_form.init('.json_encode([
		'tabs_id' => $tabs->getId(),
		'axis_label' => $fields['items']->getLabel(),
		'tab_labels' => array_map([WidgetForm::class, 'tabLabel'],
			[WidgetForm::TAB_TARGETS, WidgetForm::TAB_AXES, WidgetForm::TAB_DISPLAY, WidgetForm::TAB_DATA]
		)
	]).');')
	->show();
