<?php declare(strict_types = 0);

namespace Modules\OverlayRadarChart\Includes;

use CButton,
	CCol,
	CColHeader,
	CDiv,
	CList,
	CTable,
	CVar;

use CWidgetFieldView;

class CWidgetFieldItemsView extends CWidgetFieldView {

	public function __construct(CWidgetFieldItems $field) {
		$this->field = $field;
	}

	public function getView(): CTable {
		$items = $this->field->getValue();

		// 最低 MIN_ITEMS 行を常に表示
		$empty = ['itemid' => 0, 'name' => '', 'label' => '', 'min_val' => '0', 'max_val' => '100', 'direction' => 0];
		while (count($items) < CWidgetFieldItems::MIN_ITEMS) {
			$items[] = $empty;
		}

		$dir_labels = [
			CWidgetFieldItems::DIR_NORMAL   => _orc('Normal'),
			CWidgetFieldItems::DIR_REVERSED => _orc('Reversed'),
		];

		$view = (new CTable())
			->setId('list_' . $this->field->getName())
			->setHeader([
				'',
				(new CColHeader(_orc('Item')))->addStyle('width: 30%'),
				(new CColHeader(_orc('Label')))->addStyle('width: 18%'),
				(new CColHeader(_orc('Range')))->addStyle('width: 15%'),
				(new CColHeader(_orc('Direction')))->addStyle('width: 12%'),
				_orc('Action'),
			]);

		foreach ($items as $i => $item) {
			$can_remove = count($items) > CWidgetFieldItems::MIN_ITEMS;

			$column_data = [
				new CVar('sort_order[items][]',           $i),
				new CVar('items[' . $i . '][itemid]',    $item['itemid']),
				new CVar('items[' . $i . '][name]',      $item['name']),
				new CVar('items[' . $i . '][label]',     $item['label']),
				new CVar('items[' . $i . '][min_val]',   $item['min_val']),
				new CVar('items[' . $i . '][max_val]',   $item['max_val']),
				new CVar('items[' . $i . '][direction]', $item['direction']),
			];

			$view->addRow([
				(new CCol((new CDiv())->addClass(ZBX_STYLE_DRAG_ICON)))->addClass(ZBX_STYLE_TD_DRAG_ICON),
				(new CDiv($item['name'] ?: _orc('(not selected)')))
					->setTitle($item['name'])
					->addClass(ZBX_STYLE_OVERFLOW_ELLIPSIS),
				(new CDiv($item['label']))->addClass(ZBX_STYLE_OVERFLOW_ELLIPSIS),
				(new CDiv($item['min_val'] . ' – ' . $item['max_val']))->addClass(ZBX_STYLE_OVERFLOW_ELLIPSIS),
				(new CDiv($dir_labels[$item['direction']] ?? ''))->addClass(ZBX_STYLE_OVERFLOW_ELLIPSIS),
				(new CList([
					(new CButton('edit', _orc('Edit')))
						->addClass(ZBX_STYLE_BTN_LINK)
						->removeId(),
					(new CButton('remove', _orc('Remove')))
						->addClass(ZBX_STYLE_BTN_LINK)
						->setEnabled($can_remove)
						->removeId(),
					$column_data,
				]))->addClass(ZBX_STYLE_HOR_LIST),
			]);
		}

		$can_add = count($items) < CWidgetFieldItems::MAX_ITEMS;

		$view->addRow(
			(new CCol(
				(new CButton('add', _orc('Add')))
					->addClass(ZBX_STYLE_BTN_LINK)
					->setEnabled($can_add && !$this->isDisabled())
			))->setColSpan($view->getNumCols())
		);

		return $view;
	}
}
