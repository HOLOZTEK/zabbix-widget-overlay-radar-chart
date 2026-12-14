<?php declare(strict_types = 0);

namespace Modules\HoloztekOverlayRadarChart\Includes;

use Zabbix\Widgets\Fields\CWidgetFieldMultiSelect;

// あるブロードキャスト型を送出しているウィジェットを1つ選ぶための専用フィールド。
// preventDefault()+acceptWidget()（acceptDashboard()は呼ばない）により、手動でのオブジェクト選択
// ポップアップは表示されず、「指定した型をブロードキャストしているウィジェットを選ぶ」だけの
// UIになる（コアの CWidgetFieldMultiSelectOverrideHost と同じ仕組み）。
// 既定の in 型は 'orc_snapshot'（断面ロールが参照する積層ウィジェット）。第4フェーズで
// 'mn_selection'（Metric Navigator）を選ぶ用途にも使えるよう in 型と表示ラベルを引数化した
// （zabbix-widget-overlay-linechart 第3フェーズと同じパターン）。
class CWidgetFieldMultiSelectBroadcastSource extends CWidgetFieldMultiSelect {

	public const DEFAULT_VIEW = CWidgetFieldMultiSelectBroadcastSourceView::class;

	private string $object_label;
	private string $objects_label;

	public function __construct(string $name, ?string $label = null, string $in_type = 'orc_snapshot',
			?string $object_label = null, ?string $objects_label = null) {
		parent::__construct($name, $label);

		$this->object_label  = $object_label  ?? _holoztek_orc('Stacked widget');
		$this->objects_label = $objects_label ?? _holoztek_orc('Stacked widgets');

		$this
			->setMultiple(false)
			->setInType($in_type)
			->preventDefault()
			->acceptWidget();
	}

	public function getObjectLabel(): string {
		return $this->object_label;
	}

	public function getObjectsLabel(): string {
		return $this->objects_label;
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
