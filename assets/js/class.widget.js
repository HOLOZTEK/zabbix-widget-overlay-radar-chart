'use strict';

class CWidgetOverlayRadarChart extends CWidget {

	static #PALETTE = [
		'#5470c6', '#91cc75', '#fac858', '#ee6666', '#73c0de',
		'#3ba272', '#fc8452', '#9a60b4', '#ea7ccc', '#37a2da',
		'#ffb980', '#e78ac3',
	];

	#chart      = null;
	#data       = null;
	#hide_empty = false;

	onStop() {
		this.#disposeChart();
	}

	onResize() {
		if (!this.#chart) return;

		requestAnimationFrame(() => this.#chart.resize(this.#computeChartSize()));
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
		requestAnimationFrame(() => this.#render());
	}

	#disposeChart() {
		if (this.#chart) {
			this.#chart.dispose();
			this.#chart = null;
		}
	}

	#computeChartSize() {
		const size    = this._getContentsSize();
		const toolbar = 30;
		const padding = 4;
		return {
			width:  Math.max(100, size.width  - padding * 2),
			height: Math.max(100, size.height - toolbar - padding * 2),
		};
	}

	#render() {
		if (!this.#data) return;

		const {hosts, indicators} = this.#data;

		// #hide_empty が true のとき、指定アイテムが「すべて欠損」のホストを除外する
		const total_items = indicators.length;
		const filtered     = this.#hide_empty
			? hosts.filter(h => (h.no_data_indices?.length ?? 0) < total_items)
			: hosts;

		this.#disposeChart();
		this._body.innerHTML = '';

		// ─── ツールバー（常時表示）──────────────────────────────────────
		const tb = document.createElement('div');
		tb.className = 'orc-toolbar';

		// 全欠損非表示トグルボタン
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

		const info = document.createElement('span');
		info.className = 'orc-host-count';
		info.textContent = `${filtered.length} ${t('hosts')}`;
		tb.appendChild(info);

		this._body.appendChild(tb);

		// ─── チャート構築 ────────────────────────────────────────────────
		const chart_div = document.createElement('div');
		chart_div.style.cssText = 'width:100%;height:100%;';
		this._body.appendChild(chart_div);

		const chart_size = this.#computeChartSize();
		this.#chart = echarts.init(chart_div, null, chart_size);

		// ─── 最近傍軸トラッキング ──────────────────────────────────────
		// ECharts レーダーチャートは tooltip trigger:'item' が頂点/線の直上でのみ発火するため、
		// マウス座標からレーダー中心への角度で最近傍軸インデックスを特定する。
		// startAngle=90（デフォルト）+ 時計回り → 軸 i の画面角 = -π/2 + i*2π/n
		let hovered_axis = -1;

		this.#chart.getZr().on('mousemove', (e) => {
			const n = indicators.length;
			if (n === 0) return;
			const cx    = this.#chart.getWidth()  * 0.50;
			const cy    = this.#chart.getHeight() * 0.44;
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

		this.#chart.getZr().on('mouseout', () => { hovered_axis = -1; });

		this.#chart.setOption(
			this.#buildOption(filtered, indicators, this.#data.style ?? {}, chart_size.width, () => hovered_axis)
		);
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

	#buildOption(filtered, indicators, style, chart_width, getAxis) {
		const line_width       = style.line_width       ?? 2;
		const fill_opacity     = (style.fill_opacity    ?? 25) / 100;
		const point_size       = (style.point_size      ?? 4) * 2;
		const chart_color      = '#' + (style.chart_color      || 'b0c4de');
		const chart_line_width = style.chart_line_width ?? 1;

		const tip_fs  = Math.max(10, Math.min(13, Math.floor((chart_width ?? 200) / 30)));
		const time_fs = Math.max(9, tip_fs - 1);

		const {period_from, period_to} = this.#data;

		// 表示中の全ホストで欠損している軸は赤色にする
		const axis_no_data = indicators.map((_, i) =>
			filtered.length > 0 && filtered.every(h => (h.no_data_indices ?? []).includes(i))
		);

		return {
			backgroundColor: 'transparent',
			tooltip: {
				trigger:   'item',
				confine:   true,
				padding:   [6, 8],
				textStyle: {fontSize: tip_fs},
				formatter: (params) => {
					const host = filtered[params.dataIndex];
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
					} else if (period_from && period_to) {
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
			legend: {
				type:      'scroll',
				bottom:    0,
				textStyle: {fontSize: 10},
				data:      filtered.map(h => h.name),
			},
			radar: {
				indicator: indicators.map((ind, i) => ({
					name:  CWidgetOverlayRadarChart.#wrapLabel(ind.label, 8),
					max:   ind.max_val,
					color: axis_no_data[i] ? '#e53935' : undefined,
				})),
				radius:   '55%',
				center:   ['50%', '44%'],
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
				data: filtered.map((host, idx) => {
					const color = CWidgetOverlayRadarChart.#PALETTE[idx % CWidgetOverlayRadarChart.#PALETTE.length];
					return {
						value:     host.values,
						name:      host.name,
						lineStyle: {color},
						itemStyle: {color},
						areaStyle: {color, opacity: fill_opacity},
					};
				}),
			}],
		};
	}
}
