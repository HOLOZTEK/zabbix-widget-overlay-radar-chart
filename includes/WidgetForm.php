<?php declare(strict_types = 0);

namespace Modules\OverlayRadarChart\Includes;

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

	public const AVG_LINE_STYLE_SOLID  = 0;
	public const AVG_LINE_STYLE_DASHED = 1;

	private static function roleValues(): array {
		return [
			self::ROLE_STACKED       => _orc('Stacked'),
			self::ROLE_CROSS_SECTION => _orc('Cross section'),
		];
	}

	private static function dataSourceValues(): array {
		return [
			self::DATA_SOURCE_FIXED            => _orc('Fixed items'),
			self::DATA_SOURCE_METRIC_NAVIGATOR => _orc('Metric Navigator'),
		];
	}

	private static function avgLineStyleValues(): array {
		return [
			self::AVG_LINE_STYLE_SOLID  => _orc('Solid'),
			self::AVG_LINE_STYLE_DASHED => _orc('Dashed'),
		];
	}

	public function addFields(): self {
		return $this
			->addField(
				(new CWidgetFieldSelect('role', _orc('Role'), self::roleValues()))
					->setDefault(self::ROLE_STACKED)
			)
			->addField(
				new CWidgetFieldMultiSelectBroadcastSource('source_ref', _orc('Data source widget'))
			)
			->addField(
				(new CWidgetFieldSelect('data_source', _orc('Data source'), self::dataSourceValues()))
					->setDefault(self::DATA_SOURCE_FIXED)
			)
			->addField(
				new CWidgetFieldMultiSelectBroadcastSource(
					'mn_source', _orc('Metric Navigator widget'), 'mn_selection',
					_orc('Metric Navigator widget'), _orc('Metric Navigator widgets')
				)
			)
			->addField(
				(new CWidgetFieldMultiSelectGroup('groupids', _('Host groups')))
					->setMultiple(true)
					->setInType(CWidgetsData::DATA_TYPE_HOST_GROUP_ID)
					->acceptWidget()
			)
			->addField(
				(new CWidgetFieldMultiSelectHost('hostids', _('Hosts')))
					->setMultiple(true)
					->setInType(CWidgetsData::DATA_TYPE_HOST_ID)
					->acceptWidget()
			)
			->addField(
				new CWidgetFieldPatternSelectHost('host_patterns', _('Host patterns'))
			)
			->addField(
				new CWidgetFieldItems()
			)
			->addField(
				(new CWidgetFieldIntegerBox('grid_columns', _('Columns'), 1, 6))
					->setDefault(3)
			)
			->addField(
				(new CWidgetFieldIntegerBox('grid_rows', _('Rows'), 1, 6))
					->setDefault(2)
			)
			// Host表示条件（Minimum available metrics per host、第5フェーズ追加改善指示書）。
			// 「有効Metric」判定の対象軸数はRadarが現在サポートする最大軸数
			// （CWidgetFieldItems::MAX_ITEMS）を上限とし、新規マジックナンバーは設けない。
			// Fixed items / Metric Navigator いずれのデータソースにも適用されるため
			// js-row-mn-only / js-row-fixed-only ではなく js-row-stacked-only に属す。
			->addField(
				(new CWidgetFieldIntegerBox(
					'min_available_metrics', _orc('Minimum available metrics per host'),
					1, CWidgetFieldItems::MAX_ITEMS
				))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldIntegerBox('line_width', _('Line width'), 1, 10))->setDefault(2)
			)
			->addField(
				(new CWidgetFieldIntegerBox('fill_opacity', _('Overlay opacity (%)'), 0, 100))->setDefault(25)
			)
			->addField(
				(new CWidgetFieldIntegerBox('point_size', _('Point size'), 1, 20))->setDefault(4)
			)
			->addField(
				(new CWidgetFieldColor('chart_color', _('Chart color')))->setDefault('b0c4de')
			)
			->addField(
				(new CWidgetFieldIntegerBox('chart_line_width', _('Chart line width'), 1, 5))->setDefault(1)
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
				(new CWidgetFieldColor('avg_color', _('Average color')))->setDefault('666699')
			)
			->addField(
				(new CWidgetFieldIntegerBox('avg_line_width', _('Average line width'), 1, 10))->setDefault(2)
			)
			->addField(
				(new CWidgetFieldIntegerBox('avg_point_size', _('Average point size'), 1, 20))->setDefault(3)
			)
			->addField(
				(new CWidgetFieldSelect('avg_line_style', _('Average line style'), self::avgLineStyleValues()))
					->setDefault(self::AVG_LINE_STYLE_DASHED)
			)
			// Data limits（zabbix-widget-radar-chart v1.0.6 と同じ範囲・既定値）。
			// hist_limit: 集団時間平均（2時間未満＝ヒストリ）の History.get 1回あたりの最大行数。
			// latest_warn_threshold: 「ホスト数 × 軸数」がこの値以上で描画負荷の警告を表示する。
			->addField(
				(new CWidgetFieldIntegerBox('hist_limit', _orc('History data limit'), 1000, 1000000))
					->setDefault(50000)
			)
			->addField(
				(new CWidgetFieldIntegerBox('latest_warn_threshold', _orc('Latest fetch warning threshold'), 10, 100000))
					->setDefault(500)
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
			);
	}
}
