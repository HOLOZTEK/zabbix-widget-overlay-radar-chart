%define _rpmfilename %%{NAME}-%%{VERSION}.%%{ARCH}.rpm
Name:           zabbix-widget-overlay-radar-chart
Version:        1.0.1
Release:        0
Summary:        Overlay Radar Chart widget for Zabbix dashboard
License:        MIT AND Apache-2.0 AND BSD-3-Clause AND 0BSD
BuildArch:      noarch
Requires:       (php >= 8.3 or php-common >= 8.3)
Requires:       php-fpm >= 8.3
# 1.0.1 でパッケージ名を zabbix-widget-overlay-radarchart から改名
Obsoletes:      zabbix-widget-overlay-radarchart < 1.0.1
Provides:       zabbix-widget-overlay-radarchart = %{version}-%{release}

%description
Zabbix dashboard widget that overlays the same numeric items from many
hosts as semi-transparent polygons on one radar chart, to help identify
outliers and deviations from the group average at a glance.

Features:
- Stacked role: overlays the latest values of the target hosts on shared axes
  (3-8 axes, per-axis range and direction) with a filterable legend
- Cross section role: mirrors a Stacked widget as a grid of per-host radar
  charts with the same scale, colors and legend state
- Population average and time average overlays
- Host selection by host groups, hosts or host patterns (wildcard)
- Integration with Tree Navigator through host group and host selection
- Missing-data axis labels and a minimum available axes filter
- Hover tooltip showing value, unit and collection time
- Japanese and English user interface

%prep
# nothing

%install
SRCDIR=%{_sourcedir}/zabbix-widget-overlay-radar-chart
STAGEDIR=%{buildroot}/usr/share/zabbix-widget-overlay-radar-chart

install -d ${STAGEDIR}/actions
install -d ${STAGEDIR}/assets/css
install -d ${STAGEDIR}/assets/js
install -d ${STAGEDIR}/includes
install -d ${STAGEDIR}/licenses/echarts
install -d ${STAGEDIR}/locale/ja_JP/LC_MESSAGES
install -d ${STAGEDIR}/locale/en_US/LC_MESSAGES
install -d ${STAGEDIR}/views

