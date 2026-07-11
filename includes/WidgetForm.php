<?php declare(strict_types = 0);

namespace Modules\OverlayRadarChart\Includes;

use CWidgetsData;

use Zabbix\Widgets\{
	CWidgetField,
	CWidgetForm
};

use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldColor,
	CWidgetFieldIntegerBox,
	CWidgetFieldMultiSelectGroup,
	CWidgetFieldMultiSelectHost,
	CWidgetFieldPatternSelectHost,
	CWidgetFieldTimePeriod
};

class WidgetForm extends CWidgetForm {

	public function addFields(): self {
		return $this
			->addField(
				(new CWidgetFieldMultiSelectGroup('groupids', _('Host groups')))
					->setMultiple(true)
					->setInType(CWidgetsData::DATA_TYPE_HOST_GROUP_ID)
					->acceptWidget()
			)
			->addField(
				(new CWidgetFieldMultiSelectHost('hostids', _('Hosts')))
					->setMultiple(true)
					->setInType(CWidgetsData::DATA_TYPE_HOST_ID)
					->acceptWidget()
			)
			->addField(
				new CWidgetFieldPatternSelectHost('host_patterns', _('Host patterns'))
			)
			->addField(
				new CWidgetFieldItems()
			)
			->addField(
				(new CWidgetFieldIntegerBox('line_width', _('Line width'), 1, 10))->setDefault(2)
			)
			->addField(
				(new CWidgetFieldIntegerBox('fill_opacity', _('Overlay opacity (%)'), 0, 100))->setDefault(25)
			)
			->addField(
				(new CWidgetFieldIntegerBox('point_size', _('Point size'), 1, 20))->setDefault(4)
			)
			->addField(
				(new CWidgetFieldColor('chart_color', _('Chart color')))->setDefault('b0c4de')
			)
			->addField(
				(new CWidgetFieldIntegerBox('chart_line_width', _('Chart line width'), 1, 5))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldCheckBox('point_default'))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldCheckBox('line_default'))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldCheckBox('area_default'))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldTimePeriod('time_period', _('Time period')))
					->setDefault([
						CWidgetField::FOREIGN_REFERENCE_KEY => CWidgetField::createTypedReference(
							CWidgetField::REFERENCE_DASHBOARD, CWidgetsData::DATA_TYPE_TIME_PERIOD
						)
					])
					->setDefaultPeriod(['from' => 'now-1h', 'to' => 'now'])
					->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK)
			);
	}
}
