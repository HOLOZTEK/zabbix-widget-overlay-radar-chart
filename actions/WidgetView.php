<?php declare(strict_types = 0);

namespace Modules\HoloztekOverlayRadarChart\Actions;

use API;
use CControllerDashboardWidgetView;
use CControllerResponseData;

use Modules\HoloztekOverlayRadarChart\Includes\CWidgetFieldItems;
use Modules\HoloztekOverlayRadarChart\Includes\WidgetForm;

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

		$data_source = (int) ($fields['data_source'] ?? WidgetForm::DATA_SOURCE_FIXED);

		if ($data_source === WidgetForm::DATA_SOURCE_METRIC_NAVIGATOR) {
			$this->doActionMetricNavigator($fields, $widget_name);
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
				'error' => _holoztek_orc('Select a source (Stacked) widget.'),
				'user'  => ['debug_mode' => $this->getDebugMode()],
			]));
			return;
		}

		if (!is_array($source) || !array_key_exists('hosts', $source)) {
			$this->setResponse(new CControllerResponseData([
				'name'  => $widget_name,
				'error' => _holoztek_orc('Waiting for data from the source widget.'),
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
			// 既存設定に値がない場合は新しい既定色（薄いグレー）
			'nodata_label_color' => (string) ($fields['nodata_label_color'] ?? WidgetForm::DEFAULT_NODATA_LABEL_COLOR),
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
				'error' => _holoztek_orc('At least 3 items must be configured.'),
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
				'error' => _holoztek_orc('Specify at least one host or host group.'),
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
				'error' => _holoztek_orc('No hosts found.'),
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

		// Host表示条件（Minimum available metrics per host、第5フェーズ追加改善指示書）。
		// 有効Metric数が設定値未満のHostは描画対象から除外する。Metric Navigator Selection
		// 自体・ブロードキャストは変更しない（あくまで本ウィジェットの描画条件）。
		$min_available_metrics = max(1, min(CWidgetFieldItems::MAX_ITEMS, (int) ($fields['min_available_metrics'] ?? 1)));
		$chart_hosts = $this->filterByAvailableMetrics($chart_hosts, count($items_cfg), $min_available_metrics);

		if (!$chart_hosts) {
			$this->respondError($widget_name, _holoztek_orc('No hosts have enough available metrics to display.'));
			return;
		}

		// 集団時間平均（ホストごとの期間平均を算出し、ホスト間で単純平均する）用データを取得。
		// v0.4.0 で Metric Navigator モードと共有するため fetchTimeAverages() へ抽出（ロジック自体は
		// 従来のまま。固定アイテムモードの挙動は変更しない）。
		$limit_hit          = false;
		$time_avg_by_itemid = $this->fetchTimeAverages(
			[ITEM_VALUE_TYPE_FLOAT => $time_avg_float_ids, ITEM_VALUE_TYPE_UINT64 => $time_avg_uint_ids],
			$period_from, $period_to, $this->histLimit($fields), $limit_hit
		);

		// ホストごとの time_avg_values 配列（values と同じ並び）を chart_hosts に付加する
		foreach ($chart_hosts as &$ch) {
			$hid             = $ch['hostid'];
			$time_avg_values = [];
			foreach ($items_cfg as $idx => $ic) {
				$iid                = $time_avg_itemid_grid[$hid][$idx] ?? null;
				$avg                = $iid !== null ? ($time_avg_by_itemid[$iid] ?? null) : null;
				$time_avg_values[]  = $avg !== null ? round($avg, 4) : null;
			}
			$ch['time_avg_values'] = $time_avg_values;
		}
		unset($ch);

		// アイテム表示定義（単位を参照アイテムから取得）
		$indicators = [];
		foreach ($items_cfg as $ic) {
			$ref = $ref_by_id[$ic['itemid']] ?? null;
			[$min_val, $max_val] = self::axisRange($ic['min_val'] ?? '', $ic['max_val'] ?? '');
			$indicators[] = [
				'label'     => $ic['label'] ?: ($ic['name'] ?: $ic['item_name']),
				'min_val'   => $min_val,
				'max_val'   => $max_val,
				'direction' => (int) ($ic['direction'] ?? CWidgetFieldItems::DIR_NORMAL),
				'units'     => $ref ? (string) $ref['units'] : '',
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
				'warnings'     => $this->buildWarnings($fields, $limit_hit, count($chart_hosts), count($indicators)),
			],
			'user' => ['debug_mode' => $this->getDebugMode()],
		]));
	}

	// Metric Navigator データソース: mn_selection スナップショットで「対象ホスト × Metric」の
	// 組み合わせと itemid が確定済みのため、Overlay Radar Chart 側では item.get 等の再探索を
	// 一切行わない（zabbix-widget-overlay-linechart 第3フェーズと同じ方針）。payload の itemid を
	// そのまま使って最新値を取得し、既存の積層（Stacked）集団時間平均ロジックを共有ヘルパー
	// （fetchTimeAverages）経由で再利用する。
	//
	// 軸数下限: レーダーとして意味のある描画のため、既存Fixed itemsと同じ最低3軸
	// （CWidgetFieldItems::MIN_ITEMS）を維持する。Metric Navigator 側の選択数そのものには
	// 制限を設けず、3未満の間は専用メッセージを表示して待機し、3以上になれば自動的に
	// 通常描画へ復帰する（第4フェーズ指示書 質問4 回答のユーザー確認済み仕様）。
	//
	// 軸スケール（max_val）: 固定アイテムモードは従来どおり管理者設定の max_val を使用し、
	// 挙動は変更しない。Metric Navigator モードには軸ごとの管理者設定が無いため、現在の
	// 描画セッションで取得できた当該Metricの全ホストの値（欠損を除く）の最大値を自動算出する。
	// 過度な補正（headroom等）は行わず、0以下・値なしのときのみ安全なフォールバック（100）を使う
	// （第4フェーズ指示書 質問2 回答のユーザー確認済み仕様）。
	//
	// min_val / direction（軸方向反転）は v0.4.4 で zabbix-widget-radar-chart から固定アイテム
	// モードへ移植したが、Metric Navigator モードには軸ごとの管理者設定が無いため常に
	// 最小値 0・通常方向とする。agg_func（集計方法選択）は本ウィジェットには無い。
	private function doActionMetricNavigator(array $fields, string $widget_name): void {
		$mn = $fields['mn_source'] ?? null;

		if (empty($mn)) {
			$this->respondError($widget_name, _holoztek_orc('Select a Metric Navigator widget.'));
			return;
		}

		if (!is_array($mn) || !array_key_exists('metrics', $mn)) {
			$this->respondError($widget_name, _holoztek_orc('Waiting for a selection from Metric Navigator.'));
			return;
		}

		$state   = (string) ($mn['state'] ?? '');
		$metrics = array_values(array_filter((array) ($mn['metrics'] ?? []), 'is_array'));

		if ($state === 'error') {
			$this->respondError($widget_name, _holoztek_orc('Metric Navigator reported an error state.'));
			return;
		}

		if ($state !== 'ready' || !$metrics) {
			$this->respondError($widget_name, _holoztek_orc('No metrics selected in Metric Navigator.'));
			return;
		}

		if (count($metrics) < CWidgetFieldItems::MIN_ITEMS) {
			$this->respondError($widget_name, _holoztek_orc('Radar chart requires at least 3 metrics.'));
			return;
		}

		// hostid -> 表示名。payload の hosts[] は Metric Navigator が付与する追加フィールド
		// （broadcast schema v1）。無ければ hostid をそのままラベルにする。
		$host_names = [];
		foreach ((array) ($mn['hosts'] ?? []) as $h) {
			if (!is_array($h)) {
				continue;
			}
			$hid = (string) ($h['hostid'] ?? '');
			if ($hid !== '') {
				$host_names[$hid] = (string) ($h['name'] ?? '') !== '' ? (string) $h['name'] : $hid;
			}
		}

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
			// 既存設定に値がない場合は新しい既定色（薄いグレー）
			'nodata_label_color' => (string) ($fields['nodata_label_color'] ?? WidgetForm::DEFAULT_NODATA_LABEL_COLOR),
		];

		$time_period = $fields['time_period'] ?? [];
		$period_from = (int) ($time_period['from_ts'] ?? strtotime('-1 hour'));
		$period_to   = (int) ($time_period['to_ts']   ?? time());

		// ローカル断面プレビュー用（積層ウィジェット自身のツールバートグル）。断面ロール側の
		// grid_columns/grid_rows とは別インスタンスの独立した設定値。
		$grid_columns = max(1, (int) ($fields['grid_columns'] ?? 3));
		$grid_rows    = max(1, (int) ($fields['grid_rows']    ?? 2));

		// indicators は metrics[] と 1:1・同順（軸順の安定性）。セル (hostid, metric index) →
		// itemid を targets[] からそのまま拾う（キー再解決なし）。行（ホスト）順は payload hosts[]
		// を優先し、targets[] に現れた順で補完する（安定順）。
		$indicators   = [];
		$cell         = [];
		$item_vtype   = [];
		$target_order = [];
		$seen_target  = [];

		foreach ($metrics as $m_idx => $metric) {
			// min_val / direction は軸ごとの管理者設定が無いため常に 0 / 通常（max_val は後段で自動算出）。
			$indicators[] = [
				'label'     => (string) ($metric['name'] ?? '') !== ''
					? (string) $metric['name']
					: (string) ($metric['key'] ?? ''),
				'units'     => (string) ($metric['units'] ?? ''),
				'min_val'   => 0.0,
				'direction' => CWidgetFieldItems::DIR_NORMAL,
			];

			$vt = (int) ($metric['value_type'] ?? ITEM_VALUE_TYPE_FLOAT);

			foreach ((array) ($metric['targets'] ?? []) as $t) {
				if (!is_array($t)) {
					continue;
				}
				$hid    = (string) ($t['hostid'] ?? '');
				$itemid = (int) ($t['itemid'] ?? 0);
				if ($hid === '' || $itemid <= 0) {
					continue;
				}

				$cell[$hid][$m_idx]  = $itemid;
				$item_vtype[$itemid] = $vt;

				if (!isset($seen_target[$hid])) {
					$seen_target[$hid] = true;
					$target_order[]    = $hid;
				}
			}
		}

		if (!$cell) {
			$this->respondError($widget_name, _holoztek_orc('No metrics selected in Metric Navigator.'));
			return;
		}

		$ordered_hids = [];
		$row_seen     = [];
		foreach (array_merge(array_keys($host_names), $target_order) as $hid) {
			$hid = (string) $hid;
			if (!isset($row_seen[$hid]) && isset($cell[$hid])) {
				$row_seen[$hid] = true;
				$ordered_hids[] = $hid;
			}
		}

		// 全 itemid（重複排除）を最新値取得用にまとめる（API問い合わせを可能な限りまとめる）。
		$all_itemids = array_values(array_unique(array_map('intval', array_keys($item_vtype))));

		$latest_by_itemid = [];
		if ($all_itemids) {
			foreach (API::Item()->get([
				'output'  => ['itemid', 'lastvalue', 'lastclock'],
				'itemids' => $all_itemids,
			]) as $row) {
				$latest_by_itemid[(int) $row['itemid']] = $row;
			}
		}

		// ホストごとのチャートデータ構築（最新値のみ、既存Fixed itemsと同じ形状）。
		$chart_hosts = [];
		foreach ($ordered_hids as $hid) {
			$values          = [];
			$clocks          = [];
			$no_data_indices = [];

			foreach ($indicators as $idx => $ind) {
				$iid = $cell[$hid][$idx] ?? null;
				$li  = $iid !== null ? ($latest_by_itemid[$iid] ?? null) : null;

				if ($li === null) {
					$values[]          = 0.0;
					$clocks[]          = 0;
					$no_data_indices[] = $idx;
					continue;
				}

				$clock    = (int) ($li['lastclock'] ?? 0);
				$values[] = $clock ? round((float) $li['lastvalue'], 4) : 0.0;
				$clocks[] = $clock;
				if (!$clock) {
					$no_data_indices[] = $idx;
				}
			}

			$chart_hosts[] = [
				'hostid'          => (int) $hid,
				'name'            => $host_names[$hid] ?? $hid,
				'values'          => $values,
				'clocks'          => $clocks,
				'no_data_indices' => $no_data_indices,
			];
		}

		// Host表示条件（Minimum available metrics per host、第5フェーズ追加改善指示書）。
		// 有効Metric数が設定値未満のHostは描画対象から除外する。Metric Navigator Selection
		// 自体・mn_selectionブロードキャストは変更しない（あくまで本ウィジェットの描画条件）。
		// 表示対象Host確定後に軸上限（Dynamic Axis Scale）を算出するため、以下の
		// max_val 自動算出ループより前にフィルタする（除外Hostの極端な値で軸スケールが
		// 圧縮されないようにする。第5フェーズ追加改善指示書 §17）。
		$min_available_metrics = max(1, min(CWidgetFieldItems::MAX_ITEMS, (int) ($fields['min_available_metrics'] ?? 1)));
		$chart_hosts = $this->filterByAvailableMetrics($chart_hosts, count($indicators), $min_available_metrics);

		if (!$chart_hosts) {
			$this->respondError($widget_name, _holoztek_orc('No hosts have enough available metrics to display.'));
			return;
		}

		// 軸ごとの上限（max_val）を自動算出する。Fixed itemsのような管理者設定が無いため、
		// 現在の描画セッションで取得できた当該Metricの全ホストの値（欠損・null/NaN/Infinity等の
		// 非有限値を除く）の最大値（observed_max）から算出する。軸最小値は常に0固定（本フェーズは
		// 負値非対応）。単位が '%' で observed_max が100以下なら軸は100固定、100を超える場合は
		// 実データを絶対にクリップしないよう Nice Ceiling で拡張する。'%' 以外の単位は常に
		// Nice Ceiling（人が読みやすいキリのよい値への切り上げ）を使う。observed_max が0以下・
		// 有効値なしの場合のみフォールバック（%は100、それ以外は1。0が軸上限になることはない）。
		// この算出は指標（Metric）単位で全ホスト共通（ホストごとに異なる軸は使わない）。
		// Cross section側は積層側が算出したmax_valをそのままミラーするだけで独自に再計算しない
		// ため、時点（ページ）切替では軸は動かない（第4フェーズ追加改善指示書 §17,23）。
		foreach ($indicators as $idx => &$ind) {
			$max_val = null;
			foreach ($chart_hosts as $ch) {
				if (in_array($idx, $ch['no_data_indices'], true)) {
					continue;
				}
				$v = $ch['values'][$idx] ?? null;
				if ($v === null || !is_finite($v)) {
					continue;
				}
				if ($max_val === null || $v > $max_val) {
					$max_val = $v;
				}
			}
			$ind['max_val'] = $this->axisMaxFor($max_val, $ind['units'] ?? '');
		}
		unset($ind);

		// 集団時間平均（既存の平均オーバーレイ機能を維持するため、固定アイテムモードと
		// 同じ fetchTimeAverages() を共有する）。
		$time_avg_float_ids = [];
		$time_avg_uint_ids  = [];
		foreach ($item_vtype as $iid => $vt) {
			if ($vt === ITEM_VALUE_TYPE_UINT64) {
				$time_avg_uint_ids[] = $iid;
			}
			else {
				$time_avg_float_ids[] = $iid;
			}
		}

		$limit_hit          = false;
		$time_avg_by_itemid = $this->fetchTimeAverages(
			[ITEM_VALUE_TYPE_FLOAT => $time_avg_float_ids, ITEM_VALUE_TYPE_UINT64 => $time_avg_uint_ids],
			$period_from, $period_to, $this->histLimit($fields), $limit_hit
		);

		foreach ($chart_hosts as &$ch) {
			$hid             = (string) $ch['hostid'];
			$time_avg_values = [];
			foreach ($indicators as $idx => $ind) {
				$iid               = $cell[$hid][$idx] ?? null;
				$avg               = $iid !== null ? ($time_avg_by_itemid[$iid] ?? null) : null;
				$time_avg_values[] = $avg !== null ? round($avg, 4) : null;
			}
			$ch['time_avg_values'] = $time_avg_values;
		}
		unset($ch);

		// Metric Navigator側のrevisionはクライアント側（class.widget.js）で古い非同期応答の
		// 破棄判定に使う。数値化できる場合のみ付与する。
		$revision = $mn['revision'] ?? null;

		$chart_data = [
			'role'         => 'stacked',
			'hosts'        => $chart_hosts,
			'indicators'   => $indicators,
			'period_from'  => $period_from,
			'period_to'    => $period_to,
			'total'        => count($chart_hosts),
			'style'        => $style,
			'grid_columns' => $grid_columns,
			'grid_rows'    => $grid_rows,
			'warnings'     => $this->buildWarnings($fields, $limit_hit, count($chart_hosts), count($indicators)),
		];

		if (is_int($revision) || (is_string($revision) && $revision !== '' && ctype_digit($revision))) {
			$chart_data['revision'] = (int) $revision;
		}

		$this->setResponse(new CControllerResponseData([
			'name'       => $widget_name,
			'chart_data' => $chart_data,
			'user'       => ['debug_mode' => $this->getDebugMode()],
		]));
	}

	// 集団時間平均（2時間未満＝ヒストリ）で 1 回の History.get が取得する最大行数
	// （zabbix-widget-radar-chart の Data limits と同じ範囲・既定値）。
	private function histLimit(array $fields): int {
		return max(1000, (int) ($fields['hist_limit'] ?? 50000));
	}

	// 固定アイテムの軸範囲（min, max）を返す。未設定・空文字のみ既定値（0 / 100）とし、
	// 数値の 0 はそのまま使う（"0" は PHP では偽になるため ?: で既定値にしない）。
	// 保存時検証を通っていない不正な範囲（非有限値・min >= max）は描画データを壊さないよう既定値にする。
	private static function axisRange($min_val, $max_val): array {
		$min_val = trim((string) $min_val);
		$max_val = trim((string) $max_val);

		if ($min_val === '') {
			$min_val = '0';
		}
		if ($max_val === '') {
			$max_val = '100';
		}

		if (CWidgetFieldItems::getRangeError($min_val, $max_val) !== null) {
			return [0.0, 100.0];
		}

		return [(float) $min_val, (float) $max_val];
	}

	// 描画上の注意をチャート上部に表示するための警告文言を組み立てる。
	// 最新値はアイテム名（固定アイテム）または payload の itemid（Metric Navigator）ごとに
	// まとめて取得するため API 呼び出し回数はホスト数に比例しないが、描画するポリゴン・
	// 頂点数は「ホスト数 × 軸数」に比例するため、その件数を閾値と比較する。
	private function buildWarnings(array $fields, bool $limit_hit, int $host_count, int $axis_count): array {
		$warnings = [];

		if ($limit_hit) {
			$warnings[] = _holoztek_orc('History data limit reached. Aggregated values may be incomplete.');
		}

		$latest_warn_threshold = max(10, (int) ($fields['latest_warn_threshold'] ?? 500));
		if ($host_count * $axis_count >= $latest_warn_threshold) {
			$warnings[] = _holoztek_orc('Large number of target hosts. Dashboard rendering may be slow; narrow the host selection.');
		}

		return $warnings;
	}

	private function respondError(string $widget_name, string $message): void {
		$this->setResponse(new CControllerResponseData([
			'name'  => $widget_name,
			'error' => $message,
			'user'  => ['debug_mode' => $this->getDebugMode()],
		]));
	}

	// Host表示条件（Minimum available metrics per host）。$chart_hosts の各要素が持つ
	// no_data_indices は「target/itemが存在しない」「No data（lastclock未設定）」を
	// 既に表しており、欠損補正（0埋め等）より前の状態を反映している（$values 自体は
	// 欠損補正後の値のため判定には使わない）。有効Metric数 = 総軸数 - no_data_indices数。
	// Fixed items / Metric Navigator 両モードから共有する（第5フェーズ追加改善指示書 §6-9）。
	private function filterByAvailableMetrics(array $chart_hosts, int $total_items, int $min_available_metrics): array {
		return array_values(array_filter($chart_hosts, function (array $ch) use ($total_items, $min_available_metrics) {
			$available = $total_items - count($ch['no_data_indices'] ?? []);
			return $available >= $min_available_metrics;
		}));
	}

	// Metric Navigator モード専用の動的軸上限（Dynamic Axis Max）。'%' 単位のみ100固定という
	// 特例を持ち、それ以外は常に Nice Ceiling へ委ねる。observed_max は呼び出し側で
	// null/NaN/Infinity 等の非有限値を除外済みの最大値（有効値が1件もなければ null）。
	// ECharts本体・同梱のecharts.min.js・同系ウィジェット（radar-chart-configurable-limits /
	// overlay-linechart）のいずれにも再利用できるNiceスケール算出処理が存在しなかったため
	// （調査済み・overlay-linechartはECharts標準のvalueAxis自動nice化に頼っておりmin/maxを
	// 明示しないため専用helperを持たない）、本ウィジェット内に小さなhelperとして新規実装する
	// （ユーザー指示：既存流用を優先・無ければクロ側で簡潔なhelperを実装、の方針に基づく）。
	private function axisMaxFor(?float $observed_max, string $units): float {
		$is_percent = trim($units) === '%';

		// 呼び出し側（doActionMetricNavigator）のループで is_finite() 済みの値のみを候補にして
		// いるため観測上NaN/Infinityがここへ渡ることはないが、念のためここでも除外する。
		if ($observed_max !== null && !is_finite($observed_max)) {
			$observed_max = null;
		}

		if ($observed_max === null || $observed_max <= 0) {
			return $is_percent ? 100.0 : 1.0;
		}

		if ($is_percent && $observed_max <= 100.0) {
			return 100.0;
		}

		return $this->niceCeil($observed_max);
	}

	// Nice Ceiling: observed_max 以上・かつ過度に大きくない、人が読みやすいキリのよい値への
	// 切り上げ。同じ入力には常に同じ結果を返す（決定的）。1桁目の仮数部を [1, 1.5, 2, 3, 4, 5,
	// 7, 10] の刻みへ切り上げてから元の桁（10のべき乗）へ戻す方式（8.7→10 / 47→50 / 66→70程度 /
	// 289→300程度 / 1730→2000程度、の5例で検証済み）。floor(log10())の浮動小数点誤差で桁が
	// 1つずれても、仮数部が1.0側/10.0側どちらの境界に寄っても最終結果は変わらない
	// （桁と仮数部が逆方向にスケールするため）ため、追加の桁補正は不要。
	private const NICE_STEPS = [1.0, 1.5, 2.0, 3.0, 4.0, 5.0, 7.0, 10.0];

	private function niceCeil(float $v): float {
		if ($v <= 0) {
			return 1.0;
		}

		$exp = floor(log10($v));
		$pow = 10 ** $exp;
		$fraction = $v / $pow;

		foreach (self::NICE_STEPS as $step) {
			if ($fraction <= $step + 1e-9) {
				$result = $step * $pow;
				// 実データを絶対にクリップしない、という制約の最終防衛（理論上は到達しない）。
				return ($result >= $v) ? $result : 10.0 * $pow;
			}
		}

		return 10.0 * $pow;
	}

	// value_type 別の itemid 集合について集団時間平均（ホストごとの期間平均をホスト間で単純平均する
	// 元データ）を算出し、itemid => 平均値 を返す。2時間未満はヒストリから、2時間以上はトレンド
	// （num で重み付け）から算出する。期間内にデータが1件も取得できないitemidは null（欠測）とし、
	// クライアント側の集団時間平均の母数から除外する（1.0.0 で 0 扱いから変更）。
	// トレンドは1時間単位で集計されるため、集計前の現在時刻を含む1時間の値は2時間以上の期間では含まれない。
	// 固定アイテムモードと Metric Navigator モードで共有する（v0.4.0で抽出）。
	// ヒストリ取得は value_type ごとに最大 $hist_limit 行とし、上限に達したら $limit_hit を立てる
	// （その場合の平均は取得できた範囲のみから算出される）。
	private function fetchTimeAverages(array $ids_by_vtype, int $period_from, int $period_to, int $hist_limit,
			bool &$limit_hit): array {
		$time_avg_by_itemid = [];
		$time_avg_ids       = array_merge(...array_values($ids_by_vtype));

		if (!$time_avg_ids) {
			return [];
		}

		if (($period_to - $period_from) < 2 * SEC_PER_HOUR) {
			foreach ($ids_by_vtype as $vtype => $ids) {
				if (!$ids) {
					continue;
				}

				$history = API::History()->get([
					'output'    => ['itemid', 'value'],
					'itemids'   => $ids,
					'history'   => $vtype,
					'time_from' => $period_from,
					'time_till' => $period_to,
					'limit'     => $hist_limit,
				]);
				if (count($history) >= $hist_limit) {
					$limit_hit = true;
				}

				$sum = [];
				$cnt = [];
				foreach ($history as $row) {
					$iid       = (int) $row['itemid'];
					$sum[$iid] = ($sum[$iid] ?? 0.0) + (float) $row['value'];
					$cnt[$iid] = ($cnt[$iid] ?? 0) + 1;
				}
				foreach ($ids as $iid) {
					$time_avg_by_itemid[$iid] = ($cnt[$iid] ?? 0) > 0 ? $sum[$iid] / $cnt[$iid] : null;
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
				$iid          = (int) $row['itemid'];
				$num          = (int) $row['num'];
				$sum[$iid]    = ($sum[$iid] ?? 0.0) + (float) $row['value_avg'] * $num;
				$numsum[$iid] = ($numsum[$iid] ?? 0) + $num;
			}
			foreach ($time_avg_ids as $iid) {
				$time_avg_by_itemid[$iid] = ($numsum[$iid] ?? 0) > 0 ? $sum[$iid] / $numsum[$iid] : null;
			}
		}

		return $time_avg_by_itemid;
	}
}