install -m 644 ${SRCDIR}/LICENSE                                                    ${STAGEDIR}/
install -m 644 ${SRCDIR}/NOTICE                                                     ${STAGEDIR}/
install -m 644 ${SRCDIR}/README.md                                                  ${STAGEDIR}/
install -m 644 ${SRCDIR}/README.ja.md                                               ${STAGEDIR}/
install -m 644 ${SRCDIR}/THIRD_PARTY_NOTICES.md                                     ${STAGEDIR}/
install -m 644 ${SRCDIR}/licenses/echarts/LICENSE                                   ${STAGEDIR}/licenses/echarts/
install -m 644 ${SRCDIR}/licenses/echarts/NOTICE                                    ${STAGEDIR}/licenses/echarts/
install -m 644 ${SRCDIR}/licenses/echarts/LICENSE-d3                                ${STAGEDIR}/licenses/echarts/
install -m 644 ${SRCDIR}/manifest.json                                              ${STAGEDIR}/
install -m 644 ${SRCDIR}/Module.php                                                 ${STAGEDIR}/
install -m 644 ${SRCDIR}/Widget.php                                                 ${STAGEDIR}/
install -m 644 ${SRCDIR}/actions/ItemEdit.php                                       ${STAGEDIR}/actions/
install -m 644 ${SRCDIR}/actions/WidgetView.php                                     ${STAGEDIR}/actions/
install -m 644 ${SRCDIR}/assets/css/widget.css                                      ${STAGEDIR}/assets/css/
install -m 644 ${SRCDIR}/assets/js/echarts.min.js                                   ${STAGEDIR}/assets/js/
install -m 644 ${SRCDIR}/assets/js/class.widget.js                                  ${STAGEDIR}/assets/js/
install -m 644 ${SRCDIR}/includes/CWidgetFieldItems.php                             ${STAGEDIR}/includes/
install -m 644 ${SRCDIR}/includes/CWidgetFieldItemsView.php                         ${STAGEDIR}/includes/
install -m 644 ${SRCDIR}/includes/CWidgetFieldMultiSelectBroadcastSource.php        ${STAGEDIR}/includes/
install -m 644 ${SRCDIR}/includes/CWidgetFieldMultiSelectBroadcastSourceView.php    ${STAGEDIR}/includes/
install -m 644 ${SRCDIR}/includes/helpers.php                                       ${STAGEDIR}/includes/
install -m 644 ${SRCDIR}/includes/WidgetForm.php                                    ${STAGEDIR}/includes/
install -m 644 ${SRCDIR}/locale/ja_JP/LC_MESSAGES/holoztek-overlay-radar-chart.po             ${STAGEDIR}/locale/ja_JP/LC_MESSAGES/
install -m 644 ${SRCDIR}/locale/ja_JP/LC_MESSAGES/holoztek-overlay-radar-chart.mo             ${STAGEDIR}/locale/ja_JP/LC_MESSAGES/
install -m 644 ${SRCDIR}/locale/en_US/LC_MESSAGES/holoztek-overlay-radar-chart.po             ${STAGEDIR}/locale/en_US/LC_MESSAGES/
install -m 644 ${SRCDIR}/locale/en_US/LC_MESSAGES/holoztek-overlay-radar-chart.mo             ${STAGEDIR}/locale/en_US/LC_MESSAGES/
install -m 644 ${SRCDIR}/views/item.edit.js.php                                     ${STAGEDIR}/views/
install -m 644 ${SRCDIR}/views/item.edit.php                                        ${STAGEDIR}/views/
install -m 644 ${SRCDIR}/views/widget.edit.js.php                                   ${STAGEDIR}/views/
install -m 644 ${SRCDIR}/views/widget.edit.php                                      ${STAGEDIR}/views/
install -m 644 ${SRCDIR}/views/widget.view.php                                      ${STAGEDIR}/views/

%files
/usr/share/zabbix-widget-overlay-radar-chart/

%post
if [ -d /usr/share/zabbix/ui/modules ]; then
    ZBXMODDIR=/usr/share/zabbix/ui/modules
elif [ -d /usr/share/zabbix/modules ]; then
    ZBXMODDIR=/usr/share/zabbix/modules
else
    echo "Warning: Zabbix modules directory not found. Skipping module installation." >&2
    exit 0
fi

SRCSTAGE=/usr/share/zabbix-widget-overlay-radar-chart
MODDIR=${ZBXMODDIR}/holoztek_overlay_radar_chart

# 自パッケージ専有のディレクトリなので無条件で置き換える
rm -rf "${MODDIR}"
mkdir -p "${MODDIR}"
cp -rp "${SRCSTAGE}/." "${MODDIR}/"

%posttrans
# 旧ディレクトリ（1.0.0 以前の modules/overlay-radarchart）の扱い。
# 旧パッケージ zabbix-widget-overlay-radarchart からの更新では、Obsoletes により
# 旧パッケージが削除され、その %preun が旧ディレクトリを削除する。ここでは
# 手動インストール等で残っている場合だけを扱う（旧パッケージ削除後に判定するため
# %posttrans で実行する）。自動削除は「author が HOLOZTEK」または「id が新形式
# holoztek_overlay_radar_chart」の場合に限り、それ以外は警告のみとする
# （author 欄のない 1.0.0 と他ベンダー製を区別できないため）。
for ZBXMODDIR in /usr/share/zabbix/ui/modules /usr/share/zabbix/modules; do
    OLDMODDIR=${ZBXMODDIR}/overlay-radarchart
    [ -f "${OLDMODDIR}/manifest.json" ] || continue
    ID_VAL=$(grep -Eo '"id"[[:space:]]*:[[:space:]]*"[^"]*"' "${OLDMODDIR}/manifest.json" | head -1 | sed -E 's/.*:[[:space:]]*"([^"]*)"/\1/')
    AUTHOR_VAL=$(grep -Eo '"author"[[:space:]]*:[[:space:]]*"[^"]*"' "${OLDMODDIR}/manifest.json" | head -1 | sed -E 's/.*:[[:space:]]*"([^"]*)"/\1/')
    if [ "${AUTHOR_VAL}" = "HOLOZTEK" ] || [ "${ID_VAL}" = "holoztek_overlay_radar_chart" ]; then
        rm -rf "${OLDMODDIR}"
    else
        echo "Warning: ${OLDMODDIR} exists (id=${ID_VAL:-unknown}, author=${AUTHOR_VAL:-unset}) but could not be confirmed as a HOLOZTEK Overlay Radar Chart install. Leaving it in place; please verify manually (namespace=OverlayRadarChart and js_class=CWidgetOverlayRadarChart indicate the old HOLOZTEK 1.0.0 install) and remove it yourself if appropriate." >&2
    fi
