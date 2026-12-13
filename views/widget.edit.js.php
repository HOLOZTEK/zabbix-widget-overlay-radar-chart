<?php declare(strict_types = 0);

use Modules\HoloztekOverlayRadarChart\Includes\CWidgetFieldItems;
use Modules\HoloztekOverlayRadarChart\Includes\WidgetForm;

?>

window.widget_holoztek_overlay_radar_chart_form = new class {

	static ITEM_KEYS = ['itemid', 'name', 'label', 'min_val', 'max_val', 'direction'];

	#form;
	#role;
	#data_source;
	#list_items;
	#item_index;
	#tabs;
	#tab_labels;
	#axis_label;

	init({tabs_id, tab_labels, axis_label}) {
		// フォームIDは Zabbix 7.0 では 'widget-dialogue-form'、8.0以降では 'widget-form'。
		this.#form        = document.getElementById('widget-dialogue-form') ?? document.getElementById('widget-form');
		this.#role        = document.getElementById('role');
		this.#data_source = document.getElementById('data_source');
		this.#list_items  = document.getElementById('list_items');
		this.#tabs        = document.getElementById(tabs_id);
		this.#tab_labels  = tab_labels;
		this.#axis_label  = axis_label;

		this.#initTabs();

		// Zabbix 7.0: CColor（.color-picker 内の input）は jQuery colorpicker による初期化が必要。
		// Zabbix 8.0以降: <z-color-picker> が自己初期化し、jQuery colorpicker は存在しない。
		// PHP定数 ZBX_STYLE_COLOR_PICKER は8.0で廃止されたため使わない（クラス名 'color-picker' は両バージョン共通）。
		if (typeof jQuery.fn.colorpicker === 'function') {
			for (const cp of this.#form.querySelectorAll('.color-picker input')) {
				$(cp).colorpicker({appendTo: '.overlay-dialogue-body', use_default: false});
			}
		}

		// 表示タブのカラーパレット: 項目名を置かないため、何の色か（グリッド線の色 など）を
		// ツールチップと読み上げ名で示す。操作できる要素（7.0: ボタン／入力、8.0: <z-color-picker> とその中のボタン）に設定する。
		for (const item of this.#form.querySelectorAll('.orc-inline-color[data-orc-color-name]')) {
			const name = item.dataset.orcColorName;
			for (const el of item.querySelectorAll('z-color-picker, button, input:not([type="hidden"])')) {
				el.setAttribute('aria-label', name);
				el.setAttribute('title', name);
			}
		}

		this.#role.addEventListener('change', () => this.#updateForm());
		if (this.#data_source) {
			this.#data_source.addEventListener('change', () => this.#updateForm());
		}
		this.#updateForm();

		// host_patterns フィールドで * や Server* 等を直接タグとして入力できるよう addNew を有効化する。
		// zbx_formatDomId('host_patterns[]') = 'host_patterns_' なので、セレクターは #host_patterns_。
		// addNew: true のとき新規タグの hidden input 名が host_patterns[][new] になるため、
		// MutationObserver で即座に host_patterns[] へ正規化する。
		const $hp = jQuery('#host_patterns_');
		if ($hp.length) {
			$hp.multiSelect('modify', {addNew: true});

			new MutationObserver(mutations => {
				for (const m of mutations) {
					for (const node of m.addedNodes) {
						if (node.nodeType !== 1) continue;
						for (const inp of node.querySelectorAll('[name="host_patterns[][new]"]')) {
							inp.name = 'host_patterns[]';
						}
					}
				}
			}).observe(this.#form, {childList: true, subtree: true});
		}

		this.#watchErrors();

		if (!this.#list_items) return;

		new CSortable(this.#list_items.querySelector('tbody'), {
			selector_handle: 'div.<?= ZBX_STYLE_DRAG_ICON ?>',
			freeze_end: 1
		}).on(CSortable.EVENT_SORT, () => {
			this.#renumber();
			this.#reloadForm();
		});

		this.#list_items.addEventListener('click', (e) => this.#processAction(e));
		this.#updateButtons();
	}

	/**
	 * タブ（対象／軸／表示／データ）。初期表示は「対象」。
	 * 軸の追加・編集・複製・削除・並べ替えの後はフォームを再読み込みする（一覧をサーバーで描画するため）が、
	 * そのときは直前に開いていたタブへ戻す。編集中の値は再読み込みでも送信値として引き継がれる。
	 */
	#initTabs() {
		const $tabs = jQuery(this.#tabs);
		const restore = window.holoztek_orc_form_restore_tab;
		delete window.holoztek_orc_form_restore_tab;

		if (Number.isInteger(restore) && restore > 0) {
			$tabs.tabs('option', 'active', restore);
		}

		// タブ切替時に開いたままの Color Picker（7.0の jQuery colorpicker）を閉じる（Zabbix標準の円グラフと同じ）。
		$tabs.on('tabsactivate', () => {
			if (typeof jQuery.colorpicker === 'function') {
				jQuery.colorpicker('hide');
			}
		});
	}

	#activeTab() {
		const active = jQuery(this.#tabs).tabs('option', 'active');
		return Number.isInteger(active) ? active : 0;
	}

	/**
	 * 適用時の入力エラーから該当タブと項目を特定する。
	 * エラーメッセージの項目名は「タブ名: 項目名」（WidgetForm の prefixLabel）で、軸は「軸: 軸 N (ラベル)」。
	 * エラーが表示されたら最初に該当するタブを開き、その項目（軸は一覧の行）に印を付ける。
	 */
	#watchErrors() {
		const dialogue = this.#form.closest('.overlay-dialogue');
		if (!dialogue) return;

		// 軸一覧の操作でフォームが再読み込みされるとこのオブジェクトも作り直される。
		// ダイアログは同じままなので、前の監視を止めてから付け直す（古いフォームを見続けないように）。
		dialogue.orc_error_observer?.disconnect();
		delete dialogue.dataset.orcLastError;

		dialogue.orc_error_observer = new MutationObserver(() => {
			if (!this.#form.isConnected) return;

			const messages = [...dialogue.querySelectorAll('.msg-bad')];
			const text = messages.map(m => m.textContent).join('\n');

			if (dialogue.dataset.orcLastError === text) return;
			dialogue.dataset.orcLastError = text;

			if (text !== '') {
				this.#markErrors(text);
			}
		});
		dialogue.orc_error_observer.observe(dialogue, {childList: true, subtree: true});
	}

	#markErrors(text) {
		for (const el of this.#form.querySelectorAll('.orc-has-error')) {
			el.classList.remove('orc-has-error');
		}

		const panels = [...this.#tabs.querySelectorAll(':scope > div[id]')];
		let first_tab = null;

		this.#tab_labels.forEach((tab_label, tab_index) => {
			const prefix = `${tab_label}: `;
			if (!text.includes(prefix) || !panels[tab_index]) return;


			// 複数項目をまとめた行の見出し（ホスト・平均値 など）は項目名の先頭と一致しうるため、ここでは照合しない
			for (const label of panels[tab_index].querySelectorAll('.form-grid > label:not(.orc-inline-heading)')) {
				const name = label.textContent.trim();
				if (name !== '' && text.includes(prefix + name)) {
					label.classList.add('orc-has-error');
					label.nextElementSibling?.classList.add('orc-has-error');
				}
			}

			// 1行に複数の項目を並べた行（表示タブ）: 項目ごとのまとまりと、その行の見出しを赤で示す
			for (const item of panels[tab_index].querySelectorAll('.orc-inline-item[data-orc-error-name]')) {
				if (text.includes(prefix + item.dataset.orcErrorName)) {
					item.classList.add('orc-has-error');
					item.closest('.form-field')?.previousElementSibling?.classList.add('orc-has-error');
				}
			}

			const axis_re = new RegExp(`${this.#escape(prefix + this.#axis_label)} (\\d+)`, 'g');
			const rows = this.#list_items ? this.#getItemRows() : [];

			for (const m of text.matchAll(axis_re)) {
				const row = rows[parseInt(m[1], 10) - 1];
				if (row) {
					row.classList.add('orc-has-error');
				}
			}

			// 項目まで特定できなくても、タブ名を含むエラーがあればそのタブを開く
			first_tab ??= tab_index;
		});

		if (first_tab !== null && this.#tabs.style.display !== 'none') {
			jQuery(this.#tabs).tabs('option', 'active', first_tab);
		}
	}

	#escape(s) {
		return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	}

	// role（Stacked/Cross section）と data_source（Fixed items / Metric Navigator）に応じて
	// フォーム行の表示・入力可否を切り替える。非表示行の入力は disabled にして送信対象から
	// 除外する（コアのclockウィジェットと同じ方式）。
	//   - Cross section:              タブを隠し、cross-section-only のみ表示
	//   - Stacked + Fixed items:      stacked-only + fixed-only 表示、mn-only 非表示
	//   - Stacked + Metric Navigator: stacked-only + mn-only 表示、fixed-only 非表示（排他）
	#updateForm() {
		const is_cross_section = this.#role.value == <?= WidgetForm::ROLE_CROSS_SECTION ?>;
		const is_mn = !is_cross_section && this.#data_source
			&& this.#data_source.value == <?= WidgetForm::DATA_SOURCE_METRIC_NAVIGATOR ?>;

		for (const wrap of this.#form.querySelectorAll('.js-orc-tabs')) {
			wrap.style.display = is_cross_section ? 'none' : '';
		}

		this.#setRowsVisible('.js-row-stacked-only', !is_cross_section);
		this.#setRowsVisible('.js-row-cross-section-only', is_cross_section);
		this.#setRowsVisible('.js-row-fixed-only', !is_cross_section && !is_mn);
		this.#setRowsVisible('.js-row-mn-only', is_mn);

		// 期間（time_period）は、選択（ダッシュボード／ウィジェット／カスタム）に応じて
		// 「ウィジェット」「開始」「終了」の行を出し分ける処理をコアのフィールドが持っている。
		// 行を直接表示すると、その出し分けを上書きしてしまうため、コアの hidden に任せる（コアの Item 値ウィジェットと同じ方式）。
		const time_period = this.#form.fields?.time_period;
		if (time_period) {
			time_period.hidden = is_cross_section;
		}
	}

	#setRowsVisible(selector, visible) {
		// コアのフィールドオブジェクトがある場合、期間の行はコアに任せて対象から外す
		const skip_time_period = this.#form.fields?.time_period !== undefined;

		for (const row of this.#form.querySelectorAll(selector)) {
			if (skip_time_period && row.matches('[class*="js-time_period-"]')) {
				continue;
			}

			row.style.display = visible ? '' : 'none';

			for (const field of row.querySelectorAll('input, select, textarea, button')) {
				field.disabled = !visible;
			}
		}

		for (const id of ['groupids', 'hostids', 'host_patterns', 'source_ref', 'mn_source']) {
			const $ms = jQuery(`#${id}_`);
			if ($ms.length && $ms.closest(selector).length) {
				$ms.multiSelect(visible ? 'enable' : 'disable');
			}
		}

		if (visible) {
			this.#updateButtons();
		}
	}

	// sort_order[items][] を持つ行だけをアイテム行として返す（Addボタン行を除外）
	#getItemRows() {
		return [...this.#list_items.querySelectorAll('tbody tr')]
			.filter(row => row.querySelector('[name="sort_order[items][]"]'));
	}

	#processAction(e) {
		const target = e.target.closest('button[name]');
		if (!target || target.disabled) return;

		let popup;

		switch (target.getAttribute('name')) {
			case 'add':
				this.#item_index = this.#getItemRows().length;

				popup = PopUp(
					'widget.holoztek_overlay_radar_chart.item.edit',
					{},
					{dialogueid: 'orc-item-edit-overlay', dialogue_class: 'modal-popup-generic'}
				).$dialogue[0];

				popup.addEventListener('dialogue.submit', (e) => this.#updateItems(e));
				break;

			case 'edit': {
				const fields = getFormFields(this.#form);
				this.#item_index = target.closest('tr')
					.querySelector('[name="sort_order[items][]"]').value;

				const item = fields.items?.[this.#item_index] ?? {};

				popup = PopUp(
					'widget.holoztek_overlay_radar_chart.item.edit',
					{...item, edit: 1},
					{dialogueid: 'orc-item-edit-overlay', dialogue_class: 'modal-popup-generic'}
				).$dialogue[0];

				popup.addEventListener('dialogue.submit', (e) => this.#updateItems(e));
				break;
			}

			case 'duplicate':
				this.#duplicateItem(target.closest('tr'));
				break;

			case 'remove': {
				const row     = target.closest('tr');
				const old_idx = row.querySelector('[name="sort_order[items][]"]')?.value;
				row.remove();

				// #updateItems() が編集直後に items[N][...] を行の外（<form> 直下）へ
				// 一時的に追加していることがあるため、行を消すだけでは孤児フィールドが残る。
				// 明示的に旧インデックスのフィールドをフォーム全体から掃除する。
				if (old_idx !== undefined) {
					for (const input of this.#form.querySelectorAll(`[name^="items[${old_idx}]["]`)) {
						input.remove();
					}
				}

				this.#renumber();
				this.#updateButtons();
				this.#reloadForm();
				break;
			}
		}
	}

	/**
	 * 選択行のラベル・アイテム参照・範囲・方向をコピーし、元の行の直下に挿入する。
	 * 複製行は独立した軸（items[N]）になるため、以後は元行と別に編集・削除・並べ替えできる。
	 */
	#duplicateItem(row) {
		const rows = this.#getItemRows();

		if (rows.length >= <?= CWidgetFieldItems::MAX_ITEMS ?>) return;

		const fields = getFormFields(this.#form);
		const list = rows.map(r => {
			const idx = r.querySelector('[name="sort_order[items][]"]').value;
			return {...(fields.items?.[idx] ?? {})};
		});

		const pos = rows.indexOf(row);
		if (pos < 0) return;

		list.splice(pos + 1, 0, {...list[pos]});
		this.#writeItems(list);
		this.#reloadForm();
	}

	// items[N][...] の隠し入力を list の順序で書き直す（N = 軸順）。
	#writeItems(list) {
		for (const input of this.#form.querySelectorAll('[name^="items["]')) {
			input.remove();
		}

		list.forEach((item, idx) => {
			for (const key of this.constructor.ITEM_KEYS) {
				if (item[key] === undefined || item[key] === null) continue;

				const input = document.createElement('input');
				input.type  = 'hidden';
				input.name  = `items[${idx}][${key}]`;
				input.value = item[key];
				this.#form.appendChild(input);
			}
		});
	}

	#updateItems(e) {
		const data  = e.detail;
		const input = document.createElement('input');
		input.setAttribute('type', 'hidden');

		if (data.edit) {
			this.#form.querySelectorAll(`[name^="items[${this.#item_index}]["]`)
				.forEach(node => node.remove());
			delete data.edit;
		}

		for (const [key, value] of Object.entries(data)) {
			if (value === null) continue;
			input.setAttribute('name',  `items[${this.#item_index}][${key}]`);
			input.setAttribute('value', value);
			this.#form.appendChild(input.cloneNode());
		}

		this.#updateButtons();
		this.#reloadForm();
	}

	// アイテム一覧はサーバー側で描画するため、変更後はフォームを再読み込みしてプレビューにも反映する。
	// Zabbix 7.0: ZABBIX.Dashboard.reloadWidgetProperties() を使う。
	// Zabbix 8.0以降: 同メソッドは廃止されたため、標準ウィジェット（Item history 等の this.reload()）と同じく
	// ダイアログに CWidgetForm.EVENT_RELOAD_REQUEST を送る。
	#reloadForm() {
		// 再読み込み後のフォームで、今開いているタブ（通常は「軸」）に戻す。
		window.holoztek_orc_form_restore_tab = this.#activeTab();

		if (typeof ZABBIX.Dashboard.reloadWidgetProperties === 'function') {
			ZABBIX.Dashboard.reloadWidgetProperties();
			return;
		}

		const overlay = overlays_stack.getById(CWidgetForm.FORM_NAME_PRIMARY);

		overlay.$dialogue[0].dispatchEvent(
			new CustomEvent(CWidgetForm.EVENT_RELOAD_REQUEST, {detail: {overlay}})
		);
	}

	// items[N][...] の隠しフィールドは、サーバー再描画直後は行(<tr>)内に埋め込まれているが、
	// 追加・編集操作の直後は #updateItems() により <form> 直下へ一時的に緩く追加される
	// （dialog reload が完了するまでの過渡状態）。そのため行内だけでなくフォーム全体を
	// 旧インデックスで検索してリネームする必要がある。複数行が同時に入れ替わる場合の
	// 名前衝突（例: 行Aが旧#0→新#1、行Bが旧#1→新#0のとき単純に上書きすると衝突する）を
	// 避けるため、一時名前空間を経由する2段階リネームにする。
	#renumber() {
		const rows = this.#getItemRows();

		const moves = rows.map((row, idx) => {
			const sort_input = row.querySelector('[name="sort_order[items][]"]');
			const old_idx = sort_input.value;
			sort_input.value = idx;
			return {old_idx, idx};
		});

		for (const {old_idx, idx} of moves) {
			if (old_idx === String(idx)) continue;
			for (const input of this.#form.querySelectorAll(`[name^="items[${old_idx}]["]`)) {
				input.name = input.name.replace(/^items\[\d+\]/, `items[tmp${idx}]`);
			}
		}
		for (const {idx} of moves) {
			for (const input of this.#form.querySelectorAll(`[name^="items[tmp${idx}]["]`)) {
				input.name = input.name.replace(/^items\[tmp\d+\]/, `items[${idx}]`);
			}
		}
	}

	#updateButtons() {
		if (!this.#list_items) return;

		const rows = this.#getItemRows().length;
		const min  = <?= CWidgetFieldItems::MIN_ITEMS ?>;
		const max  = <?= CWidgetFieldItems::MAX_ITEMS ?>;
		const disabled = this.#list_items.closest('.js-row-fixed-only')?.style.display === 'none';

		this.#list_items.querySelectorAll('[name="remove"]').forEach(btn => {
			btn.disabled = disabled || rows <= min;
		});

		this.#list_items.querySelectorAll('[name="duplicate"]').forEach(btn => {
			btn.disabled = disabled || rows >= max;
		});

		const add_btn = this.#list_items.querySelector('[name="add"]');
		if (add_btn) add_btn.disabled = disabled || rows >= max;
	}
};
