<?php declare(strict_types = 0);

namespace Modules\HoloztekOverlayRadarChart\Includes;

use API,
	CButton,
	CButtonIcon,
	CCol,
	CColHeader,
	CDiv,
	CRow,
	CTable,
	CVar;

use CWidgetFieldView;

/**
 * 軸一覧（固定アイテム）。v0.4.7 で列順を ラベル → アイテム → 範囲 → 方向 → 操作 に変更し、
 * 操作を 編集・複製・削除 のアイコンにした。
 *
 * 幅が不足したときはアイテム列を先に縮めて末尾を … で省略し（ホバーで全文）、ラベル列の可読性を優先する
 * （CSS: .orc-axes-table）。
 */
class CWidgetFieldItemsView extends CWidgetFieldView {

	public function __construct(CWidgetFieldItems $field) {
		$this->field = $field;
	}

	/**
	 * 保存済みのアイテム名にはホスト名が含まれないため、一覧の表示時に itemid からホスト名と
	 * 現在のアイテム名を引く（設定値そのものは変えない）。引けない場合は保存済みの名前を使う。
	 */
	private static function resolveItemNames(array $items): array {
		$itemids = array_values(array_unique(array_filter(array_map(
			static fn($item) => (int) $item['itemid'], $items
		))));

		if (!$itemids) {
			return [];
		}

		$db_items = API::Item()->get([
			'output'      => ['itemid', 'name'],
			'selectHosts' => ['name'],
			'itemids'     => $itemids,
			'webitems'    => true,
			'preservekeys' => true,
		]);

		$names = [];

		foreach ($db_items as $itemid => $db_item) {
			$host = $db_item['hosts'][0]['name'] ?? '';
			$names[$itemid] = ($host !== '' ? $host.': ' : '').$db_item['name'];
		}

		return $names;
	}

	public function getView(): CTable {
		$items = $this->field->getValue();

		// 最低 MIN_ITEMS 行を常に表示
		$empty = ['itemid' => 0, 'name' => '', 'label' => '', 'min_val' => '0', 'max_val' => '100', 'direction' => 0];
		while (count($items) < CWidgetFieldItems::MIN_ITEMS) {
			$items[] = $empty;
		}

		$dir_labels = [
			CWidgetFieldItems::DIR_NORMAL   => _holoztek_orc('Normal'),
			CWidgetFieldItems::DIR_REVERSED => _holoztek_orc('Reversed'),
		];

		$resolved = self::resolveItemNames($items);

		$view = (new CTable())
			->setId('list_'.$this->field->getName())
			->addClass('orc-axes-table')
			->setHeader([
				(new CColHeader())->addClass('orc-axes-col-drag'),
				(new CColHeader(_holoztek_orc('Label')))->addClass('orc-axes-col-label'),
				(new CColHeader(_holoztek_orc('Item')))->addClass('orc-axes-col-item'),
				(new CColHeader(_holoztek_orc('Range')))->addClass('orc-axes-col-range'),
				(new CColHeader(_holoztek_orc('Direction')))->addClass('orc-axes-col-direction'),
				(new CColHeader(_holoztek_orc('Actions')))->addClass('orc-axes-col-actions'),
			]);

		$can_remove = count($items) > CWidgetFieldItems::MIN_ITEMS;
		$can_add    = count($items) < CWidgetFieldItems::MAX_ITEMS;

		foreach ($items as $i => $item) {
			$item_name = $resolved[(int) $item['itemid']] ?? $item['name'];
			$label     = $item['label'] !== '' ? $item['label'] : $item['name'];

			$hidden = [
				new CVar('sort_order[items][]',         $i),
				new CVar('items['.$i.'][itemid]',    $item['itemid']),
				new CVar('items['.$i.'][name]',      $item['name']),
				new CVar('items['.$i.'][label]',     $item['label']),
				new CVar('items['.$i.'][min_val]',   $item['min_val']),
				new CVar('items['.$i.'][max_val]',   $item['max_val']),
				new CVar('items['.$i.'][direction]', $item['direction']),
			];

			$view->addRow(
				(new CRow([
					(new CCol((new CDiv())->addClass(ZBX_STYLE_DRAG_ICON)))
						->addClass(ZBX_STYLE_TD_DRAG_ICON)
						->addClass('orc-axes-col-drag'),
					(new CCol(
						(new CDiv($label !== '' ? $label : '—'))
							->setTitle($label)
							->addClass('orc-axes-label')
					))->addClass('orc-axes-col-label'),
					(new CCol(
						(new CDiv($item_name !== '' ? $item_name : _holoztek_orc('(not selected)')))
							->setTitle($item_name)
							->addClass(ZBX_STYLE_OVERFLOW_ELLIPSIS)
							->addClass('orc-axes-item')
					))->addClass('orc-axes-col-item'),
					(new CCol($item['min_val'].' – '.$item['max_val']))
						->setAttribute('title', $item['min_val'].' – '.$item['max_val'])
						->addClass('orc-axes-col-range'),
					(new CCol($dir_labels[$item['direction']] ?? ''))->addClass('orc-axes-col-direction'),
					(new CCol([
						(new CButtonIcon(ZBX_ICON_PENCIL, _holoztek_orc('Edit')))
							->setAttribute('name', 'edit')
							->setAttribute('aria-label', _holoztek_orc('Edit'))
							->removeId(),
						(new CButtonIcon(ZBX_ICON_COPY, _holoztek_orc('Duplicate')))
							->setAttribute('name', 'duplicate')
							->setAttribute('aria-label', _holoztek_orc('Duplicate'))
							->setEnabled($can_add && !$this->isDisabled())
							->removeId(),
						(new CButtonIcon(ZBX_ICON_REMOVE_SMALLER, _holoztek_orc('Remove')))
							->setAttribute('name', 'remove')
							->setAttribute('aria-label', _holoztek_orc('Remove'))
							->setEnabled($can_remove)
							->removeId(),
						$hidden,
					]))->addClass('orc-axes-col-actions'),
				]))->addClass('orc-axes-row')
			);
		}

		$view->addRow(
			(new CCol(
				(new CButton('add', _holoztek_orc('Add')))
					->addClass(ZBX_STYLE_BTN_LINK)
					->setEnabled($can_add && !$this->isDisabled())
			))->setColSpan($view->getNumCols())
		);

		return $view;
	}
}
