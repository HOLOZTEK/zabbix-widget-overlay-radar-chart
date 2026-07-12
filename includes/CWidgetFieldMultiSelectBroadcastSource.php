<?php declare(strict_types = 0);

namespace Modules\OverlayRadarChart\Includes;

use Zabbix\Widgets\Fields\CWidgetFieldMultiSelect;

// 断面（Cross section）ロールが参照する積層（Stacked）ウィジェットを選択するための専用フィールド。
// preventDefault()+acceptWidget()（acceptDashboard()は呼ばない）により、手動でのオブジェクト選択
// ポップアップは表示されず、「orc_snapshot型をブロードキャストしているウィジェットを選ぶ」だけの
// UIになる（コアの CWidgetFieldMultiSelectOverrideHost と同じ仕組み）。
class CWidgetFieldMultiSelectBroadcastSource extends CWidgetFieldMultiSelect {

	public const DEFAULT_VIEW = CWidgetFieldMultiSelectBroadcastSourceView::class;

	public function __construct(string $name, ?string $label = null) {
		parent::__construct($name, $label);

		$this
			->setMultiple(false)
			->setInType('orc_snapshot')
			->preventDefault()
			->acceptWidget();
	}

	// この値は「参照元ウィジェット」ポインタ（{_reference: ...}、親クラス CWidgetFieldMultiSelect
	// が API_OBJECT として処理する）以外に、積層ロールでは既定の空配列、断面ロールではウィジェット
	// リフレッシュのたびにJS側が実際のブロードキャストスナップショット（ホスト配列・アイテム定義
	// など任意構造のオブジェクト）へ差し替えて送信してくる。いずれもIDリストではないため、
	// setSaveType によるID型チェックは使わず、無条件で許可する。
	protected function getValidationRules(bool $strict = false): array {
		$value = $this->getValue();

		if (is_array($value) && array_key_exists(self::FOREIGN_REFERENCE_KEY, $value)) {
			return parent::getValidationRules($strict);
		}

		return ['type' => API_ANY];
	}
}
