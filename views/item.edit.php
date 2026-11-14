<?php declare(strict_types = 0);

/**
 * @var CView $this
 * @var array $data
 */

use Modules\OverlayRadarChart\Includes\CWidgetFieldItems;

$form = (new CForm())
	->setId('orc_item_edit_form')
	->setName('orc_item_edit_form')
	->addStyle('display: none;')
	->addVar('action', $data['action'])
	->addVar('update', 1);

if ($data['edit']) {
	$form->addVar('edit', 1);
}

$form->addItem((new CSubmitButton())->addClass(ZBX_STYLE_FORM_SUBMIT_HIDDEN));

$dir_options = [
	CWidgetFieldItems::DIR_NORMAL   => _orc('Normal'),
	CWidgetFieldItems::DIR_REVERSED => _orc('Reversed'),
];

$dir_select = (new CSelect('direction'))
	->setId('orc_direction')
	->setValue($data['direction']);

foreach ($dir_options as $val => $label) {
	$dir_select->addOption(new CSelectOption($val, $label));
}

$form->addItem(
	(new CFormGrid())
		->addItem([
			(new CLabel(_orc('Item'), 'orc_item_name'))->setAsteriskMark(),
			new CFormField(
				(new CDiv([
					(new CTextBox('name', $data['name'], true))
						->setId('orc_item_name')
						->setWidth(ZBX_TEXTAREA_STANDARD_WIDTH)
						->setAttribute('placeholder', _orc('Select item...')),
					(new CButton('orc_item_select', _orc('Select')))
						->addClass(ZBX_STYLE_BTN_GREY)
						->removeId(),
					(new CInput('hidden', 'itemid', $data['itemid']))->setId('orc_itemid'),
				]))->addClass('input-group')
			),
		])
		->addItem([
			new CLabel(_orc('Label'), 'orc_label'),
			new CFormField(
				(new CTextBox('label', $data['label']))
					->setId('orc_label')
					->setWidth(ZBX_TEXTAREA_STANDARD_WIDTH)
					->setAttribute('placeholder', _orc('defaults to item name'))
			),
		])
		->addItem([
			(new CLabel(_orc('Min value'), 'orc_min_val'))->setAsteriskMark(),
			new CFormField(
				(new CTextBox('min_val', $data['min_val']))
					->setId('orc_min_val')
					->setWidth(ZBX_TEXTAREA_TINY_WIDTH)
					->setAttribute('placeholder', '0')
			),
		])
		->addItem([
			(new CLabel(_orc('Max value'), 'orc_max_val'))->setAsteriskMark(),
			new CFormField(
				(new CTextBox('max_val', $data['max_val']))
					->setId('orc_max_val')
					->setWidth(ZBX_TEXTAREA_TINY_WIDTH)
					->setAttribute('placeholder', '100')
			),
		])
		->addItem([
			new CLabel(_orc('Direction'), 'orc_direction'),
			new CFormField($dir_select),
		])
)->addItem(
	(new CScriptTag('orc_item_edit.init(' . json_encode([
		'form_id'  => 'orc_item_edit_form',
		'itemid'   => $data['itemid'],
		'item_name'=> $data['name'],
	], JSON_THROW_ON_ERROR) . ');'))->setOnDocumentReady()
);

$output = [
	'header'        => $data['edit'] ? _orc('Update item') : _orc('New item'),
	'body'          => $form->toString(),
	'buttons'       => [[
		'title'    => $data['edit'] ? _orc('Update') : _orc('Add'),
		'keepOpen' => true,
		'isSubmit' => true,
		'action'   => 'orc_item_edit.submit()',
	]],
	'script_inline' => $this->readJsFile('item.edit.js.php', null, ''),
];

if ($data['user']['debug_mode'] == GROUP_DEBUG_MODE_ENABLED) {
	CProfiler::getInstance()->stop();
	$output['debug'] = CProfiler::getInstance()->make()->toString();
}

echo json_encode($output, JSON_THROW_ON_ERROR);