done
exit 0

%preun
if [ $1 -eq 0 ]; then
    rm -rf /usr/share/zabbix/ui/modules/holoztek_overlay_radar_chart 2>/dev/null || true
    rm -rf /usr/share/zabbix/modules/holoztek_overlay_radar_chart 2>/dev/null || true
fi

%changelog
* Mon Dec 14 2026 HOLOZTEK <ttake-55@users.noreply.github.com> - 1.0.1-0
- manifest.json に author（HOLOZTEK）と description を追加し、Zabbix のモジュール一覧に
  製作者と説明を表示する（issue #23）。
- モジュール ID を overlay-radarchart から holoztek_overlay_radar_chart に変更し、
  配置先ディレクトリ・名前空間・JS クラス・アクション名・翻訳ドメインを追随（issue #25）。
  既存ダッシュボードのウィジェットは新しい ID で配置し直す必要がある。
- パッケージ名を zabbix-widget-overlay-radarchart から zabbix-widget-overlay-radar-chart に
  変更（Obsoletes/Provides により旧パッケージから更新可能・issue #25）。
- 暗いテーマで読みにくかった配色を修正（issue #26）。軸名・断面のホスト名・ホスト数・
  ページ番号・操作ボタンは、ウィジェット本文の文字色に従う。断面のカードは背景を透明にし、
  薄い枠を付ける。欠測の色・系列の色・平均線などの設定と計算は変えない。

* Sun Dec 13 2026 HOLOZTEK <ttake-55@users.noreply.github.com> - 1.0.0-0
- 初回公開版（issue #18）。
- 平均値の計算を変更：集団平均・期間平均とも、軸ごとに欠測（アイテムなし・値なし・
  期間内データなし）のホストを母数から除外する（従来は 0 として計算）。実測値 0 は
  含める。全ホストが欠測の軸はツールチップに「値なし」と表示し、全軸で欠測の場合は
  平均値を表示しない。
- 同梱の Apache ECharts 6.1.0 の LICENSE（Apache License 2.0 全文）・NOTICE・
  LICENSE-d3 を licenses/echarts/ に同梱し、NOTICE・THIRD_PARTY_NOTICES.md を更新。
- パッケージのライセンス表記に、ECharts が含む d3.js 由来部分（BSD-3-Clause）と
  tslib（0BSD）を追加。
- README（英日）を公開用の内容に更新。

* Sun Dec 13 2026 HOLOZTEK <ttake-55@users.noreply.github.com> - 0.4.8-0
- issue #15 対応: ライセンスを Proprietary から MIT に変更（LICENSE・README）。
  同梱の Apache ECharts / ZRender は Apache License 2.0 のまま。

* Sat Nov 28 2026 HOLOZTEK <ttake-55@users.noreply.github.com> - 0.4.7-0
- issue #11 対応: 積層ロールの設定を「対象・軸・表示・データ」の4タブに整理。
  入力エラー時は該当タブを開き、項目（軸は一覧の行）を赤で示す。
