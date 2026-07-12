%define _rpmfilename %%{NAME}-%%{VERSION}%{dist}.%%{ARCH}.rpm
Name:           zabbix-widget-overlay-radarchart
Version:        0.3.0
Release:        0
Summary:        Overlay Radar Chart widget for Zabbix dashboard
License:        Proprietary
BuildArch:      noarch
Requires:       php >= 8.3
Requires:       php-fpm >= 8.3

%description
Zabbix dashboard widget that overlays multiple host item values
onto a single radar chart with transparency, to help identify
outliers and deviations from the norm at a glance.

Features:
- Overlays multiple hosts' radar charts onto a single chart (transparent fill)
- Role field (Stacked / Cross section) lets a Stacked instance broadcast its live
  display state (hosts, colors, masking, style, average overlay) to one or more
  Cross section instances, which mirror it as a per-host grid of individual radar
  charts (configurable columns/rows, with paging) without any host/item config of
  their own
- Custom legend with row count control, paging, and filter reset (filter state
  persists across widget auto-refresh)
- Point/line/area visibility toggles (applies to all hosts uniformly)
- Population average / period average overlay (dropdown selectable; independent
  of legend host masking), with independently configurable style (color, line
  width, point size, solid/dashed line) separate from per-host styling
- Flexible host selection: host groups, individual hosts, or host patterns (wildcard)
- Integration with Tree Navigator / Topology Navigator via host group linkage
- Latest value only per item (v0.1.x scope)
- Numeric items only (float and unsigned integer); non-numeric items are rejected
- Hover tooltip showing value, unit, and collection time
- Japanese and English locale support

%prep
# nothing

%install
SRCDIR=%{_sourcedir}/zabbix-widget-overlay-radarchart
STAGEDIR=%{buildroot}/usr/share/zabbix-widget-overlay-radarchart

install -d ${STAGEDIR}/actions
install -d ${STAGEDIR}/assets/css
install -d ${STAGEDIR}/assets/js
install -d ${STAGEDIR}/includes
install -d ${STAGEDIR}/locale/ja_JP/LC_MESSAGES
install -d ${STAGEDIR}/locale/en_US/LC_MESSAGES
install -d ${STAGEDIR}/views

install -m 644 ${SRCDIR}/LICENSE                                                    ${STAGEDIR}/
install -m 644 ${SRCDIR}/NOTICE                                                     ${STAGEDIR}/
install -m 644 ${SRCDIR}/README.md                                                  ${STAGEDIR}/
install -m 644 ${SRCDIR}/THIRD_PARTY_NOTICES.md                                     ${STAGEDIR}/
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
install -m 644 ${SRCDIR}/locale/ja_JP/LC_MESSAGES/overlay-radarchart.po                   ${STAGEDIR}/locale/ja_JP/LC_MESSAGES/
install -m 644 ${SRCDIR}/locale/ja_JP/LC_MESSAGES/overlay-radarchart.mo                   ${STAGEDIR}/locale/ja_JP/LC_MESSAGES/
install -m 644 ${SRCDIR}/locale/en_US/LC_MESSAGES/overlay-radarchart.po                   ${STAGEDIR}/locale/en_US/LC_MESSAGES/
install -m 644 ${SRCDIR}/locale/en_US/LC_MESSAGES/overlay-radarchart.mo                   ${STAGEDIR}/locale/en_US/LC_MESSAGES/
install -m 644 ${SRCDIR}/views/item.edit.js.php                                     ${STAGEDIR}/views/
install -m 644 ${SRCDIR}/views/item.edit.php                                        ${STAGEDIR}/views/
install -m 644 ${SRCDIR}/views/widget.edit.js.php                                   ${STAGEDIR}/views/
install -m 644 ${SRCDIR}/views/widget.edit.php                                      ${STAGEDIR}/views/
install -m 644 ${SRCDIR}/views/widget.view.php                                      ${STAGEDIR}/views/

%files
/usr/share/zabbix-widget-overlay-radarchart/

%post
if [ -d /usr/share/zabbix/ui/modules ]; then
    ZBXMODDIR=/usr/share/zabbix/ui/modules
elif [ -d /usr/share/zabbix/modules ]; then
    ZBXMODDIR=/usr/share/zabbix/modules
else
    echo "Warning: Zabbix modules directory not found. Skipping module installation." >&2
    exit 0
fi

SRCSTAGE=/usr/share/zabbix-widget-overlay-radarchart
MODDIR=${ZBXMODDIR}/overlay-radarchart

rm -rf "${MODDIR}"
mkdir -p "${MODDIR}"
cp -rp "${SRCSTAGE}/." "${MODDIR}/"

%preun
if [ $1 -eq 0 ]; then
    rm -rf /usr/share/zabbix/ui/modules/overlay-radarchart 2>/dev/null || true
    rm -rf /usr/share/zabbix/modules/overlay-radarchart 2>/dev/null || true
fi

%changelog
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
