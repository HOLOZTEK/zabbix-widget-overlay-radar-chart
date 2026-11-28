<?php declare(strict_types = 0);

use Modules\OverlayRadarChart\Includes\WidgetForm;

?>

window.widget_overlay_radarchart_form = new class {

	#form;
	#role;
	#data_source;
	#list_items;
	#item_index;

	init() {
		// フォームIDは Zabbix 7.0 では 'widget-dialogue-form'、8.0以降では 'widget-form'。
		this.#form        = document.getElementById('widget-dialogue-form') ?? document.getElementById('widget-form');
		this.#role        = document.getElementById('role');
		this.#data_source = document.getElementById('data_source');
		this.#list_items  = document.getElementById('list_items');

		// Zabbix 7.0: CColor（.color-picker 内の input）は jQuery colorpicker による初期化が必要。
		// Zabbix 8.0以降: <z-color-picker> が自己初期化し、jQuery colorpicker は存在しない。
		// PHP定数 ZBX_STYLE_COLOR_PICKER は8.0で廃止されたため使わない（クラス名 'color-picker' は両バージョン共通）。
		if (typeof jQuery.fn.colorpicker === 'function') {
			for (const cp of this.#form.querySelectorAll('.color-picker input')) {
				$(cp).colorpicker({appendTo: '.overlay-dialogue-body', use_default: false});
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

	// role（Stacked/Cross section）と data_source（Fixed items / Metric Navigator）に応じて
	// フォーム行の表示・入力可否を切り替える。非表示行の入力は disabled にして送信対象から
	// 除外する（コアのclockウィジェットと同じ方式）。
	//   - Cross section:              cross-section-only のみ表示
	//   - Stacked + Fixed items:      stacked-only + fixed-only 表示、mn-only 非表示
	//   - Stacked + Metric Navigator: stacked-only + mn-only 表示、fixed-only 非表示（排他）
	#updateForm() {
		const is_cross_section = this.#role.value == <?= WidgetForm::ROLE_CROSS_SECTION ?>;
		const is_mn = !is_cross_section && this.#data_source
			&& this.#data_source.value == <?= WidgetForm::DATA_SOURCE_METRIC_NAVIGATOR ?>;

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
	}

	// sort_order[items][] を持つ行だけをアイテム行として返す（Addボタン行を除外）
	#getItemRows() {
		return [...this.#list_items.querySelectorAll('tbody tr')]
			.filter(row => row.querySelector('[name="sort_order[items][]"]'));
	}

	#processAction(e) {
		const target = e.target;
		let popup;

		switch (target.getAttribute('name')) {
			case 'add':
				this.#item_index = this.#getItemRows().length;

				popup = PopUp(
					'widget.overlay-radarchart.item.edit',
					{},
					{dialogueid: 'orc-item-edit-overlay', dialogue_class: 'modal-popup-generic'}
				).$dialogue[0];

				popup.addEventListener('dialogue.submit', (e) => this.#updateItems(e));
				break;

			case 'edit':
				const fields = getFormFields(this.#form);
				this.#item_index = target.closest('tr')
					.querySelector('[name="sort_order[items][]"]').value;

				const item = fields.items?.[this.#item_index] ?? {};

				popup = PopUp(
					'widget.overlay-radarchart.item.edit',
					{...item, edit: 1},
					{dialogueid: 'orc-item-edit-overlay', dialogue_class: 'modal-popup-generic'}
				).$dialogue[0];

				popup.addEventListener('dialogue.submit', (e) => this.#updateItems(e));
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
		const rows = [...this.#list_items.querySelectorAll('tbody tr')]
			.filter(row => row.querySelector('[name="sort_order[items][]"]'));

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
		const rows = this.#getItemRows().length;
		const min  = <?= \Modules\OverlayRadarChart\Includes\CWidgetFieldItems::MIN_ITEMS ?>;
		const max  = <?= \Modules\OverlayRadarChart\Includes\CWidgetFieldItems::MAX_ITEMS ?>;

		this.#list_items.querySelectorAll('[name="remove"]').forEach(btn => {
			btn.disabled = rows <= min;
		});

		const add_btn = this.#list_items.querySelector('[name="add"]');
		if (add_btn) add_btn.disabled = rows >= max;
	}
};
