<?php declare(strict_types = 0);

namespace Modules\OverlayRadarChart\Actions;

use API;
use CControllerDashboardWidgetView;
use CControllerResponseData;

use Modules\OverlayRadarChart\Includes\CWidgetFieldItems;
use Modules\OverlayRadarChart\Includes\WidgetForm;

class WidgetView extends CControllerDashboardWidgetView {

	protected function init(): void {
		parent::init();
	}

	protected function doAction(): void {
		$fields      = $this->fields_values;
		$role        = (int) ($fields['role'] ?? WidgetForm::ROLE_STACKED);
		$widget_name = $this->getInput('name', $this->widget->getDefaultName());

		if ($role === WidgetForm::ROLE_CROSS_SECTION) {
			$this->doActionCrossSection($fields, $widget_name);
			return;
		}

		$this->doActionStacked($fields, $widget_name);
	}

	// 断面（Cross section）ロール: API呼び出しは一切行わず、参照元（積層）ウィジェットが
	// ブロードキャストしたスナップショットをそのまま自身の grid_columns/grid_rows と併せて返す。
	private function doActionCrossSection(array $fields, string $widget_name): void {
		$source = $fields['source_ref'] ?? null;

		if (empty($source)) {
			$this->setResponse(new CControllerResponseData([
				'name'  => $widget_name,
				'error' => _orc('Select a source (Stacked) widget.'),
				'user'  => ['debug_mode' => $this->getDebugMode()],
			]));
			return;
		}

		if (!is_array($source) || !array_key_exists('hosts', $source)) {
			$this->setResponse(new CControllerResponseData([
				'name'  => $widget_name,
				'error' => _orc('Waiting for data from the source widget.'),
				'user'  => ['debug_mode' => $this->getDebugMode()],
			]));
			return;
		}

		$grid_columns = max(1, (int) ($fields['grid_columns'] ?? 3));
		$grid_rows    = max(1, (int) ($fields['grid_rows']    ?? 2));

		// array union（+）は左辺のキーを優先するため、$source に含まれる role（積層側が
		// 'stacked' として送信済み）を上書きできない。明示的な代入で確実に上書きする。
		$chart_data                 = $source;
		$chart_data['role']         = 'cross_section';
		$chart_data['grid_columns'] = $grid_columns;
		$chart_data['grid_rows']    = $grid_rows;

		$this->setResponse(new CControllerResponseData([
			'name'       => $widget_name,
			'chart_data' => $chart_data,
			'user' => ['debug_mode' => $this->getDebugMode()],
		]));
	}