- 軸一覧をタブの全幅で表示し、ホスト名付きのアイテム列・複製操作を追加。
- 断面の設定を一画面に整理（参照元ウィジェット・列数・行数）。
- 値がない軸のラベル色を設定可能にし、既定を薄いグレーに変更（断面にも反映）。
- 断面カードで真下の軸ラベルを3行まで表示し、カード枠で切れないようにした。
- ホスト数の表示を積層・断面とも「3/7 ホスト」（全ホスト表示時は「7 ホスト」）に統一し、
  ホバーで「7ホスト中3ホストを表示」を表示。断面は全ページ合計で数える。
- README を英語版・日本語版に分け、パッケージに README.ja.md を追加。
- 表示タブを描画対象ごとの5行（初期表示・ホスト・グリッド線・平均値・値がない軸のラベル）にまとめ、
  各入力の直前に項目名を表示。幅が足りないときは「項目名＋入力＋単位」の単位で折り返す。
- 軸一覧でラベル列とアイテム列の間に余白を設け、アイテム名は … で省略してホバーで全文を表示。
  操作アイコン（編集・複製・削除）をリンク色にし、名前のツールチップを表示。
- 「ホストあたりの最小有効メトリック数」を「最小有効軸数」に改め、最新値取得の警告閾値とともに説明を追加。
- 設定ダイアログの幅をタブ間で統一（軸タブでダイアログが広がらないようにした）。
  軸一覧はラベル・範囲・方向・操作に必要な幅を確保し、残りをアイテム列に割り当てる。
- 表示タブの色指定を「色」「ラベル色」の文字なしのパレットに改め、パレットの左端を揃えた
  （ツールチップと読み上げ名に項目名を設定）。平均値は「線幅・線種・点の大きさ」の順に変更。
- 積層・断面のエラーメッセージ（値のあるホストがない等）が表示されず、前回のチャートと
  ホスト数が残っていた不具合を修正（ナビゲーターで値のないグループへ切り替えた場合など）。

* Sat Nov 28 2026 HOLOZTEK <ttake-55@users.noreply.github.com> - 0.4.6-0
- issue #9 対応: 積層ロールの凡例とチャートの間に区切り線を追加。
- 凡例の行数ボタンを＋／−の丸ボタンに変更し、各行の文字の中心に揃えた。
  ＋と−の間は破線でつなぐ。
- 設定画面で期間が「ダッシュボード」でもウィジェット・開始・終了が表示される
  不具合を修正（期間の表示切り替えを Zabbix 標準に準拠）。

* Tue Nov 17 2026 HOLOZTEK <ttake-55@users.noreply.github.com> - 0.4.5-0
- レビュー issue #6 対応: アイテムの最大値に 0 を指定すると 100 として描画される
  不具合を修正（未設定・空欄のときだけ既定値 100 を使う）。
- 最小値・最大値に 1e309 のような有限でない値や、差が有限に収まらない範囲を
  指定できないように検証を追加（アイテム編集ダイアログとウィジェット保存の両方）。

* Sat Nov 14 2026 HOLOZTEK <ttake-55@users.noreply.github.com> - 0.4.4-0
- zabbix-widget-radar-chart で追加された設定機能を移植。
  アイテムごとの最小値・軸方向（通常／反転）と min < max の保存時検証、
  Data limits（History 取得行数上限・描画負荷の警告閾値）を追加。
- 積層ウィジェット上部の積層/断面切り替えボタンを削除（ホストごとの表示は
  断面ロールのウィジェットで行う）。Grid 設定は断面ロールでのみ表示。

* Sat Nov 14 2026 HOLOZTEK <ttake-55@users.noreply.github.com> - 0.4.3-0
- Zabbix 8.0 の設定画面でアイテムの追加・編集・削除・並べ替えが一覧と
  プレビューに即時反映されない不具合を修正（8.0 で廃止された
  ZABBIX.Dashboard.reloadWidgetProperties() の代わりに CWidgetForm の
  再読み込み要求を使う。7.0 の動作は従来どおり）。
