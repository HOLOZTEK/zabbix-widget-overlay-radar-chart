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

use Modules\HoloztekOverlayRadarChart\Includes\CWidgetFieldItemsView;
use Modules\HoloztekOverlayRadarChart\Includes\CWidgetFieldMultiSelectBroadcastSourceView;
use Modules\HoloztekOverlayRadarChart\Includes\WidgetForm;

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

// $help: ラベルの後ろにヘルプアイコン（ホバーで説明）を付ける。エラー照合はラベルの文字列で行うため、
// ヘルプアイコンはラベル本文に文字を足さない makeHelpIcon() を使う。
$number_row = static function(CFormGrid $grid, string $name, int $maxlength, ?string $suffix = null,
		?string $help = null) use ($fields, $add_row): void {
	$add_row($grid, new CLabel([$fields[$name]->getLabel(), $help !== null ? makeHelpIcon($help) : null], $name),
		(new CDiv([
			new CNumericBox($name, $fields[$name]->getValue(), $maxlength),
			$suffix !== null ? new CTag('span', true, $suffix) : null
		]))->addClass('orc-style-row')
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
		(new CLabel(_holoztek_orc('Grid'), 'grid_columns'))->addClass('js-row-cross-section-only'),
		(new CFormField(
			(new CDiv([
				new CLabel(_holoztek_orc('Columns'), 'grid_columns'),
				new CNumericBox('grid_columns', $fields['grid_columns']->getValue(), 2),
				new CLabel(_holoztek_orc('Rows'), 'grid_rows'),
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

$number_row($targets, 'min_available_metrics', 1, null,
	_holoztek_orc('Hosts with values on fewer axes than this number are not displayed.')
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
		(new CFormField(_holoztek_orc('Axes are taken from the Metric Navigator selection.')))
			->addClass(CFormField::ZBX_STYLE_FORM_FIELD_FLUID)
			->addClass('js-row-stacked-only js-row-mn-only')
	);
}

// ── 積層: 表示 ─────────────────────────────────────────────────────────────────
// 見出し（ホスト・グリッド線・平均値 など）ごとに1行にまとめ、各入力の直前に短い項目名を置く。
// 「項目名＋入力＋単位」を1つのまとまり（.orc-inline-item）にし、幅が足りないときはまとまり単位で折り返す。
// data-orc-error-name にはフィールドのラベル（エラーメッセージの項目名）を入れ、エラー時の赤表示に使う。
$inline_item = static function(string $name, ?string $short_label, $control, ?string $suffix = null,
		?string $label_for = null) use ($fields): CDiv {
	return (new CDiv([
		$short_label !== null ? new CLabel($short_label, $label_for ?? $name) : null,
		$control,
		$suffix !== null ? (new CSpan($suffix))->addClass('orc-inline-suffix') : null
	]))
		->addClass('orc-inline-item')
		->setAttribute('data-orc-error-name', $fields[$name]->getLabel());
};

// カラーパレット: 直前の項目名（「色」など）は置かず、何の色かはツールチップと読み上げ名で示す。
// 名前はフィールドのラベル（グリッド線の色・平均値の色・値がない軸のラベル色）。読み上げ名は JS で
// パレットのボタンに設定する（Zabbix 7.0 の CColor と 8.0 の <z-color-picker> で構造が違うため）。
$color_item = static function(string $name) use ($fields, $inline_item, $color_picker): CDiv {
	return $inline_item($name, null, $color_picker($name, $fields[$name]->getValue()))
		->addClass('orc-inline-color')
		->setAttribute('title', $fields[$name]->getLabel())
		->setAttribute('data-orc-color-name', $fields[$name]->getLabel());
};

$inline_row = static function(CFormGrid $grid, string $heading, string $label_for, array $items): void {
	$grid->addItem([
		(new CLabel($heading, $label_for))->addClass('js-row-stacked-only orc-inline-heading'),
		(new CFormField(
			(new CDiv($items))->addClass('orc-inline-fields')
		))->addClass('js-row-stacked-only')
	]);
};

$number_input = static fn(string $name, int $maxlength) =>
	new CNumericBox($name, $fields[$name]->getValue(), $maxlength);

$display = new CFormGrid();

$inline_row($display, _holoztek_orc('Initial display'), 'point_default', [
	(new CDiv([
		(new CVar('point_default', '0'))->removeId(),
		(new CCheckBox('point_default'))
			->setChecked((bool) $fields['point_default']->getValue())
			->setLabel(_holoztek_orc('Point')),
		(new CVar('line_default', '0'))->removeId(),
		(new CCheckBox('line_default'))
			->setChecked((bool) $fields['line_default']->getValue())
			->setLabel(_holoztek_orc('Line')),
		(new CVar('area_default', '0'))->removeId(),
		(new CCheckBox('area_default'))
			->setChecked((bool) $fields['area_default']->getValue())
			->setLabel(_holoztek_orc('Area'))
	]))->addClass('orc-inline-checks')
]);
$inline_row($display, _holoztek_orc('Host'), 'line_width', [
	$inline_item('line_width', _holoztek_orc('Line width'), $number_input('line_width', 2)),
	$inline_item('point_size', _holoztek_orc('Point size'), $number_input('point_size', 2)),
	$inline_item('fill_opacity', _holoztek_orc('Area opacity'), $number_input('fill_opacity', 3), '%')
]);
$inline_row($display, _holoztek_orc('Grid lines'), 'chart_color', [
	$color_item('chart_color'),
	$inline_item('chart_line_width', _holoztek_orc('Line width'), $number_input('chart_line_width', 2))
]);
// 平均値: 線幅と線種を隣り合わせにする（カラーパレット・線幅・線種・点の大きさ）
$inline_row($display, _holoztek_orc('Average'), 'avg_color', [
	$color_item('avg_color'),
	$inline_item('avg_line_width', _holoztek_orc('Line width'), $number_input('avg_line_width', 2)),
	$inline_item('avg_line_style', _holoztek_orc('Line style'),
		(new CWidgetFieldSelectView($fields['avg_line_style']))->getView(), null, 'label-avg_line_style'
	),
	$inline_item('avg_point_size', _holoztek_orc('Point size'), $number_input('avg_point_size', 2))
]);
$inline_row($display, _holoztek_orc('No-data axis labels'), 'nodata_label_color', [
	$color_item('nodata_label_color')
]);

// ── 積層: データ ───────────────────────────────────────────────────────────────
$data_grid = new CFormGrid();
$add_view($data_grid, (new CWidgetFieldTimePeriodView($fields['time_period']))->addRowClass('js-row-stacked-only'));
$number_row($data_grid, 'hist_limit', 7);
$number_row($data_grid, 'latest_warn_threshold', 6, null,
	_holoztek_orc('A warning is shown above the chart when the number of displayed hosts multiplied by the number of axes reaches this value. Hosts are counted after the minimum available axes filter and before hosts are hidden in the legend. With the default of 500, the warning appears from 84 hosts with 6 axes, or from 63 hosts with 8 axes.')
);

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
	->addJavaScript('widget_holoztek_overlay_radar_chart_form.init('.json_encode([
		'tabs_id' => $tabs->getId(),
		'axis_label' => $fields['items']->getLabel(),
		'tab_labels' => array_map([WidgetForm::class, 'tabLabel'],
			[WidgetForm::TAB_TARGETS, WidgetForm::TAB_AXES, WidgetForm::TAB_DISPLAY, WidgetForm::TAB_DATA]
		)
	]).');')
	->show();