	// 積層（Stacked）ロール: 既存の全ホスト・全アイテムのAPI取得ロジック（v0.2.0から変更なし）。
	private function doActionStacked(array $fields, string $widget_name): void {
		$groupids_raw  = array_values(array_filter(array_map('intval', (array) ($fields['groupids']      ?? []))));
		$hostids       = array_values(array_filter(array_map('intval', (array) ($fields['hostids']       ?? []))));
		$host_patterns = array_values(array_filter((array) ($fields['host_patterns'] ?? [])));
		$items_cfg     = (array) ($fields['items'] ?? []);

		$style = [
			'line_width'       => max(1, (int) ($fields['line_width']       ?? 2)),
			'fill_opacity'     => max(0, min(100, (int) ($fields['fill_opacity']  ?? 25))),
			'point_size'       => max(1, (int) ($fields['point_size']       ?? 4)),
			'chart_color'      => $fields['chart_color']      ?: 'b0c4de',
			'chart_line_width' => max(1, (int) ($fields['chart_line_width'] ?? 1)),
			'point_default'    => (bool) ($fields['point_default'] ?? 1),
			'line_default'     => (bool) ($fields['line_default']  ?? 1),
			'area_default'     => (bool) ($fields['area_default']  ?? 1),
			'avg_color'        => $fields['avg_color'] ?: '666699',
			'avg_line_width'   => max(1, (int) ($fields['avg_line_width'] ?? 2)),
			'avg_point_size'   => max(1, (int) ($fields['avg_point_size'] ?? 3)),
			'avg_line_style'   => (int) ($fields['avg_line_style'] ?? 1),
		];

		$time_period = $fields['time_period'] ?? [];
		$period_from = (int) ($time_period['from_ts'] ?? strtotime('-1 hour'));
		$period_to   = (int) ($time_period['to_ts']   ?? time());

		// ローカル断面プレビュー（積層ウィジェット自身のツールバートグル）用。断面ロール側の
		// grid_columns/grid_rows とは別インスタンスの独立した設定値。
		$grid_columns = max(1, (int) ($fields['grid_columns'] ?? 3));
		$grid_rows    = max(1, (int) ($fields['grid_rows']    ?? 2));

		// アイテム設定（itemid が設定済みのもののみ）
		$items_cfg = array_values(array_filter($items_cfg, fn($i) => (int) ($i['itemid'] ?? 0) > 0));

		if (count($items_cfg) < CWidgetFieldItems::MIN_ITEMS) {
			$this->setResponse(new CControllerResponseData([
				'name'  => $widget_name,
				'error' => _orc('At least 3 items must be configured.'),
				'user'  => ['debug_mode' => $this->getDebugMode()],
			]));
			return;
		}

		// ホストグループ → サブグループ展開
		$groupids = $groupids_raw ? getSubGroups($groupids_raw) : null;

		// ホスト指定が何もなければエラー
		if (!$groupids && !$hostids && !$host_patterns) {
			$this->setResponse(new CControllerResponseData([
				'name'  => $widget_name,
				'error' => _orc('Specify at least one host or host group.'),
				'user'  => ['debug_mode' => $this->getDebugMode()],
			]));
			return;
		}

		$host_base = ['output' => ['hostid', 'name'], 'monitored_hosts' => true];
		$hosts_map = [];

		// [仕様：案B]
		// groupids は host_patterns のスコープとして機能する。
		// host_patterns が指定されている場合、groupids 単独ではホストを直接追加しない。
		// host_patterns が指定されていない場合、groupids のホストをすべて追加する。
		if ($groupids && !$host_patterns) {
			foreach (API::Host()->get($host_base + ['groupids' => $groupids]) as $h) {
				$hosts_map[(int) $h['hostid']] = $h;
			}
		}

		// 個別 hostids によるホスト取得（常に追加）
		if ($hostids) {
			foreach (API::Host()->get($host_base + ['hostids' => $hostids]) as $h) {
				$hosts_map[(int) $h['hostid']] = $h;
			}
		}

		// host_patterns によるホスト取得
		// groupids が指定されていればそのグループ内でのみ絞り込む（スコープとして機能）
		// '*' 単独はすべてのホスト（スコープ内）を意味するので name フィルターを省略する
		if ($host_patterns) {
			$pattern_params = $host_base;
			if ($groupids) {
				$pattern_params['groupids'] = $groupids;
			}
			if (!in_array('*', $host_patterns, true)) {
				$pattern_params['search']                 = ['name' => $host_patterns];
				$pattern_params['searchWildcardsEnabled'] = true;
				$pattern_params['searchByAny']            = true;
			}
			foreach (API::Host()->get($pattern_params) as $h) {
				$hosts_map[(int) $h['hostid']] = $h;
			}
		}

		if (!$hosts_map) {
			$this->setResponse(new CControllerResponseData([
				'name'  => $widget_name,
				'error' => _orc('No hosts found.'),
				'user'  => ['debug_mode' => $this->getDebugMode()],
			]));
			return;
		}

		uasort($hosts_map, fn($a, $b) => strcmp($a['name'], $b['name']));
		$hosts    = array_values($hosts_map);
		$all_hids = array_column($hosts, 'hostid');

		// 参照アイテムの名前・value_type・単位を取得
		// マッチングはアイテム名（テンプレート・ホストの所属は無視）を基準に行う
		$ref_itemids = array_column($items_cfg, 'itemid');
		$ref_items   = API::Item()->get([
			'output'  => ['itemid', 'name', 'value_type', 'units'],
			'itemids' => $ref_itemids,
		]);
		$ref_by_id = array_column($ref_items, null, 'itemid');

		// アイテム設定にマッチング用アイテム名と value_type を付加
		foreach ($items_cfg as &$ic) {
			$ref = $ref_by_id[$ic['itemid']] ?? null;
			$ic['item_name']  = $ref ? $ref['name']            : '';
			$ic['value_type'] = $ref ? (int) $ref['value_type'] : -1;
		}
		unset($ic);

		// 各アイテム名について全ホストのアイテムを検索（数値アイテムのみ、最新値のみ使用）。
		// 同一ホスト内でアイテム名が重複する場合はアイテムIDが若番の方を採用する
		// （itemid昇順で取得し、ホストごとに最初の1件のみ採用することで実現）。
		$name_items = [];
		foreach ($items_cfg as $ic) {
			$item_name = $ic['item_name'];
			if ($item_name === '' || isset($name_items[$item_name])) continue;

			$found = API::Item()->get([
				'output'    => ['itemid', 'hostid', 'name', 'lastvalue', 'lastclock', 'value_type'],
				'hostids'   => $all_hids,
				'filter'    => ['name' => $item_name],
				'monitored' => true,
				'sortfield' => 'itemid',
				'sortorder' => ZBX_SORT_UP,
			]);
			foreach ($found as $fi) {
				// 数値以外のアイテムはスキップ（表示しない）
				$vt = (int) $fi['value_type'];
				if ($vt !== ITEM_VALUE_TYPE_FLOAT && $vt !== ITEM_VALUE_TYPE_UINT64) continue;

				$hid = (int) $fi['hostid'];
				if (isset($name_items[$item_name][$hid])) continue;
				$name_items[$item_name][$hid] = $fi;
			}
		}

		// ホストごとのチャートデータ構築（最新値のみ）
		// 併せて、集団時間平均の算定に使う itemid ⇔ (hostid, インデックス) の対応表を構築する
		$chart_hosts          = [];
		$time_avg_itemid_grid = [];  // [hostid][idx] => itemid
		$time_avg_float_ids   = [];
		$time_avg_uint_ids    = [];

		foreach ($hosts as $host) {
			$hid             = (int) $host['hostid'];
			$values          = [];
			$clocks          = [];
			$no_data_indices = [];  // データなし / 非数値アイテムのインデックス

			foreach ($items_cfg as $idx => $ic) {
				$item_name = $ic['item_name'];
				$fi        = $name_items[$item_name][$hid] ?? null;

				if ($fi === null || $item_name === '') {
					$values[]          = 0.0;
					$clocks[]          = 0;
					$no_data_indices[] = $idx;
					continue;
				}

				$clock    = (int) ($fi['lastclock'] ?? 0);
				$values[] = $clock ? round((float) $fi['lastvalue'], 4) : 0.0;
				$clocks[] = $clock;
				if (!$clock) $no_data_indices[] = $idx;

				$itemid = (int) $fi['itemid'];
				$time_avg_itemid_grid[$hid][$idx] = $itemid;
				if ((int) $fi['value_type'] === ITEM_VALUE_TYPE_FLOAT) {
					$time_avg_float_ids[] = $itemid;
				}
				else {
					$time_avg_uint_ids[] = $itemid;
				}
			}

			$chart_hosts[] = [
				'hostid'          => $hid,
				'name'            => $host['name'],
				'values'          => $values,
				'clocks'          => $clocks,
				'no_data_indices' => $no_data_indices,
			];
		}

		// 集団時間平均（ホストごとの期間平均を算出し、ホスト間で単純平均する）用データを取得。
		// 2時間未満の期間はヒストリから、2時間以上はトレンド（num で重み付け）から算出する。
		// データが1件も取得できないホスト・アイテムの期間平均は0として扱う。
		$time_avg_by_itemid = [];
		$time_avg_ids       = array_merge($time_avg_float_ids, $time_avg_uint_ids);

		if ($time_avg_ids) {
			if (($period_to - $period_from) < 2 * SEC_PER_HOUR) {
				foreach ([ITEM_VALUE_TYPE_FLOAT => $time_avg_float_ids, ITEM_VALUE_TYPE_UINT64 => $time_avg_uint_ids] as $vtype => $ids) {
					if (!$ids) continue;

					$sum = [];
					$cnt = [];
					foreach (API::History()->get([
						'output'    => ['itemid', 'value'],
						'itemids'   => $ids,
						'history'   => $vtype,
						'time_from' => $period_from,
						'time_till' => $period_to,
					]) as $row) {
						$iid        = (int) $row['itemid'];
						$sum[$iid]  = ($sum[$iid] ?? 0.0) + (float) $row['value'];
						$cnt[$iid]  = ($cnt[$iid] ?? 0) + 1;
					}
					foreach ($ids as $iid) {
						$time_avg_by_itemid[$iid] = ($cnt[$iid] ?? 0) > 0 ? $sum[$iid] / $cnt[$iid] : 0.0;
					}
				}
			}
			else {
				$sum    = [];
				$numsum = [];
				foreach (API::Trend()->get([
					'output'    => ['itemid', 'num', 'value_avg'],
					'itemids'   => $time_avg_ids,
					'time_from' => $period_from,
					'time_till' => $period_to,
				]) as $row) {
					$iid           = (int) $row['itemid'];
					$num           = (int) $row['num'];
					$sum[$iid]     = ($sum[$iid] ?? 0.0) + (float) $row['value_avg'] * $num;
					$numsum[$iid]  = ($numsum[$iid] ?? 0) + $num;
				}
				foreach ($time_avg_ids as $iid) {
					$time_avg_by_itemid[$iid] = ($numsum[$iid] ?? 0) > 0 ? $sum[$iid] / $numsum[$iid] : 0.0;
				}
			}
		}

		// ホストごとの time_avg_values 配列（values と同じ並び）を chart_hosts に付加する
		foreach ($chart_hosts as &$ch) {
			$hid             = $ch['hostid'];
			$time_avg_values = [];
			foreach ($items_cfg as $idx => $ic) {
				$iid                = $time_avg_itemid_grid[$hid][$idx] ?? null;
				$time_avg_values[]  = $iid !== null ? round($time_avg_by_itemid[$iid] ?? 0.0, 4) : 0.0;
			}
			$ch['time_avg_values'] = $time_avg_values;
		}
		unset($ch);

		// アイテム表示定義（単位を参照アイテムから取得）
		$indicators = [];
		foreach ($items_cfg as $ic) {
			$ref = $ref_by_id[$ic['itemid']] ?? null;
			$indicators[] = [
				'label'   => $ic['label'] ?: ($ic['name'] ?: $ic['item_name']),
				'max_val' => (float) ($ic['max_val'] ?: 100),
				'units'   => $ref ? (string) $ref['units'] : '',
			];
		}

		$this->setResponse(new CControllerResponseData([
			'name'       => $widget_name,
			'chart_data' => [
				'role'         => 'stacked',
				'hosts'        => $chart_hosts,
				'indicators'   => $indicators,
				'period_from'  => $period_from,
				'period_to'    => $period_to,
				'total'        => count($chart_hosts),
				'style'        => $style,
				'grid_columns' => $grid_columns,
				'grid_rows'    => $grid_rows,
			],
			'user' => ['debug_mode' => $this->getDebugMode()],
		]));
	}
}
