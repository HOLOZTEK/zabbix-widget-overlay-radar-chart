<?php declare(strict_types = 0);

namespace Modules\HoloztekOverlayRadarChart\Includes;

use CWidgetsData;

use Zabbix\Widgets\{
	CWidgetField,
	CWidgetForm
};

use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldColor,
	CWidgetFieldIntegerBox,
	CWidgetFieldMultiSelectGroup,
	CWidgetFieldMultiSelectHost,
	CWidgetFieldPatternSelectHost,
	CWidgetFieldSelect,
	CWidgetFieldTimePeriod
};

class WidgetForm extends CWidgetForm {

	public const ROLE_STACKED       = 0;
	public const ROLE_CROSS_SECTION = 1;

	// 積層（Stacked）ロールのデータ供給元。既定は従来どおり固定アイテム設定＋ホスト欄
	// （Tree Navigator の _hostid / _hostgroupid 直接受信を含む）。Metric Navigator を
	// 選ぶと、対象ホスト・アイテムは mn_selection スナップショットから供給され、
	// groupids / hostids / host_patterns / items は無視される（排他。第4フェーズ）。
	public const DATA_SOURCE_FIXED            = 0;
	public const DATA_SOURCE_METRIC_NAVIGATOR = 1;

	// 積層ロールの設定タブ（v0.4.7）。エラーメッセージのラベル接頭辞にもタブ名を使い、
	// 入力エラーがどのタブのどの項目かを利用者が特定できるようにする。
	public const TAB_TARGETS = 'targets';
	public const TAB_AXES    = 'axes';
	public const TAB_DISPLAY = 'display';
	public const TAB_DATA    = 'data';

	// 値がない軸のラベル色の既定値（軸名を読める薄いグレー。v0.4.6 までは赤 #e53935 固定）。
	public const DEFAULT_NODATA_LABEL_COLOR = '9E9E9E';

	public static function tabLabel(string $tab): string {
		return [
			self::TAB_TARGETS => _holoztek_orc('Targets'),
			self::TAB_AXES    => _holoztek_orc('Axes'),
			self::TAB_DISPLAY => _holoztek_orc('Display'),
			self::TAB_DATA    => _holoztek_orc('Data'),
		][$tab];
	}

	public const AVG_LINE_STYLE_SOLID  = 0;
	public const AVG_LINE_STYLE_DASHED = 1;

	private static function roleValues(): array {
		return [
			self::ROLE_STACKED       => _holoztek_orc('Stacked'),
			self::ROLE_CROSS_SECTION => _holoztek_orc('Cross section'),
		];
	}

	private static function dataSourceValues(): array {
		return [
			self::DATA_SOURCE_FIXED            => _holoztek_orc('Fixed items'),
			self::DATA_SOURCE_METRIC_NAVIGATOR => _holoztek_orc('Metric Navigator'),
		];
	}

	private static function avgLineStyleValues(): array {
		return [
			self::AVG_LINE_STYLE_SOLID  => _holoztek_orc('Solid'),
			self::AVG_LINE_STYLE_DASHED => _holoztek_orc('Dashed'),
		];
	}