- README のインストール手順・動作環境を現行パッケージに合わせて修正。

* Sat Oct 03 2026 claude <noreply> - 0.4.2-0
- Zabbix 8.0（8.0.0rc1以降）対応: ウィジェット設定画面がHTTP 500（8.0で廃止された
  PHP定数 ZBX_STYLE_COLOR_PICKER / クラス CColor の参照）やJSエラー（jQuery colorpicker の廃止、
  設定フォームIDの widget-dialogue-form → widget-form 変更）で動作しない不具合を修正。
  Zabbix 7.0 では従来の処理を使い、8.0以降は <z-color-picker> / CColorPicker と
  新しいフォームIDを使う。Zabbix 7.0 系での動作は従来と同一。

* Fri Oct 02 2026 claude <noreply> - 0.4.1-0
- RPMのPHP依存を「php >= 8.3」から「(php >= 8.3 or php-common >= 8.3)」に変更。
  phpメタパッケージを伴わない環境（PHP 8.3→8.4への切替時など、php8.4-common等のみが
  入っている状態）で依存性の欠如エラーになる問題を修正。最小PHPバージョン(8.3)は変更なし

* Sun Sep 13 2026 claude <noreply> - 0.4.0-0
- 積層（Stacked）ロールに新規フィールド「データソース」を追加し、従来の「固定アイテム」
  （ホスト欄＋アイテム設定）に加えて「Metric Navigator」を選択可能に（両者は排他）
- Metric Navigator モードでは Metric Navigator ウィジェットの mn_selection ブロードキャスト
  （対象ホスト × Metric の組み合わせと itemid）をそのまま使用し、アイテムキーの再解決は行わない。
  ホストの並びは metrics[] → targets[] の順で安定生成し、ホスト表示名は mn_selection の
  hosts[] マップ（Metric Navigator v0.2.2 以降）から取得
- Metric Navigator モードの軸（Max value）は、アイテムごとの管理者設定が存在しないため動的算出。
  軸最小値は常に0固定（負値は本フェーズ非対応）。軸上限は Metric 単位で算出し全ホスト共通
  （ホストごとに異なる軸は使わない）。単位が「%」の場合は observed_max が100以下なら軸100固定、
  100を超える場合は実データをクリップしないよう Nice Ceiling で拡張。「%」以外は常に
  Nice Ceiling（人が読みやすいキリのよい値へ切り上げ。例: 8.7→10 / 47→50 / 66→70程度 /
  289→300程度 / 1730→2000程度）を使用。observed_max の算出は null/NaN/Infinity等の非有限値を
  除外した有効値のみが対象で、有効値が1件もない・0以下の場合のみフォールバック（%は100、それ
  以外は1。0が軸上限になることはない）。軸は「現在のSelection＋現在の期間」に対して固定され、
  断面（Cross section）側は積層側の算出結果を純粋にミラーするだけで独自の再計算を行わないため、
  断面の表示ページ（時点）切替だけでは軸は動かない。ヘッドルーム等の過度な補正は行わない
  （ECharts本体・同梱バンドル・姉妹ウィジェットのいずれにも再利用できるNiceスケール算出処理が
  存在しないことを確認したため、本ウィジェット内に小さなhelperとして新規実装）
- 選択された Metric が3未満（CWidgetFieldItems::MIN_ITEMS と同じ閾値）の間は専用メッセージを
  表示し描画を行わず、3以上になった時点で自動的に描画へ復帰（Metric Navigator 側の選択数自体には
  制限を設けない）
- 新規フィールドクラス CWidgetFieldMultiSelectBroadcastSource / ...View を、Overlay Linechart
  と同様にコンストラクタ引数（ブロードキャスト型・ラベル文言）でパラメータ化し、orc_snapshot
  （断面ロール用）と mn_selection（Metric Navigator用）の両方で共用できるように変更
- 集団期間平均（Time average）算定ロジックを fetchTimeAverages() として共通ヘルパー化し、
  固定アイテムモード・Metric Navigatorモードの双方から呼び出す形にリファクタリング
  （算定結果・挙動に変更なし）
