<?php declare(strict_types = 0);

namespace Modules\HoloztekOverlayRadarChart\Includes;

use Zabbix\Widgets\CWidgetField;

require_once __DIR__ . '/helpers.php';

class CWidgetFieldItems extends CWidgetField {

	public const DEFAULT_VIEW = CWidgetFieldItemsView::class;

	public const DIR_NORMAL   = 0;
	public const DIR_REVERSED = 1;

	public const MIN_ITEMS = 3;
	public const MAX_ITEMS = 8;

	public const DEFAULT_VALUE = [];

	public function __construct() {
		parent::__construct('items', _holoztek_orc('Axis'));
		$this->setDefault(self::DEFAULT_VALUE);
	}

	public function setValue($value): static {
		$items = (array) $value;

		// フォーム送信では items[N][...] の N が並び順を表すが、PHP 配列の順序は送信された入力の
		// 出現順になる（複製・編集の直後は、隠し入力がフォーム末尾に追加されている）。
		// 添字が数値のときは添字順に並べ直し、一覧の順序＝保存される軸順にする。
		if ($items && count(array_filter(array_keys($items), 'is_int')) === count($items)) {
			ksort($items, SORT_NUMERIC);
		}

		$this->value = array_values(array_filter(array_map(static function ($item) {
			if (!is_array($item)) return null;
			return [
				'itemid'    => (int) ($item['itemid'] ?? 0),
				'name'      => (string) ($item['name'] ?? ''),
				'label'     => (string) ($item['label'] ?? ''),
				'min_val'   => (string) ($item['min_val'] ?? '0'),
				'max_val'   => (string) ($item['max_val'] ?? '100'),
				'direction' => (int) ($item['direction'] ?? self::DIR_NORMAL),
			];
		}, $items)));

		return $this;
	}

	public function fromApi(array $values): void {
		$items = [];

		foreach ($values as $name => $value) {
			if (preg_match('/^items\.(\d+)\.(itemid|name|label|min_val|max_val|direction)$/', $name, $m)) {
				$items[(int) $m[1]][$m[2]] = $value;
			}
		}

		ksort($items);
		$this->setValue(array_values($items));
	}

	protected function getValidationRules(bool $strict = false): array {
		return ['type' => API_OBJECTS, 'fields' => [
			'itemid'    => ['type' => API_INT32],
			'name'      => ['type' => API_STRING_UTF8, 'length' => 255],
			'label'     => ['type' => API_STRING_UTF8, 'length' => 255],
			'min_val'   => ['type' => API_STRING_UTF8, 'length' => 64],
			'max_val'   => ['type' => API_STRING_UTF8, 'length' => 64],
			'direction' => ['type' => API_INT32, 'in' => '0:1'],
		]];
	}

	/**
	 * min_val / max_val の数値性と min < max を、ウィジェット保存／API 経路でも検証する
	 * （zabbix-widget-radar-chart issue #13 と同じ制約）。
	 *
	 * getValidationRules() は min_val / max_val を文字列長でしか見ないため、
	 * アイテム編集モーダル（actions/ItemEdit.php）を通らない経路
	 * （Zabbix API、dashboard.update、hidden field 改変、移行データ）では
	 * min >= max や非数値が保存されうる。ここで同じ制約を担保する。
	 * direction（0/1）は getValidationRules() 側で担保済み。
	 */
	public function validate(bool $strict = false): array {
		$errors = parent::validate($strict);

		if ($errors) {
			return $errors;
		}

		foreach ($this->getValue() as $index => $item) {
			// 最小値の空欄は 0 として扱う（旧設定・未入力互換）
			$min_val = ($item['min_val'] === '') ? '0' : $item['min_val'];
			$max_val = $item['max_val'];

			$item_error = self::getRangeError($min_val, $max_val);

			if ($item_error !== null) {
				// 例: 「Axes: Axis 2 (CPU): Minimum value must be less than maximum value.」
				// （タブ名＋一覧の行番号＋表示ラベルで、該当する軸を特定できるようにする）
				$errors[] = $this->getErrorLabel().' '.($index + 1)
					.($item['label'] !== '' ? ' ('.$item['label'].')' : '').': '.$item_error;
			}
		}

		return $errors;
	}

	/**
	 * 最小値・最大値の文字列を検証し、エラーメッセージ（問題なければ null）を返す。
	 * ItemEdit（アイテム編集モーダル）と validate()（ウィジェット保存）で共用する。
	 * is_numeric() は "1e309" も通すため、float 変換後の有限性と max - min の
	 * オーバーフローも確認する（非有限値は描画データを JSON 化できなくなる）。
	 */
	public static function getRangeError(string $min_val, string $max_val): ?string {
		if ($max_val === '' || !is_numeric($max_val) || !is_finite((float) $max_val)) {
			return _holoztek_orc('Max value must be a number.');
		}

		if (!is_numeric($min_val) || !is_finite((float) $min_val)) {
			return _holoztek_orc('Min value must be a number.');
		}

		if ((float) $min_val >= (float) $max_val) {
			return _holoztek_orc('Minimum value must be less than maximum value.');
		}

		if (!is_finite((float) $max_val - (float) $min_val)) {
			return _holoztek_orc('The range between minimum and maximum values is too large.');
		}

		return null;
	}

	public function toApi(array &$widget_fields = []): void {
		foreach ($this->getValue() as $i => $item) {
			$widget_fields[] = ['type' => ZBX_WIDGET_FIELD_TYPE_STR,   'name' => 'items.'.$i.'.itemid',    'value' => (string) $item['itemid']];
			$widget_fields[] = ['type' => ZBX_WIDGET_FIELD_TYPE_STR,   'name' => 'items.'.$i.'.name',      'value' => $item['name']];
			$widget_fields[] = ['type' => ZBX_WIDGET_FIELD_TYPE_STR,   'name' => 'items.'.$i.'.label',     'value' => $item['label']];
			$widget_fields[] = ['type' => ZBX_WIDGET_FIELD_TYPE_STR,   'name' => 'items.'.$i.'.min_val',   'value' => $item['min_val']];
			$widget_fields[] = ['type' => ZBX_WIDGET_FIELD_TYPE_STR,   'name' => 'items.'.$i.'.max_val',   'value' => $item['max_val']];
			$widget_fields[] = ['type' => ZBX_WIDGET_FIELD_TYPE_INT32, 'name' => 'items.'.$i.'.direction', 'value' => $item['direction']];
		}
	}
}