	public function addFields(): self {
		return $this
			->addField(
				(new CWidgetFieldSelect('role', _holoztek_orc('Role'), self::roleValues()))
					->setDefault(self::ROLE_STACKED)
			)
			->addField(
				new CWidgetFieldMultiSelectBroadcastSource('source_ref', _holoztek_orc('Data source widget'))
			)
			->addField(
				(new CWidgetFieldSelect('data_source', _holoztek_orc('Data source'), self::dataSourceValues()))
					->setDefault(self::DATA_SOURCE_FIXED)
					->prefixLabel(self::tabLabel(self::TAB_TARGETS))
			)
			->addField(
				(new CWidgetFieldMultiSelectBroadcastSource(
					'mn_source', _holoztek_orc('Metric Navigator widget'), 'mn_selection',
					_holoztek_orc('Metric Navigator widget'), _holoztek_orc('Metric Navigator widgets')
				))->prefixLabel(self::tabLabel(self::TAB_TARGETS))
			)
			->addField(
				(new CWidgetFieldMultiSelectGroup('groupids', _('Host groups')))
					->prefixLabel(self::tabLabel(self::TAB_TARGETS))
					->setMultiple(true)
					->setInType(CWidgetsData::DATA_TYPE_HOST_GROUP_ID)
					->acceptWidget()
			)
			->addField(
				(new CWidgetFieldMultiSelectHost('hostids', _('Hosts')))
					->prefixLabel(self::tabLabel(self::TAB_TARGETS))
					->setMultiple(true)
					->setInType(CWidgetsData::DATA_TYPE_HOST_ID)
					->acceptWidget()
			)
			->addField(
				(new CWidgetFieldPatternSelectHost('host_patterns', _('Host patterns')))
					->prefixLabel(self::tabLabel(self::TAB_TARGETS))
			)
			->addField(
				(new CWidgetFieldItems())->prefixLabel(self::tabLabel(self::TAB_AXES))
			)
			->addField(
				(new CWidgetFieldIntegerBox('grid_columns', _('Columns'), 1, 6))
					->setDefault(3)
			)
			->addField(
				(new CWidgetFieldIntegerBox('grid_rows', _('Rows'), 1, 6))
					->setDefault(2)
			)
			// Host表示条件（最小有効軸数＝Minimum available axes。v0.4.7 で項目名を短縮、フィールド名は従来どおり）。
			// 「有効Metric」判定の対象軸数はRadarが現在サポートする最大軸数
			// （CWidgetFieldItems::MAX_ITEMS）を上限とし、新規マジックナンバーは設けない。
			// Fixed items / Metric Navigator いずれのデータソースにも適用されるため
			// js-row-mn-only / js-row-fixed-only ではなく js-row-stacked-only に属す。
			->addField(
				(new CWidgetFieldIntegerBox(
					'min_available_metrics', _holoztek_orc('Minimum available axes'),
					1, CWidgetFieldItems::MAX_ITEMS
				))
					->setDefault(1)
					->prefixLabel(self::tabLabel(self::TAB_TARGETS))
			)
			->addField(
				(new CWidgetFieldIntegerBox('line_width', _holoztek_orc('Host line width'), 1, 10))
					->setDefault(2)->prefixLabel(self::tabLabel(self::TAB_DISPLAY))
			)
			->addField(
				(new CWidgetFieldIntegerBox('fill_opacity', _holoztek_orc('Area opacity (%)'), 0, 100))
					->setDefault(25)->prefixLabel(self::tabLabel(self::TAB_DISPLAY))
			)
			->addField(
				(new CWidgetFieldIntegerBox('point_size', _holoztek_orc('Host point size'), 1, 20))
					->setDefault(4)->prefixLabel(self::tabLabel(self::TAB_DISPLAY))
			)
			->addField(
				(new CWidgetFieldColor('chart_color', _holoztek_orc('Grid line color')))
					->setDefault('b0c4de')->prefixLabel(self::tabLabel(self::TAB_DISPLAY))
			)
			->addField(
				(new CWidgetFieldIntegerBox('chart_line_width', _holoztek_orc('Grid line width'), 1, 5))
					->setDefault(1)->prefixLabel(self::tabLabel(self::TAB_DISPLAY))
			)
			->addField(
				(new CWidgetFieldCheckBox('point_default'))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldCheckBox('line_default'))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldCheckBox('area_default'))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldColor('avg_color', _holoztek_orc('Average color')))
					->setDefault('666699')->prefixLabel(self::tabLabel(self::TAB_DISPLAY))
			)
			->addField(
				(new CWidgetFieldIntegerBox('avg_line_width', _holoztek_orc('Average line width'), 1, 10))
					->setDefault(2)->prefixLabel(self::tabLabel(self::TAB_DISPLAY))
			)
			->addField(
				(new CWidgetFieldIntegerBox('avg_point_size', _holoztek_orc('Average point size'), 1, 20))
					->setDefault(3)->prefixLabel(self::tabLabel(self::TAB_DISPLAY))
			)
			->addField(
				(new CWidgetFieldSelect('avg_line_style', _holoztek_orc('Average line style'), self::avgLineStyleValues()))
					->setDefault(self::AVG_LINE_STYLE_DASHED)
					->prefixLabel(self::tabLabel(self::TAB_DISPLAY))
			)
			// 値がない軸のラベル色（v0.4.7）。既存設定に値がない場合は既定色（薄いグレー）になる。
			// 断面は参照元の積層のスナップショット（style.nodata_label_color）から引き継ぐ。
			->addField(
				(new CWidgetFieldColor('nodata_label_color', _holoztek_orc('No-data axis label color')))
					->setDefault(self::DEFAULT_NODATA_LABEL_COLOR)
					->prefixLabel(self::tabLabel(self::TAB_DISPLAY))
			)
			// Data limits（zabbix-widget-radar-chart v1.0.6 と同じ範囲・既定値）。
			// hist_limit: 集団時間平均（2時間未満＝ヒストリ）の History.get 1回あたりの最大行数。
			// latest_warn_threshold: 「ホスト数 × 軸数」がこの値以上で描画負荷の警告を表示する。
			->addField(
				(new CWidgetFieldIntegerBox('hist_limit', _holoztek_orc('History data limit'), 1000, 1000000))
					->setDefault(50000)
					->prefixLabel(self::tabLabel(self::TAB_DATA))
			)
			->addField(
				(new CWidgetFieldIntegerBox('latest_warn_threshold', _holoztek_orc('Latest fetch warning threshold'), 10, 100000))
					->setDefault(500)
					->prefixLabel(self::tabLabel(self::TAB_DATA))
			)
			->addField(
				(new CWidgetFieldTimePeriod('time_period', _('Time period')))
					->setDefault([
						CWidgetField::FOREIGN_REFERENCE_KEY => CWidgetField::createTypedReference(
							CWidgetField::REFERENCE_DASHBOARD, CWidgetsData::DATA_TYPE_TIME_PERIOD
						)
					])
					->setDefaultPeriod(['from' => 'now-1h', 'to' => 'now'])
					->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK)
					->prefixLabel(self::tabLabel(self::TAB_DATA))
			);
	}
}
