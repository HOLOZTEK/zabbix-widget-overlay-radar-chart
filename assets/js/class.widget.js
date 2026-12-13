'use strict';

class CWidgetHoloztekOverlayRadarChart extends CWidget {

	static #PALETTE = [
		'#5470c6', '#91cc75', '#fac858', '#ee6666', '#73c0de',
		'#3ba272', '#fc8452', '#9a60b4', '#ea7ccc', '#37a2da',
		'#ffb980', '#e78ac3',
	];

	static #LEGEND_MIN_ROWS = 1;
	static #LEGEND_MAX_ROWS = 5;

	static #AVG_HOST_ID = '__avg__';  // 平均値ポリゴンの疑似ホストID（凡例には出さない）

	// 値がない軸のラベル色の既定値（v0.4.7。旧版の積層からのスナップショット等、色が届かない場合に使う）
	static #NODATA_LABEL_COLOR = '9E9E9E';

	// 軸ラベルの文字サイズ・行の高さ・軸とラベルの間隔（断面カードの余白計算と描画で共用）
	static #AXIS_FONT_SIZE   = 10;
	static #AXIS_LINE_HEIGHT = 12;
	static #AXIS_NAME_GAP    = 4;
	static #AXIS_WRAP_CHARS  = 8;

	// 断面カードの下端に確保する軸ラベルの行数（真上・真下の軸ラベルはこの行数までに折り返し、超える分は「…」）
	static #CARD_BOTTOM_LABEL_LINES = 3;

	#chart          = null;
	#grid_charts    = [];         // 断面（受信）ロールで生成する複数の ECharts インスタンス
	#page           = 0;          // 断面（受信）ロールのページング状態
	#data           = null;
	#hide_empty     = false;
	#hidden_hosts   = new Set();  // 凡例クリックで非表示にしたホストの hostid
	#legend_rows    = 1;
	#legend_page    = 0;
	#show_point     = true;
	#show_line      = true;
	#show_area      = true;
	#defaults_applied = false;    // point/line/area の初期値は初回描画時のみ設定値から反映する
	#avg_mode       = 'none';     // 'none' | 'population' | 'time'
	#last_revision  = null;       // Metric Navigator データソース時、古い非同期応答を破棄するための最新 revision

	onStop() {
		this.#disposeCharts();
	}

	onResize() {
		requestAnimationFrame(() => this.#render());
	}

	// コントローラーは利用者向けの文字列を 'error' キーで返すが、Zabbix 標準の
	// CWidget は 'error' を {title, messages} 形式とみなして processUpdateErrorResponse() に
	// 渡すため、文字列のままでは何も表示されず、前回のチャートと台数表示が残っていた
	// （ナビゲーターで値のないグループへ切り替えた場合など）。文字列はここで本文に表示する。
	processUpdateErrorResponse(error) {
		if (typeof error !== 'string') {
			super.processUpdateErrorResponse(error);
			return;
		}

		this._updateMessages();
		this.#showError(error);
	}

	setContents(response) {
		super.setContents(response);

		if (response.error) {
			this.#showError(response.error);
			return;
		}

		if (!response.chart_data) {
			this._body.textContent = t('No data available.');
			return;
		}

		// Metric Navigator データソース時のみ chart_data.revision が付く。選択が更新されるたびに
		// Metric Navigator 側で単調増加するため、遅れて届いた古い応答（revision が現在値より小さい）は
		// 破棄する（zabbix-widget-overlay-linechart 第3フェーズと同じ方式）。revision が無い＝
		// 固定アイテム／断面モードでは素通し。
		const revision = response.chart_data.revision;
		if (typeof revision === 'number') {
			if (this.#last_revision !== null && revision < this.#last_revision) {
				return;
			}
			this.#last_revision = revision;
		}
		else {
			// 固定アイテム／断面モードの応答には revision が無い。次に Metric Navigator
			// モードへ戻ったとき別ソースの小さい revision で取りこぼさないよう基準を戻す。
			this.#last_revision = null;
		}

		this.#data = response.chart_data;

		if (!this.#defaults_applied) {
			const style = this.#data.style ?? {};
			this.#show_point = style.point_default ?? true;
			this.#show_line  = style.line_default  ?? true;
			this.#show_area  = style.area_default  ?? true;
			this.#defaults_applied = true;
		}

		requestAnimationFrame(() => this.#render());
	}

	// 前回の描画を破棄してメッセージだけを表示する。積層は空の状態を断面へ伝え、
	// 断面に前回のホストと台数が残らないようにする。
	#showError(message) {
		this.#disposeCharts();
		this.#data = null;
		this._body.textContent = message;

		if (Number(this._fields?.role ?? 0) === 0) {
			this.broadcast({
				orc_snapshot: {role: 'stacked', hosts: [], indicators: [], avg_host: null, style: {}}
			});
		}
	}

	// ウィジェット本文の通常文字色（テーマ・閲覧者ごとに解決される）。描画のたびにこのウィジェット自身の
	// 本文要素から取得し、前のテーマや別のウィジェットの色を使い回さない。ECharts はキャンバスに描くため
	// CSS の色を継承しないので、軸名と断面のホスト名にはこの色を明示的に渡す。
	// 取得元は本文の器（this._body）だけとし、固定色を持つ軸ラベル・欠測・無効状態の要素は使わない。
	#textColor() {
		const color = this._body ? getComputedStyle(this._body).color : '';

		return color || '#555';
	}

	#disposeCharts() {
		if (this.#chart) {
			this.#chart.dispose();
			this.#chart = null;
		}
		this.#grid_charts.forEach(c => { if (c) c.dispose(); });
		this.#grid_charts = [];
	}

	// マウス座標からレーダー中心への角度で最近傍軸インデックスを特定するトラッカーを
	// 指定チャートに取り付ける（積層の単一チャート・断面の各グリッドセルの両方で共用）。
	// ECharts レーダーチャートは tooltip trigger:'item' が頂点/線の直上でのみ発火するため。
	//
	// 以前は中心座標(cx,cy)・軸角度ともに自前で推測していたが、コンテナのアスペクト比や
	// タイトル有無によって ECharts が実際に描画する中心と一致しない場合があり、軸の取り違え
	// （ツールチップの値が別の軸のものになる）が発生していた。ECharts の RadarCoordinateSystem
	// が内部で保持する実際の cx/cy と各軸の angle（radar.coordinateSystem.getIndicatorAxes()）
	// をそのまま使い、pointToData() と同じ角度規約（画面Y反転）で最近傍軸を求めることで、
	// 描画結果と完全に一致させる。
	#attachAxisTracker(chart) {
		let hovered_axis = -1;

		chart.getZr().on('mousemove', (e) => {
			const coord = chart.getModel().getComponent('radar')?.coordinateSystem;
			const axes  = coord?.getIndicatorAxes?.() ?? [];
			if (!coord || axes.length === 0) { hovered_axis = -1; return; }

			const dx = e.offsetX - coord.cx;
			const dy = e.offsetY - coord.cy;
			if (dx === 0 && dy === 0) { hovered_axis = -1; return; }

			const angle = Math.atan2(-dy, dx);
			let minDist = Infinity;
			let nearest = -1;
			axes.forEach((axis, i) => {
				let d = Math.abs(angle - axis.angle);
				if (d > Math.PI) d = 2 * Math.PI - d;
				if (d < minDist) { minDist = d; nearest = i; }
			});
			hovered_axis = nearest;
		});

		chart.getZr().on('mouseout', () => { hovered_axis = -1; });

		return () => hovered_axis;
	}

	// 断面モードのグリッドセルサイズを算出する（zabbix-widget-radar-chart の #computeCellSize を移植）。
	#computeCellSize(columns, rows) {
		const size     = this._getContentsSize();
		const warnings = this.#data.warnings?.length ? 20 : 0;
		const toolbar  = 30;
		const gap      = 4;
		const padding  = 4;
		const w = Math.max(40, Math.floor((size.width  - padding * 2 - gap * (columns - 1)) / columns));
		const h = Math.max(40, Math.floor((size.height - toolbar - warnings - padding * 2 - gap * (rows - 1)) / rows));
		return {width: w, height: h};
	}

	// role により積層（送信元）/断面（受信専用）の描画先を振り分けるエントリーポイント。
	#render() {
		if (!this.#data) return;

		if (this.#data.role === 'cross_section') {
			this.#renderReceiver();
			return;
		}

		this.#renderStacked();
	}

	// ─── 積層（Stacked）ロール ─────────────────────────────────────
	#renderStacked() {
		const {hosts, indicators} = this.#data;
		const style = this.#data.style ?? {};

		// #hide_empty が true のとき、指定アイテムが「すべて欠損」のホストを候補から除外する
		const total_items = indicators.length;
		const candidates   = this.#hide_empty
			? hosts.filter(h => (h.no_data_indices?.length ?? 0) < total_items)
			: hosts;

		// 色はホストごとに固定（凡例での表示/非表示切り替えで他ホストの色が変わらないようにする）。
		const host_color = new Map(candidates.map((h, i) =>
			[h.hostid, CWidgetHoloztekOverlayRadarChart.#PALETTE[i % CWidgetHoloztekOverlayRadarChart.#PALETTE.length]]
		));

		// 平均値ポリゴン（集団平均・集団時間平均）は凡例のホスト非表示に関わらず、
		// 常に候補ホスト全体（candidates）から算定した単一の値を使う。
		const avg_host = this.#buildAvgHost(candidates, indicators.length);

		this.#disposeCharts();
		this._body.innerHTML = '';

		this.#renderStackedOverlay(candidates, avg_host, host_color, indicators, style);

		// 断面（受信）ウィジェットへ現在の表示状態一式をそのまま伝播する。状態変化（凡例クリック・
		// 点/線/面トグル・平均モード変更・全欠損トグル・データ再取得）のたびに #render() が呼ばれる
		// ため、フック箇所はここ1箇所で全条件を満たす。
		this.#broadcastState(candidates, host_color, avg_host, indicators, style);
	}

	// 積層モードの本来の描画（単一チャート重ね合わせ＋カスタム凡例）。
	#renderStackedOverlay(candidates, avg_host, host_color, indicators, style) {
		// 実際にチャートへ描画するホスト（凡例で非表示にされていないもの）
		const chart_hosts = candidates.filter(h => !this.#hidden_hosts.has(h.hostid));
		const render_hosts = avg_host ? [...chart_hosts, avg_host] : chart_hosts;

		this._body.appendChild(this.#buildToolbar(chart_hosts.length, candidates.length));
		this.#appendWarnings();

		const chart_div = document.createElement('div');
		chart_div.className = 'orc-chart';
		this._body.appendChild(chart_div);

		this.#buildLegend(candidates, host_color);

		this.#chart = echarts.init(chart_div);

		const getAxis = this.#attachAxisTracker(this.#chart);

		this.#chart.setOption(
			this.#buildOption(render_hosts, host_color, indicators, style, getAxis)
		);
	}

	// サーバー警告（History limit 到達／対象ホスト過多）をツールバー直下に表示する。
	// 文言はサーバー側で _holoztek_orc() 済み。断面（受信）ロールには警告を伝播しない（積層側でのみ表示）。
	#appendWarnings() {
		const warnings = this.#data.warnings ?? [];
		if (!warnings.length) return;

		const warn = document.createElement('div');
		warn.className = 'orc-warning';
		warn.textContent = warnings.join('  /  ');
		this._body.appendChild(warn);
	}

	// 積層の現在の表示状態（トグル適用後の実効値）を orc_snapshot 型としてブロードキャストする。
	// 断面（受信）側は独自の表示トグルを持たないため、この実効値をそのまま #buildOption() に渡す。
	#broadcastState(candidates, host_color, avg_host, indicators, style) {
		this.broadcast({
			orc_snapshot: {
				role: 'stacked',
				hosts: candidates.map(h => ({
					hostid:          h.hostid,
					name:            h.name,
					color:           host_color.get(h.hostid),
					masked:          this.#hidden_hosts.has(h.hostid),
					values:          h.values,
					clocks:          h.clocks,
					no_data_indices: h.no_data_indices,
					time_avg_values: h.time_avg_values,
				})),
				indicators,
				avg_host,
				style: {
					line_width:       this.#show_line  ? (style.line_width       ?? 2)  : 0,
					point_size:       this.#show_point ? (style.point_size       ?? 4)  : 0,
					fill_opacity:     this.#show_area  ? (style.fill_opacity     ?? 25) : 0,
					chart_color:      style.chart_color      ?? 'b0c4de',
					chart_line_width: style.chart_line_width ?? 1,
					avg_color:        style.avg_color        ?? '666699',
					avg_line_width:   this.#show_line  ? (style.avg_line_width   ?? 2) : 0,
					avg_point_size:   this.#show_point ? (style.avg_point_size   ?? 3) : 0,
					avg_line_style:   style.avg_line_style   ?? 1,
					nodata_label_color: style.nodata_label_color ?? CWidgetHoloztekOverlayRadarChart.#NODATA_LABEL_COLOR,
				},
				period_from: this.#data.period_from,
				period_to:   this.#data.period_to,
			}
		});
	}

	// ─── 断面（Cross section・受信専用）ロール ─────────────────────
	// zabbix-widget-radar-chart と同一のグリッド・ページング仕様で、受信した各ホストごとに
	// 個別の ECharts インスタンスを生成する。積層側の凡例フィルタは適用せず全ホストを描画し、
	// masked なホストのみセルを CSS でグレーアウトする（除外はしない）。
	#renderReceiver() {
		const {hosts, indicators, avg_host, style, grid_columns, grid_rows} = this.#data;

		// 色は積層側の割り当てをそのまま使う（受信側で独自にパレットを割り当てない）。
		const host_color = new Map(hosts.map(h => [h.hostid, h.color]));

		this.#disposeCharts();
		this._body.innerHTML = '';

		const per_page = Math.max(1, grid_columns * grid_rows);
		const pages    = Math.max(1, Math.ceil(hosts.length / per_page));

		if (this.#page >= pages) this.#page = Math.max(0, pages - 1);
		if (this.#page < 0) this.#page = 0;

		const page_hosts = hosts.slice(this.#page * per_page, (this.#page + 1) * per_page);

		this._body.appendChild(
			this.#buildReceiverToolbar(hosts.filter(h => !h.masked).length, hosts.length,
				pages > 1 ? {page: this.#page, pages} : null
			)
		);

		const count    = page_hosts.length;
		const eff_cols = count <= 1 ? 1 : Math.min(count, grid_columns);
		const eff_rows = count <= 1 ? 1 : Math.ceil(count / eff_cols);

		const grid = document.createElement('div');
		grid.className = 'orc-grid';
		grid.style.gridTemplateColumns = `repeat(${eff_cols}, 1fr)`;
		grid.style.gridTemplateRows    = `repeat(${eff_rows}, 1fr)`;
		this._body.appendChild(grid);

		const cell_size = this.#computeCellSize(eff_cols, eff_rows);

		page_hosts.forEach((host) => {
			const cell = document.createElement('div');
			cell.className = 'orc-cell' + (host.masked ? ' is-masked' : '');
			grid.appendChild(cell);

			const chart_div = document.createElement('div');
			chart_div.style.cssText = 'width:100%;height:100%;';
			cell.appendChild(chart_div);

			// 実際のカード内寸（枠線の内側）で描画する。取得できない場合は計算値を使う。
			const size = cell.clientWidth > 0 && cell.clientHeight > 0
				? {width: cell.clientWidth, height: cell.clientHeight}
				: cell_size;

			const chart = echarts.init(chart_div, null, size);
			this.#grid_charts.push(chart);

			const getAxis = this.#attachAxisTracker(chart);

			// 平均値ポリゴンは全チャートに同一の値を重ねる（積層側で算定済みのものをそのまま使う）
			const cell_hosts = avg_host ? [host, avg_host] : [host];

			chart.setOption(
				this.#buildOption(cell_hosts, host_color, indicators, style, getAxis, host.name, size)
			);
		});
	}

	// 断面（受信）専用の簡略ツールバー。積層側の状態をそのまま反映するのみで、点/線/面トグル・
	// 平均オーバーレイ選択・全欠損非表示トグルなど独自の操作UIは持たない。
	#buildReceiverToolbar(shown, total, grid_paging) {
		const tb = document.createElement('div');
		tb.className = 'orc-toolbar';

		tb.appendChild(this.#buildHostCount(shown, total));

		if (grid_paging) {
			tb.appendChild(this.#buildPaging(grid_paging));
		}

		return tb;
	}

	// 表示ホスト数。全台を表示しているときは「13 ホスト」、凡例で絞ったときは「4/13 ホスト」（0台なら「0/13 ホスト」）。
	// ホバー時は「13ホスト中4ホストを表示」の形で説明する（全台表示時も同じ形式）。
	// 分母は現在の対象集合（Tree Navigator 等で切り替えた後の集合）のホスト数、分子は凡例で表示しているホスト数。
	// 断面ではページ送りに関係なく全ページを通した台数を渡す（ページ番号は別に表示する）。
	#buildHostCount(shown, total) {
		const info = document.createElement('span');
		info.className = 'orc-host-count';
		info.textContent = shown >= total
			? `${total} ${t('hosts')}`
			: `${shown}/${total} ${t('hosts')}`;
		info.title = t('%1$s of %2$s hosts shown').replace('%1$s', Math.min(shown, total)).replace('%2$s', total);

		return info;
	}

	// 候補ホスト群（candidates）から平均値ポリゴン用の疑似ホストを構築する。
	// 集団平均: 各ホストの最新値（values）を平均。
	// 集団時間平均: 各ホストの期間平均（time_avg_values、サーバー側で算出済み）を平均。
	// いずれもホスト単位で単純平均（データ件数による重み付けはしない）。
	// 1.0.0 から、軸ごとに欠測（アイテムなし・値なし。集団時間平均は期間内データなし＝null）の
	// ホストを母数から除外する。実測値 0 は有効値として含める。全ホストが欠測の軸は平均値なし
	// （no_data_indices に入れ、描画は中心・ツールチップは「値なし」）とし、全軸で平均値がなければ
	// 平均値ポリゴン自体を出さない（null を返す）。
	#buildAvgHost(candidates, n) {
		if (this.#avg_mode === 'none' || candidates.length === 0) return null;

		const population = this.#avg_mode === 'population';
		const values  = [];
		const no_data = [];
		for (let i = 0; i < n; i++) {
			let sum = 0;
			let cnt = 0;
			for (const h of candidates) {
				let v;
				if (population) {
					if ((h.no_data_indices ?? []).includes(i)) continue;
					v = h.values?.[i];
				}
				else {
					v = h.time_avg_values?.[i];
				}
				if (v === null || v === undefined || !Number.isFinite(Number(v))) continue;
				sum += Number(v);
				cnt++;
			}
			if (cnt > 0) {
				values.push(Math.round(sum / cnt * 10000) / 10000);
			}
			else {
				values.push(0);
				no_data.push(i);
			}
		}

		// 全軸で平均値がない場合は平均値ポリゴン自体を描画しない
		if (no_data.length === n) return null;

		return {
			hostid:      CWidgetHoloztekOverlayRadarChart.#AVG_HOST_ID,
			name:        population ? t('Population average') : t('Time average'),
			values,
			clocks:      values.map(() => 0),
			no_data_indices: no_data,
			is_avg:      true,
			show_period: !population,  // 集団平均は最新値ベースのため期間表示は不要
		};
	}

	// shown: 凡例で表示しているホスト数、total: 現在の対象集合（凡例に並ぶホスト）の数。
	#buildToolbar(shown, total) {
		const tb = document.createElement('div');
		tb.className = 'orc-toolbar';

		// 全欠損ホスト非表示トグルボタン
		const toggle = document.createElement('button');
		toggle.className = `btn-icon ${this.#hide_empty ? 'zi-eye-off orc-toggle-active' : 'zi-eye'}`;
		toggle.title = this.#hide_empty
			? t('All-missing hosts are hidden — click to show')
			: t('Showing all hosts — click to hide all-missing hosts');
		toggle.addEventListener('click', () => {
			this.#hide_empty = !this.#hide_empty;
			this.#render();
		});
		tb.appendChild(toggle);

		tb.appendChild(this.#buildHostCount(shown, total));

		const objects = document.createElement('div');
		objects.className = 'orc-obj-toggles';
		objects.appendChild(this.#buildObjectToggle(t('Point'), this.#show_point, (v) => { this.#show_point = v; this.#render(); }));
		objects.appendChild(this.#buildObjectToggle(t('Line'),  this.#show_line,  (v) => { this.#show_line  = v; this.#render(); }));
		objects.appendChild(this.#buildObjectToggle(t('Area'),  this.#show_area,  (v) => { this.#show_area  = v; this.#render(); }));
		tb.appendChild(objects);

		tb.appendChild(this.#buildAvgSelect());

		return tb;
	}

	// 断面（受信）ロールのグリッドページング（前へ/ページ表示/次へ）
	#buildPaging({page, pages}) {
		const paging = document.createElement('div');
		paging.className = 'orc-paging';

		const prev = document.createElement('button');
		prev.className = 'btn-icon zi-chevron-left';
		prev.title = t('Previous page');
		prev.disabled = page === 0;
		prev.addEventListener('click', () => { this.#page--; this.#render(); });

		const info = document.createElement('span');
		info.className = 'orc-paging-info';
		info.textContent = `${page + 1} / ${pages}`;

		const next = document.createElement('button');
		next.className = 'btn-icon zi-chevron-right';
		next.title = t('Next page');
		next.disabled = page >= pages - 1;
		next.addEventListener('click', () => { this.#page++; this.#render(); });

		paging.append(prev, info, next);

		return paging;
	}

	// 集団平均・集団時間平均の表示切り替えプルダウン（非表示/集団平均/時間平均）
	#buildAvgSelect() {
		const select = document.createElement('select');
		select.className = 'orc-avg-select';

		const options = [
			['none',       t('Average: hidden')],
			['population', t('Population average')],
			['time',       t('Time average')],
		];
		for (const [value, label] of options) {
			const opt = document.createElement('option');
			opt.value       = value;
			opt.textContent = label;
			opt.selected    = value === this.#avg_mode;
			select.appendChild(opt);
		}

		select.addEventListener('change', () => {
			this.#avg_mode = select.value;
			this.#render();
		});

		return select;
	}

	#buildObjectToggle(label, checked, on_change) {
		const wrap = document.createElement('label');
		wrap.className = 'orc-obj-toggle';

		const cb = document.createElement('input');
		cb.type    = 'checkbox';
		cb.checked = checked;
		cb.addEventListener('change', () => on_change(cb.checked));

		wrap.appendChild(cb);
		wrap.appendChild(document.createTextNode(label));

		return wrap;
	}

	// 凡例を構築して this._body に追加する。
	// 行/ページ判定は実際に描画されたチップの offsetTop を計測して行うため、
	// 骨組みを先にドキュメントへ接続してからチップを追加・計測する（未接続DOMはoffsetTopが常に0になる）。
	#buildLegend(candidates, host_color) {
		const container = document.createElement('div');
		container.className = 'orc-legend';

		// ページング行（前へ/ページ数/次へ/リセット）— 内容に応じて後で表示/非表示を決める
		const paging = document.createElement('div');
		paging.className = 'orc-legend-paging';

		const prev = document.createElement('button');
		prev.className = 'btn-icon zi-chevron-left';
		prev.title = t('Previous page');
		prev.addEventListener('click', () => { this.#legend_page--; this.#render(); });

		const page_info = document.createElement('span');
		page_info.className = 'orc-legend-page-info';

		const next = document.createElement('button');
		next.className = 'btn-icon zi-chevron-right';
		next.title = t('Next page');
		next.addEventListener('click', () => { this.#legend_page++; this.#render(); });

		const reset = document.createElement('button');
		reset.className = 'btn-icon zi-reload';
		reset.title = t('Reset legend filter');
		reset.addEventListener('click', () => {
			this.#hidden_hosts.clear();
			this.#render();
		});

		paging.append(prev, page_info, next, reset);
		container.appendChild(paging);

		// 本体行（チップ一覧 + 行数増減ボタン列）
		const main = document.createElement('div');
		main.className = 'orc-legend-main';

		const list = document.createElement('div');
		list.className = 'orc-legend-list';
		main.appendChild(list);

		const rowbtns = document.createElement('div');
		rowbtns.className = 'orc-legend-rowbtns';

		const row_inc = document.createElement('button');
		row_inc.type = 'button';
		row_inc.className = 'orc-rowbtn orc-rowbtn-plus';
		row_inc.title = t('Show more legend rows');
		row_inc.disabled = this.#legend_rows >= CWidgetHoloztekOverlayRadarChart.#LEGEND_MAX_ROWS;
		row_inc.addEventListener('click', () => {
			this.#legend_rows = Math.min(CWidgetHoloztekOverlayRadarChart.#LEGEND_MAX_ROWS, this.#legend_rows + 1);
			this.#legend_page = 0;
			this.#render();
		});
		rowbtns.appendChild(row_inc);

		const row_dec = document.createElement('button');
		row_dec.type = 'button';
		row_dec.className = 'orc-rowbtn orc-rowbtn-minus';
		row_dec.title = t('Show fewer legend rows');
		row_dec.addEventListener('click', () => {
			this.#legend_rows = Math.max(CWidgetHoloztekOverlayRadarChart.#LEGEND_MIN_ROWS, this.#legend_rows - 1);
			this.#legend_page = 0;
			this.#render();
		});
		// 減らすボタンは2行以上の時だけ表示（1行の状態では増やすボタンのみ）
		if (this.#legend_rows >= 2) {
			rowbtns.appendChild(row_dec);
			rowbtns.classList.add('has-minus');
		}

		main.appendChild(rowbtns);
		container.appendChild(main);

		// ここで初めてドキュメントに接続する。以降の offsetTop 計測が正しく機能する。
		this._body.appendChild(container);

		if (candidates.length === 0) {
			paging.style.display = 'none';
			return;
		}

		const chips = candidates.map((host) => {
			const chip = document.createElement('button');
			chip.type = 'button';
			chip.className = 'orc-legend-chip' + (this.#hidden_hosts.has(host.hostid) ? ' is-hidden' : '');
			chip.title = host.name;

			const swatch = document.createElement('span');
			swatch.className = 'orc-legend-swatch';
			swatch.style.backgroundColor = host_color.get(host.hostid);
			chip.appendChild(swatch);

			chip.appendChild(document.createTextNode(host.name));

			chip.addEventListener('click', () => {
				if (this.#hidden_hosts.has(host.hostid)) {
					this.#hidden_hosts.delete(host.hostid);
				}
				else {
					this.#hidden_hosts.add(host.hostid);
				}
				this.#render();
			});

			list.appendChild(chip);
			return chip;
		});

		// list は既にドキュメントに接続済みなので、ここでの offsetTop 計測は実レイアウトを反映する
		const tops = [];
		const row_of = chips.map((chip) => {
			const top = chip.offsetTop;
			let row = tops.indexOf(top);
			if (row === -1) {
				tops.push(top);
				row = tops.length - 1;
			}
			return row;
		});

		const total_rows = tops.length;
		const page_count  = Math.max(1, Math.ceil(total_rows / this.#legend_rows));
		if (this.#legend_page >= page_count) this.#legend_page = Math.max(0, page_count - 1);
		if (this.#legend_page < 0) this.#legend_page = 0;

		const row_start = this.#legend_page * this.#legend_rows;
		const row_end   = row_start + this.#legend_rows;

		chips.forEach((chip, i) => {
			chip.style.display = (row_of[i] >= row_start && row_of[i] < row_end) ? '' : 'none';
		});

		// ページング機能はページが複数ある場合のみ表示。リセットは操作の手数削減のため、
		// フィルタが有効な間はページ数に関わらず常に表示する。
		const show_pager = page_count > 1;
		const show_reset = this.#hidden_hosts.size > 0;

		prev.style.display = show_pager ? '' : 'none';
		next.style.display = show_pager ? '' : 'none';
		page_info.style.display = show_pager ? '' : 'none';
		reset.style.display = show_reset ? '' : 'none';
		paging.style.display = (show_pager || show_reset) ? '' : 'none';

		page_info.textContent = `${this.#legend_page + 1} / ${page_count}`;
		prev.disabled = this.#legend_page === 0;
		next.disabled = this.#legend_page >= page_count - 1;
	}

	// HTML特殊文字をエスケープする（tooltip に埋め込む値に適用）
	static #escapeHtml(value) {
		return String(value).replace(/[&<>"']/g, ch => ({
			'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
		}[ch]));
	}

	// Unix タイムスタンプ → 'YYYY/MM/DD HH:mm:ss' 形式
	static #formatTime(unix_ts) {
		const d   = new Date(unix_ts * 1000);
		const pad = n => String(n).padStart(2, '0');
		return `${d.getFullYear()}/${pad(d.getMonth() + 1)}/${pad(d.getDate())} `
			 + `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
	}

	static #measure_ctx = null;

	static #textWidth(text) {
		if (CWidgetHoloztekOverlayRadarChart.#measure_ctx === null) {
			CWidgetHoloztekOverlayRadarChart.#measure_ctx = document.createElement('canvas').getContext('2d');
		}

		const ctx = CWidgetHoloztekOverlayRadarChart.#measure_ctx;
		if (!ctx) return text.length * CWidgetHoloztekOverlayRadarChart.#AXIS_FONT_SIZE;

		// ECharts の既定フォント（sans-serif）で測る
		ctx.font = `${CWidgetHoloztekOverlayRadarChart.#AXIS_FONT_SIZE}px sans-serif`;

		return ctx.measureText(text).width;
	}

	/**
	 * 断面カード内のレーダーの中心・半径（px）を、軸ラベルが収まるように決める。
	 * 基準は「3列×3行・6軸」の画面で、下端の軸ラベル（#CARD_BOTTOM_LABEL_LINES 行まで）が
	 * カード枠に隠れない余白を確保する。
	 * 上端は先頭軸（真上）のラベル行数＋ホスト名タイトル、左右は横向きの軸ラベルの幅を確保する。
	 */
	static #cardRadarLayout(axis_names, card, has_title) {
		const C = CWidgetHoloztekOverlayRadarChart;
		const line   = C.#AXIS_LINE_HEIGHT;
		const gap    = C.#AXIS_NAME_GAP;
		const margin = 3;
		const n = axis_names.length;

		const lines  = axis_names.map(name => name.split('\n'));
		const widths = lines.map(ls => Math.max(0, ...ls.map(l => C.#textWidth(l))));

		const title_h = has_title ? 17 : 0;
		const top     = margin + title_h + Math.min(lines[0]?.length ?? 1, C.#CARD_BOTTOM_LABEL_LINES) * line + gap;
		const bottom  = margin + C.#CARD_BOTTOM_LABEL_LINES * line + gap;

		// 先頭軸は真上、時計回りに 360/n 度ずつ並ぶ（ECharts radar の既定 startAngle 90）。
		// 横方向は各軸の頂点 x = R·sinθ にラベル幅を足した位置がカード内に収まる R を求める。
		let r_h = Infinity;
		for (let i = 0; i < n; i++) {
			const sin = Math.abs(Math.sin(2 * Math.PI * i / n));
			if (sin < 0.2) continue;
			r_h = Math.min(r_h, (card.width / 2 - margin - gap - widths[i]) / sin);
		}

		const r_v = (card.height - top - bottom) / 2;
		const radius = Math.max(8, Math.min(r_v, r_h, card.width / 2 - margin));

		return {
			radius,
			center: [card.width / 2, top + (card.height - top - bottom) / 2]
		};
	}

	/**
	 * 軸ラベルを表示幅（px）で折り返す。語の途中では折らず、1語が幅を超える場合（日本語など）は文字単位で折る。
	 * max_lines を超える分は最終行の末尾を「…」にする（null なら行数を制限しない）。
	 */
	static #wrapLabelPx(text, max_width, max_lines = null) {
		const C = CWidgetHoloztekOverlayRadarChart;
		const lines = [];
		let line = '';

		const pushChars = (word) => {
			for (const ch of word) {
				if (line !== '' && C.#textWidth(line + ch) > max_width) {
					lines.push(line);
					line = '';
				}
				line += ch;
			}
		};

		for (const word of text.split(' ')) {
			const candidate = line === '' ? word : line + ' ' + word;
			if (C.#textWidth(candidate) <= max_width) {
				line = candidate;
			}
			else if (C.#textWidth(word) <= max_width) {
				lines.push(line);
				line = word;
			}
			else {
				if (line !== '') line += ' ';
				pushChars(word);
			}
		}
		if (line !== '') lines.push(line);

		if (max_lines !== null && lines.length > max_lines) {
			let last = lines[max_lines - 1];
			while (last !== '' && C.#textWidth(last + '…') > max_width) {
				last = last.slice(0, -1);
			}
			lines.length = max_lines;
			lines[max_lines - 1] = last.trimEnd() + '…';
		}

		return lines.join('\n');
	}

	static #wrapLabel(text, maxChars) {
		if (text.length <= maxChars) return text;
		const words = text.split(' ');
		if (words.length > 1) {
			const lines = [];
			let line = '';
			for (const word of words) {
				const candidate = line ? line + ' ' + word : word;
				if (line && candidate.length > maxChars) {
					lines.push(line);
					line = word;
				} else {
					line = candidate;
				}
			}
			if (line) lines.push(line);
			return lines.join('\n');
		}
		const lines = [];
		for (let i = 0; i < text.length; i += maxChars) {
			lines.push(text.substring(i, i + maxChars));
		}
		return lines.join('\n');
	}

	// title: 断面モードの各グリッドセルにホスト名タイトルを表示する場合に指定する（積層モードでは null のまま）。
	// 新規の色/サイズ設定は追加せず、文字色はウィジェット本文の文字色、サイズは固定値を使う。
	// card: 断面カードの描画サイズ（{width, height}）。指定時は軸ラベルの余白を確保してレーダーの中心・半径を決める。
	#buildOption(chart_hosts, host_color, indicators, style, getAxis, title = null, card = null) {
		const line_width       = this.#show_line  ? (style.line_width   ?? 2)         : 0;
		const point_size       = this.#show_point ? (style.point_size   ?? 4) * 2      : 0;
		const fill_opacity     = this.#show_area  ? (style.fill_opacity ?? 25) / 100   : 0;
		const chart_color      = '#' + (style.chart_color      || 'b0c4de');
		const chart_line_width = style.chart_line_width ?? 1;

		// 平均値ポリゴンのスタイルは各ホストの点/線設定とは独立して設定画面から制御する。
		// 表示/非表示は既存の Point/Line トグルに引き続き連動させる。
		const avg_color      = '#' + (style.avg_color || '666699');
		const avg_line_width = this.#show_line  ? (style.avg_line_width ?? 2)     : 0;
		const avg_point_size = this.#show_point ? (style.avg_point_size ?? 3) * 2 : 0;
		const avg_line_type  = (style.avg_line_style ?? 1) === 0 ? 'solid' : 'dashed';

		const size    = this._getContentsSize();
		const tip_fs  = Math.max(10, Math.min(13, Math.floor((size.width ?? 200) / 30)));
		const time_fs = Math.max(9, tip_fs - 1);

		const {period_from, period_to} = this.#data;

		// 通常の軸名と断面のホスト名はウィジェット本文の文字色に追従させる（欠測軸は設定色のまま）
		const text_color = this.#textColor();

		// ─── チャート描画位置の正規化（zabbix-widget-radar-chart v1.0.7 と同じ方式）───
		// 各軸を (value - min) / (max - min) で 0.0〜1.0 に正規化し、範囲外は 0/1 にクリップする。
		// direction=1（反転）の軸は 1 - n として「min→外周 / max→中心」に描画する。
		// 変換するのは描画位置だけで、ツールチップの値・単位・時刻は host.values（実値）を使う。
		// データなしの軸は方向に関わらず中心(0)。min_val/direction を持たない indicators
		// （旧版の積層からの断面スナップショット）は min=0・通常方向として扱う。
		const plotValues = (host) => {
			const no_data = host.no_data_indices ?? [];
			return (host.values ?? []).map((v, i) => {
				if (no_data.includes(i)) return 0;
				const ind  = indicators[i] ?? {};
				const min  = ind.min_val ?? 0;
				const max  = ind.max_val ?? 1;
				const span = max - min;
				let n = span > 0 ? (v - min) / span : 0;
				n = Math.max(0, Math.min(1, n));
				if (ind.direction === 1) n = 1 - n;
				return n;
			});
		};

		// 表示中の全ホストで値がない軸は、軸名を「値がない軸のラベル色」で表示する（平均値ポリゴンは判定対象外）。
		// 値がない＝アイテムがない、または値を取得できない（no_data_indices）。実測値 0 は有効値として通常色。
		const nodata_label_color = '#' + (style.nodata_label_color || CWidgetHoloztekOverlayRadarChart.#NODATA_LABEL_COLOR);
		const real_hosts = chart_hosts.filter(h => !h.is_avg);
		const axis_no_data = indicators.map((_, i) =>
			real_hosts.length > 0 && real_hosts.every(h => (h.no_data_indices ?? []).includes(i))
		);

		// 左右に向く軸は従来どおり8文字目安で折り返す。真上・真下の軸は横に余裕があるため表示幅で折り返し、
		// 断面カードでは確保した行数（#CARD_BOTTOM_LABEL_LINES）を超える分を「…」で省略してカード枠で切れないようにする。
		const plot_width = card?.width ?? size.width ?? 300;
		const axis_names = indicators.map((ind, i) => {
			const label = ind.label ?? '';
			const sin = Math.abs(Math.sin(2 * Math.PI * i / indicators.length));

			if (sin >= 0.2) {
				return CWidgetHoloztekOverlayRadarChart.#wrapLabel(label, CWidgetHoloztekOverlayRadarChart.#AXIS_WRAP_CHARS);
			}

			return CWidgetHoloztekOverlayRadarChart.#wrapLabelPx(label, Math.max(60, Math.min(160, plot_width * 0.6)),
				card !== null ? CWidgetHoloztekOverlayRadarChart.#CARD_BOTTOM_LABEL_LINES : null
			);
		});

		const layout = card !== null
			? CWidgetHoloztekOverlayRadarChart.#cardRadarLayout(axis_names, card, title !== null)
			: {radius: '60%', center: title ? ['50%', '56%'] : ['50%', '50%']};

		const option = {
			backgroundColor: 'transparent',
			tooltip: {
				trigger:   'item',
				confine:   true,
				padding:   [6, 8],
				textStyle: {fontSize: tip_fs},
				formatter: (params) => {
					const host = chart_hosts[params.dataIndex];
					const i    = getAxis?.() ?? -1;
					if (!host || i < 0 || i >= indicators.length) return '';

					const ind   = indicators[i];
					const val   = host.values?.[i] ?? 0;
					const clock = host.clocks?.[i]  ?? 0;
					// tooltip は HTML で描画されるためエスケープ必須
					const name_e = CWidgetHoloztekOverlayRadarChart.#escapeHtml(host.name);
					const unit   = CWidgetHoloztekOverlayRadarChart.#escapeHtml(ind.units ?? '');
					const val_e  = CWidgetHoloztekOverlayRadarChart.#escapeHtml(val);

					// 平均値ポリゴンで母数が0件の軸（全ホスト欠測）は数値を出さず「値なし」と表示する
					const val_str = host.is_avg && (host.no_data_indices ?? []).includes(i)
						? CWidgetHoloztekOverlayRadarChart.#escapeHtml(t('No value'))
						: (unit ? `${val_e} ${unit}` : `${val_e}`);

					let time_str = '';
					if (clock > 0) {
						time_str = CWidgetHoloztekOverlayRadarChart.#escapeHtml(CWidgetHoloztekOverlayRadarChart.#formatTime(clock));
					} else if (period_from && period_to && host.show_period !== false) {
						time_str = CWidgetHoloztekOverlayRadarChart.#escapeHtml(
							CWidgetHoloztekOverlayRadarChart.#formatTime(period_from)
							+ ' 〜 '
							+ CWidgetHoloztekOverlayRadarChart.#formatTime(period_to)
						);
					}

					const time_html = time_str
						? `<br><span style="color:#888;font-size:${time_fs}px">${time_str}</span>`
						: '';

					return `<strong>${name_e}</strong><br>${val_str}${time_html}`;
				},
			},
			radar: {
				indicator: axis_names.map((name, i) => ({
					name,
					// 実値の正規化・反転・クリップは plotValues 側で行うため、軸スケールは 0〜1 に固定する
					min:   0,
					max:   1,
					color: axis_no_data[i] ? nodata_label_color : undefined,
				})),
				radius:   layout.radius,
				center:   layout.center,
				nameGap:  CWidgetHoloztekOverlayRadarChart.#AXIS_NAME_GAP,
				axisName: {
					fontSize:   CWidgetHoloztekOverlayRadarChart.#AXIS_FONT_SIZE,
					lineHeight: CWidgetHoloztekOverlayRadarChart.#AXIS_LINE_HEIGHT,
					color:      text_color,
				},
				splitLine: {lineStyle: {color: chart_color, width: chart_line_width}},
				splitArea: {show: false},
				axisLine:  {lineStyle: {color: chart_color, width: chart_line_width}},
			},
			series: [{
				type:       'radar',
				lineStyle:  {width: line_width},
				symbolSize: point_size,
				data: chart_hosts.map((host) => {
					// 平均値ポリゴンは他ホストと区別できるよう塗りつぶしなしにする（色/線幅/点サイズ/線種は独立設定）。
					// 実データが平均の陰に埋没しないよう、z を実ホストより低く設定して背面に描画する。
					if (host.is_avg) {
						return {
							value:     plotValues(host),
							name:      host.name,
							lineStyle: {color: avg_color, width: avg_line_width, type: avg_line_type},
							itemStyle: {color: avg_color},
							areaStyle: {opacity: 0},
							symbolSize: avg_point_size,
							z: 1,
						};
					}
					const color = host_color.get(host.hostid);
					return {
						value:     plotValues(host),
						name:      host.name,
						lineStyle: {color},
						itemStyle: {color},
						areaStyle: {color, opacity: fill_opacity},
						z: 5,
					};
				}),
			}],
		};

		if (title) {
			option.title = {
				text:      title,
				textStyle: {fontSize: 11, color: text_color, fontWeight: 'normal'},
				left:      'center',
				top:       2,
			};
		}

		return option;
	}
}