- クライアント側（class.widget.js）に revision ガードを追加し、Metric Navigator からの
  非同期応答が旧い revision の場合は描画を破棄するように変更（Overlay Linechartと同様）
- 申し送り: 本フェーズの指示書内で「軸の最小値・方向反転・正規化は本ウィジェットの既存機能」と
  記載されていたが、これらは別ウィジェット zabbix-widget-radar-chart 固有の機能であり、
  overlay-radarchart には実装が存在しないことを確認。本フェーズでは新規実装せず対象外とした
- 本リリース（v0.3.0以来初のリリース）から、2026-08-09以降の標準工程に合わせて
  DEB梱包（190/191向け debian/ 一式）を新設。RPMも単一noarchファイル形式に統一
  （`_rpmfilename` から `%{dist}` を除去、el9/el10個別ビルド廃止）
- 積層（Stacked）ロールの設定画面に新規フィールド「ホストあたりの最小有効メトリック数」
  （min_available_metrics、既定値1、最大値は CWidgetFieldItems::MAX_ITEMS を流用）を追加。
  ホストごとの「有効Metric数」（対象/itemが存在し、かつ値が有限・非null・非NaNで取得できている
  軸の数）がこの設定値未満のホストを、レーダー描画対象から除外する表示側フィルター。判定は
  欠損値補正（0埋め）が適用される前の状態（no_data_indices）で行うため、補正によって表示対象
  資格が水増しされることはない。固定アイテムモード・Metric Navigatorモードの両方に同一ロジック
  で適用（js-row-mn-only ではなく js-row-stacked-only）
- 本フィルターは doActionStacked() / doActionMetricNavigator() の $chart_hosts 構築直後、
  Metric Navigatorモードでは軸上限（Dynamic Axis Scale の max_val）自動算出ループより前に適用。
  これにより、除外されたホストの極端な値が可視レーダーの軸スケールを圧縮することを防ぐ
- 3以上のMetricが選択されていても、本フィルター適用後に対象ホストが0件になった場合は
  専用の空状態メッセージ（respondError() 経由）を表示し、既存のレーダー描画をクリアする。
  Radar全体の「Metric 3未満は描画しない」ルールとは独立した別ルールであり、混同しない
- 断面（Cross section）は本フィルターを独自に再実装せず、積層側が確定した表示対象ホスト集合を
  orc_snapshot ブロードキャスト経由でそのままミラー（class.widget.js の変更は不要と確認）。
  グリッド・ページング（最終ページのグリッド固定を含む）はフィルター後のホスト数で算定される
- ロケール文字列を追加（"Minimum available metrics per host" /
  "No hosts have enough available metrics to display."）。README.md（機能・制約事項・設定項目）
  も更新

* Sun Jul 12 2026 claude <noreply> - 0.3.0-0
- 積層（Stacked）／断面（Cross section）を設定画面の「役割」フィールドで選択する構成に変更。
  v0.2.0のツールバー上ランタイムトグルは廃止し、同一モジュールの2インスタンスを配置してつなぐ
  構造に変更（例: Tree Navigator → 積層インスタンス → 断面インスタンス）
- 積層インスタンスは表示状態（対象ホスト・色・凡例マスク状態・点/線/面トグル・平均オーバーレイ・
  期間）が変化するたびに、新規ブロードキャスト型 orc_snapshot として常時ブロードキャスト
- 断面インスタンスは新規フィールド「参照元ウィジェット」（source_ref）で積層インスタンスを選択し、
  受信したスナップショットをそのままミラー表示。断面自身はホスト/アイテム/スタイル等を設定しない
  （グリッド列数・行数のみ断面自身の設定として保持）
- 積層側で凡例からマスクしたホストは、断面側では除外せずグレーアウト表示（is-masked）で維持
- 新規フィールドクラス CWidgetFieldMultiSelectBroadcastSource / ...View を追加（コアの
  CWidgetFieldMultiSelectOverrideHost と同様、手動選択不可・ブロードキャスト参照のみのUI）
