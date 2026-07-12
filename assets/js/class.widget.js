'use strict';

class CWidgetOverlayRadarChart extends CWidget {

	static #PALETTE = [
		'#5470c6', '#91cc75', '#fac858', '#ee6666', '#73c0de',
		'#3ba272', '#fc8452', '#9a60b4', '#ea7ccc', '#37a2da',
		'#ffb980', '#e78ac3',
	];

	static #LEGEND_MIN_ROWS = 1;
	static #LEGEND_MAX_ROWS = 5;

	static #AVG_HOST_ID = '__avg__';  // 平均値ポリゴンの疑似ホストID（凡例には出さない）

	#chart          = null;
	#grid_charts    = [];         // 断面モードで生成する複数の ECharts インスタンス
	#display_mode   = 'overlay';  // 'overlay'（積層） | 'grid'（断面）
	#page           = 0;          // 断面モードのページング状態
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

	onStop() {
		this.#disposeCharts();
	}

	onResize() {
		requestAnimationFrame(() => this.#render());
	}

	setContents(response) {
		super.setContents(response);

		if (response.error) {
			this._body.textContent = response.error;
			return;
		}

		if (!response.chart_data) {
			this._body.textContent = t('No data available.');
			return;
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
	// startAngle=90（デフォルト）+ 時計回り → 軸 i の画面角 = -π/2 + i*2π/n
	#attachAxisTracker(chart, n, center_y_frac = 0.50) {
		let hovered_axis = -1;

		chart.getZr().on('mousemove', (e) => {
			if (n === 0) return;
			const cx    = chart.getWidth()  * 0.50;
			const cy    = chart.getHeight() * center_y_frac;
			const angle = Math.atan2(e.offsetY - cy, e.offsetX - cx);
			let minDist = Infinity;
			let nearest = 0;
			for (let i = 0; i < n; i++) {
				const a = -Math.PI / 2 + i * 2 * Math.PI / n;
				let d = Math.abs(angle - a);
				if (d > Math.PI) d = 2 * Math.PI - d;
				if (d < minDist) { minDist = d; nearest = i; }
			}
			hovered_axis = nearest;
		});

		chart.getZr().on('mouseout', () => { hovered_axis = -1; });

		return () => hovered_axis;
	}

	// 断面モードのグリッドセルサイズを算出する（zabbix-widget-radar-chart の #computeCellSize を移植）。
	#computeCellSize(columns, rows) {
		const size    = this._getContentsSize();
		const toolbar = 30;
		const gap     = 4;
		const padding = 4;
		const w = Math.max(40, Math.floor((size.width  - padding * 2 - gap * (columns - 1)) / columns));
		const h = Math.max(40, Math.floor((size.height - toolbar - padding * 2 - gap * (rows - 1)) / rows));
		return {width: w, height: h};
	}

	#render() {
		if (!this.#data) return;

		const {hosts, indicators} = this.#data;
		const style = this.#data.style ?? {};

		// #hide_empty が true のとき、指定アイテムが「すべて欠損」のホストを候補から除外する
		const total_items = indicators.length;
		const candidates   = this.#hide_empty
			? hosts.filter(h => (h.no_data_indices?.length ?? 0) < total_items)
			: hosts;

		// 色はホストごとに固定（凡例での表示/非表示切り替えで他ホストの色が変わらないようにする）。
		// 積層・断面の両モードで同一の Map を使い、同じホストは常に同じ色になるようにする。
		const host_color = new Map(candidates.map((h, i) =>
			[h.hostid, CWidgetOverlayRadarChart.#PALETTE[i % CWidgetOverlayRadarChart.#PALETTE.length]]
		));

		// 平均値ポリゴン（集団平均・集団時間平均）は凡例のホスト非表示・断面/積層に関わらず、
		// 常に候補ホスト全体（candidates）から算定した単一の値を使う。
		const avg_host = this.#buildAvgHost(candidates, indicators.length);

		this.#disposeCharts();
		this._body.innerHTML = '';

		if (this.#display_mode === 'grid') {
			this.#renderGrid(candidates, avg_host, host_color, indicators, style);
			return;
		}

		// ─── 積層モード ──────────────────────────────────────────────
		// 実際にチャートへ描画するホスト（凡例で非表示にされていないもの）
		const chart_hosts = candidates.filter(h => !this.#hidden_hosts.has(h.hostid));
		const render_hosts = avg_host ? [...chart_hosts, avg_host] : chart_hosts;

		this._body.appendChild(this.#buildToolbar(chart_hosts.length, null));

		const chart_div = document.createElement('div');
		chart_div.className = 'orc-chart';
		this._body.appendChild(chart_div);

		this.#buildLegend(candidates, host_color);

		this.#chart = echarts.init(chart_div);

		const getAxis = this.#attachAxisTracker(this.#chart, indicators.length);

		this.#chart.setOption(
			this.#buildOption(render_hosts, host_color, indicators, style, getAxis)
		);
	}

	// ─── 断面モード ────────────────────────────────────────────────────
	// zabbix-widget-radar-chart と同一のグリッド・ページング仕様で、候補ホストごとに
	// 個別の ECharts インスタンスを生成する。凡例フィルタ（#hidden_hosts）は適用せず、
	// candidates 全件を対象にする。
	#renderGrid(candidates, avg_host, host_color, indicators, style) {
		const {grid_columns, grid_rows} = this.#data;
		const per_page = Math.max(1, grid_columns * grid_rows);
		const pages    = Math.max(1, Math.ceil(candidates.length / per_page));

		if (this.#page >= pages) this.#page = Math.max(0, pages - 1);
		if (this.#page < 0) this.#page = 0;

		const page_hosts = candidates.slice(this.#page * per_page, (this.#page + 1) * per_page);

		this._body.appendChild(
			this.#buildToolbar(candidates.length, pages > 1 ? {page: this.#page, pages} : null)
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
			cell.className = 'orc-cell';
			grid.appendChild(cell);

			const chart_div = document.createElement('div');
			chart_div.style.cssText = 'width:100%;height:100%;';
			cell.appendChild(chart_div);

			const chart = echarts.init(chart_div, null, cell_size);
			this.#grid_charts.push(chart);

			const getAxis = this.#attachAxisTracker(chart, indicators.length, 0.56);

			// 平均値ポリゴンは全チャートに同一の値を重ねる（ホストごとの再計算はしない）
			const cell_hosts = avg_host ? [host, avg_host] : [host];

			chart.setOption(
				this.#buildOption(cell_hosts, host_color, indicators, style, getAxis, host.name)
			);
		});
	}

	// 候補ホスト群（candidates）から平均値ポリゴン用の疑似ホストを構築する。
	// 集団平均: 各ホストの最新値（values）をそのまま平均。
	// 集団時間平均: 各ホストの期間平均（time_avg_values、サーバー側で算出済み）を平均。
	// いずれもホスト単位で単純平均（データ件数による重み付けはしない）。
	#buildAvgHost(candidates, n) {
		if (this.#avg_mode === 'none' || candidates.length === 0) return null;

		const key = this.#avg_mode === 'population' ? 'values' : 'time_avg_values';
		const values = [];
		for (let i = 0; i < n; i++) {
			let sum = 0;
			for (const h of candidates) sum += h[key]?.[i] ?? 0;
			values.push(sum / candidates.length);
		}

		return {
			hostid:      CWidgetOverlayRadarChart.#AVG_HOST_ID,
			name:        this.#avg_mode === 'population' ? t('Population average') : t('Time average'),
			values,
			clocks:      values.map(() => 0),
			no_data_indices: [],
			is_avg:      true,
			show_period: this.#avg_mode === 'time',  // 集団平均は最新値ベースのため期間表示は不要
		};
	}

	// host_count: ツールバーに表示するホスト数（積層=凡例フィルタ後、断面=候補全体）。
	// grid_paging: 断面モードでページが複数あるときのみ {page, pages} を渡す（積層では null）。
	#buildToolbar(host_count, grid_paging) {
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
			this.#page = 0;
			this.#render();
		});
		tb.appendChild(toggle);

		const info = document.createElement('span');
		info.className = 'orc-host-count';
		info.textContent = `${host_count} ${t('hosts')}`;
		tb.appendChild(info);

		tb.appendChild(this.#buildModeToggle());

		if (grid_paging) {
			tb.appendChild(this.#buildPaging(grid_paging));
		}

		const objects = document.createElement('div');
		objects.className = 'orc-obj-toggles';
		objects.appendChild(this.#buildObjectToggle(t('Point'), this.#show_point, (v) => { this.#show_point = v; this.#render(); }));
		objects.appendChild(this.#buildObjectToggle(t('Line'),  this.#show_line,  (v) => { this.#show_line  = v; this.#render(); }));
		objects.appendChild(this.#buildObjectToggle(t('Area'),  this.#show_area,  (v) => { this.#show_area  = v; this.#render(); }));
		tb.appendChild(objects);

		tb.appendChild(this.#buildAvgSelect());

		return tb;
	}

	// 積層/断面 切り替えスイッチ。状態は #hidden_hosts 等と同じくランタイムのみで保持し、
	// ダッシュボードリロードで初期値（積層）に戻る（永続設定フィールドにはしない）。
	#buildModeToggle() {
		const wrap = document.createElement('div');
		wrap.className = 'orc-mode-toggle';

		const modes = [
			['overlay', t('Stacked')],
			['grid',    t('Cross section')],
		];

		for (const [mode, label] of modes) {
			const btn = document.createElement('button');
			btn.type = 'button';
			btn.textContent = label;
			if (mode === this.#display_mode) {
				btn.classList.add('orc-toggle-active');
			}
			btn.addEventListener('click', () => {
				if (this.#display_mode === mode) return;
				this.#display_mode = mode;
				this.#page = 0;
				this.#render();
			});
			wrap.appendChild(btn);
		}

		return wrap;
	}

	// 断面モードのグリッドページング（前へ/ページ表示/次へ）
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
		row_inc.className = 'btn-icon zi-expand';
		row_inc.title = t('Show more legend rows');
		row_inc.disabled = this.#legend_rows >= CWidgetOverlayRadarChart.#LEGEND_MAX_ROWS;
		row_inc.addEventListener('click', () => {
			this.#legend_rows = Math.min(CWidgetOverlayRadarChart.#LEGEND_MAX_ROWS, this.#legend_rows + 1);
			this.#legend_page = 0;
			this.#render();
		});
		rowbtns.appendChild(row_inc);

		const row_dec = document.createElement('button');
		row_dec.className = 'btn-icon zi-collapse';
		row_dec.title = t('Show fewer legend rows');
		row_dec.addEventListener('click', () => {
			this.#legend_rows = Math.max(CWidgetOverlayRadarChart.#LEGEND_MIN_ROWS, this.#legend_rows - 1);
			this.#legend_page = 0;
			this.#render();
		});
		// 減らすボタンは2行以上の時だけ表示（1行の状態では増やすボタンのみ）
		if (this.#legend_rows >= 2) {
			rowbtns.appendChild(row_dec);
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
	// 新規の色/サイズ設定は追加せず、積層モードの平均値ポリゴンと同系統の固定色・サイズを使う。
	#buildOption(chart_hosts, host_color, indicators, style, getAxis, title = null) {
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

		// 表示中の全ホストで欠損している軸は赤色にする（平均値ポリゴンは判定対象外）
		const real_hosts = chart_hosts.filter(h => !h.is_avg);
		const axis_no_data = indicators.map((_, i) =>
			real_hosts.length > 0 && real_hosts.every(h => (h.no_data_indices ?? []).includes(i))
		);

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
					const name_e = CWidgetOverlayRadarChart.#escapeHtml(host.name);
					const unit   = CWidgetOverlayRadarChart.#escapeHtml(ind.units ?? '');
					const val_e  = CWidgetOverlayRadarChart.#escapeHtml(val);

					const val_str = unit ? `${val_e} ${unit}` : `${val_e}`;

					let time_str = '';
					if (clock > 0) {
						time_str = CWidgetOverlayRadarChart.#escapeHtml(CWidgetOverlayRadarChart.#formatTime(clock));
					} else if (period_from && period_to && host.show_period !== false) {
						time_str = CWidgetOverlayRadarChart.#escapeHtml(
							CWidgetOverlayRadarChart.#formatTime(period_from)
							+ ' 〜 '
							+ CWidgetOverlayRadarChart.#formatTime(period_to)
						);
					}

					const time_html = time_str
						? `<br><span style="color:#888;font-size:${time_fs}px">${time_str}</span>`
						: '';

					return `<strong>${name_e}</strong><br>${val_str}${time_html}`;
				},
			},
			radar: {
				indicator: indicators.map((ind, i) => ({
					name:  CWidgetOverlayRadarChart.#wrapLabel(ind.label, 8),
					max:   ind.max_val,
					color: axis_no_data[i] ? '#e53935' : undefined,
				})),
				radius:   '60%',
				center:   title ? ['50%', '56%'] : ['50%', '50%'],
				nameGap:  4,
				axisName: {
					fontSize: 10,
					color:    '#555',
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
							value:     host.values,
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
						value:     host.values,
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
				textStyle: {fontSize: 11, color: '#333333', fontWeight: 'normal'},
				left:      'center',
				top:       2,
			};
		}

		return option;
	}
}