- 不具合修正: source_ref フィールドの検証ルールがID型チェックを要求しており、ブロードキャスト
  経由のオブジェクト値を「1以上の数字で指定してください」と誤って拒否していた問題を修正
  （API_ANY を許容するよう getValidationRules() を修正）
- 不具合修正: 断面表示のツールチップで、アイテム軸の取り違えにより値・単位が別の軸のものと
  入れ替わって表示される場合があった問題を修正（自前で推測していた中心座標・軸角度の算出をやめ、
  ECharts の RadarCoordinateSystem が内部で保持する実際の cx/cy と各軸角度をそのまま使用するよう
  #attachAxisTracker() を書き直し、ECharts自身のpointToData()と同じ角度規約に統一）
- 設定画面の項目追加・並べ替え直後に稀に発生し得た、隠しフィールドのインデックスずれ
  （フォーム直下に一時的に追加される items[N][...] がリネーム対象から漏れる場合があった問題）
  を修正

* Sun Jul 12 2026 claude <noreply> - 0.2.0-0
- 積層/断面表示切り替え機能を追加（ツールバーのトグルで、単一チャートへの重ね合わせ表示と、
  ホストごとの個別レーダーチャートをグリッド表示する断面表示を切り替え可能。列数・行数を設定画面
  で指定、ホスト数が容量を超える場合はページング）
- 平均オーバーレイのスタイル（色・線の太さ・点の大きさ・線種（実線/破線））を各ホストのスタイル
  設定とは独立して設定画面から制御可能に（初期値: 色666699・太さ2・点サイズ3・破線）
- 断面表示時、平均オーバーレイが実データを覆い隠さないよう描画順を調整（実ホストの値を平均より
  手前に表示）
- 設定画面の一部の文言（線種プルダウンの「実線」「破線」）が日本語化されていなかった不具合を修正

* Sun Jul 12 2026 claude <noreply> - 0.1.3-0
- アイテムのマッチングロジックをキー（key_）基準からアイテム名（name）基準に変更
  （テンプレート・ホストの所属を無視し、アイテム名でのみマッチング）
- 同一ホスト内でアイテム名が重複する場合はアイテムIDが若番の方を採用

* Sat Jul 11 2026 claude <noreply> - 0.1.2-0
- 集団平均・集団期間平均のオーバーレイ表示機能を追加（ツールバーのプルダウンで
  非表示/集団平均/期間平均を切り替え、既存のホスト別表示に重ねて破線ポリゴンを表示）
- 集団期間平均は候補ホスト群（凡例の非表示フィルタとは独立）の期間平均を算出：
  期間2時間未満はHistory、2時間以上はTrend（num重み付け）から算出し、ホスト間で単純平均
- 凡例でホストを非表示にしても平均値は再計算されず、データセット全体を示し続ける

* Sat Jul 11 2026 claude <noreply> - 0.1.1-0
- 凡例をカスタムHTML実装に置き換え（行数増減・ページング・フィルタ状態の自動更新間永続化・リセットアイコン）
- ウィジェット上部に点/線/面の表示切り替えチェックボックスを追加（全ホスト共通）
- 設定画面に点/線/面の初期表示チェックボックスを追加（横並び1行レイアウト）

* Sat Jul 11 2026 claude <noreply> - 0.1.0-0
- 初回リリース（zabbix-widget-radar-chart 0.1.3をベースに新規作成）
- 複数ホストのレーダーチャートを1枚のチャートに透過重ね合わせ表示
- ホストグループ / 個別ホスト / ホストパターン（ワイルドカード）によるホスト指定
- Tree Navigator / Topology Navigator とのホストグループ連動
- アイテムごとに最新値を表示（v0.1.0時点では最新値のみ対応）
- データなしアイテムの軸ラベルを赤色で表示
- 頂点ホバーで値・単位・収集時刻をツールチップ表示
- 日本語 / 英語ロケール対応
