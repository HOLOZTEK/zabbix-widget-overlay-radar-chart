# Overlay Radar Chart Widget for Zabbix

複数のホストのアイテム値を1枚のレーダーチャートに透過重ね合わせ表示し、特異点・外れ値・平均からの逸脱を把握しやすくするウィジェットです。ホストグループナビゲーターと連携し、任意のアイテムを3〜8つ軸として設定できます。

> **v0.2.x スコープ**: 各アイテムの**最新値**の重ね合わせ表示に加え、集団平均・集団期間平均のオーバーレイ表示に対応しています（最大値・最小値は未実装）。**v0.4.0 で積層ロールに「データソース」設定を新設し、`mn_selection` ブロードキャスト（Metric Navigator）を下流入力として受け取れるようにしました。** Metric Navigator モードでは、対象ホスト × Metric の組み合わせと `itemid` をペイロードからそのまま使い、アイテムキーの再解決は一切行いません（固定アイテム指定とは排他）。Metric Navigator モードの軸は、アイテムごとの管理者設定が無いため**動的算出**です：軸最小値は常に0固定（負値は本フェーズ非対応）、軸上限は Metric 単位で算出し全ホスト共通。単位が `%` の場合は観測最大値（observed_max）が100以下なら軸100固定・100を超える場合は実データをクリップしないよう拡張し、`%` 以外は常に「Nice Ceiling」（人が読みやすいキリのよい値への切り上げ。例: 8.7→10、47→50、289→300程度）を使用します。軸は「現在のSelection＋現在の期間」に対して固定され、断面（Cross section）側の表示ページ（時点）切替だけでは再計算されません。軸方向反転・集計方法選択は本フェーズの対象外です（別ウィジェット `zabbix-widget-radar-chart` 固有の機能）。

## 機能

- **複数ホストの重ね合わせ表示**: 1枚のレーダーチャートに全対象ホストの最新値を透過（半透明）重ね合わせ表示
- **積層/断面表示切り替え**: ウィジェット上部のトグルで、全ホストを1枚に重ね合わせる「積層」表示と、ホストごとに個別のレーダーチャートをグリッド表示する「断面」表示を切り替え可能。列数・行数は設定画面で指定でき、ホスト数がグリッド容量を超える場合はページングで閲覧
- **カスタム凡例**: 凡例クリックで個別ホストの表示/非表示を切り替え可能。行数増減アイコン・ページング・リセットアイコンを搭載し、フィルタ状態はウィジェット自動更新時も保持（ダッシュボードのリロードで初期状態に戻る）。積層表示時のみ表示
- **点/線/面の表示切り替え**: ウィジェット上部のチェックボックスで、全ホスト共通に点・線・面（塗りつぶし）の表示有無を制御可能
- **集団平均・集団期間平均のオーバーレイ**: ウィジェット上部のプルダウン（非表示/集団平均/期間平均）で、既存のホスト別表示に平均値ポリゴンを重ねて表示可能（積層・断面いずれのモードでも表示）。凡例でのホスト非表示フィルタとは独立して、候補ホスト群全体（全欠損ホスト非表示フィルタは適用）から算定
  - 集団平均: チャートに表示中の各ホストの最新値から算定
  - 集団期間平均: 各ホスト・各アイテムについてダッシュボードの指定期間の平均値を算定し（期間2時間未満はHistory、2時間以上はTrend）、ホスト間で単純平均
  - 平均オーバーレイのスタイル（色・線の太さ・点の大きさ・線種）は各ホストのスタイル設定とは独立して設定画面から制御可能（初期値: 色 #666699、太さ2、点サイズ3、破線）
- **Metric Navigator データソース**（積層ロール）: 設定画面の「データソース」で「Metric Navigator」を選ぶと、Metric Navigator ウィジェットが確定した「対象ホスト × Metric」の組み合わせを `mn_selection` ブロードキャストから受け取り、そのまま描画する。`itemid` はペイロードのものを使用し、Overlay Radar Chart 側でアイテムキーの再解決・探索は行わない。ホストの並びは `metrics[] → targets[]` の順で安定生成され、ホスト表示名は `mn_selection` の `hosts[]` マップ（Metric Navigator v0.2.2 以降）から取得する。軸（Metric）が3未満の間はレーダーとして意味のある描画ができないため専用メッセージを表示し、3以上になった時点で自動的に描画へ復帰する。「固定アイテム」モード（従来のホスト欄＋アイテム設定）とは排他
- **Metric Navigator モードの動的軸スケール**: 軸最小値は常に0固定（負値非対応）。軸上限（Max value）は Metric 単位で自動算出し、同一 Metric の全ホストで共通（ホストごとに異なる軸にはならない）。単位が `%` の場合、観測最大値が100以下なら軸は100固定、100を超える場合のみ実データをクリップしないよう拡張。`%` 以外の単位は常に「Nice Ceiling」（人が読みやすいキリのよい値への切り上げ、例: 8.7→10 / 47→50 / 289→300程度）で算出する。有効なデータが無い・0以下の場合のみフォールバック（`%` は100、それ以外は1）。軸は現在のSelection＋現在の描画期間に対して固定され、断面（Cross section）側で表示ページ（時点）だけを切り替えても軸は再計算されない（断面は積層側の算出結果を純粋にミラーするのみ）。「固定アイテム」モードの Max value（管理者設定）には一切影響しない
- **ホストあたりの最小有効メトリック数（Minimum available metrics per host）**: 選択した Metric（軸）のうち、対象/値が実際に取得できている軸数（＝有効Metric数）が設定値未満のホストを、レーダー描画対象から除外する設定（積層ロールの設定画面、既定値1・最大値はレーダーの最大軸数と同じ）。異種OSのホストなどをまとめて選んだ際、ほとんどデータを持たないホストまでレーダー化されてしまう問題に対応するための表示側フィルターで、Metric Navigator の Selection 自体は変更しない。有効Metric数は欠損補正（0埋め）より前の状態で判定するため、補正によって表示対象資格が水増しされることはない。Metric Navigator モード・固定アイテムモードの両方に同一ロジックで適用され、断面（Cross section）はこのフィルター後のホスト集合をそのままミラーする（グリッド・ページングも除外後のホスト数で再計算）。動的軸スケールの軸上限算出も、このフィルターで除外された後のホスト集合のみを対象とする。3以上選択時でも該当ホストが0件になった場合は、専用の空状態メッセージを表示する
- **柔軟なホスト指定**: ホストグループ / 個別ホスト / ホストパターン（ワイルドカード対応）の3方式
- **ナビゲーター連動**: Tree Navigator / Topology Navigator などのホストグループナビゲーターとリンク可能
- **数値アイテムのみ対応**: float および unsigned integer 型のアイテムのみ選択可能
- **データなし表示**: 表示中の全ホストで値が取得できないアイテムの軸ラベルを赤色で表示
- **ホバーツールチップ**: 頂点にカーソルを合わせるとホスト名・値・単位・収集時刻を表示
- **全欠損ホスト非表示**: すべてのアイテムにデータがないホストをトグルボタンで非表示にする
- **スタイルカスタマイズ**: 線の太さ・点の大きさ・重ね合わせの不透明度・チャート（軸線）の色とサイズ、点/線/面の初期表示を設定
- 日本語 / English ロケール対応

## 動作環境

| 項目 | 要件 |
|------|------|
| Zabbix | 7.0 以上（7.0.32 / 8.0.0 で動作確認） |
| PHP | **8.3 以上**（8.0 系では PHP エンジンの既知バグにより SIGSEGV が発生します） |
| OS | Rocky Linux 9 / Rocky Linux 10（RPM）、Ubuntu 22.04 / Ubuntu 24.04（DEB） |

> **注意**: PHP 8.0.x はダッシュボード描画時に複数ウィジェットのフォーム処理が並行実行される際、PHP エンジン内で SIGSEGV（セグメンテーション違反）が発生し、PHP-FPM ワーカーがクラッシュすることが確認されています。PHP 8.3 以上へのアップグレードで解消されます。

## 制約事項

- **数値アイテムのみ**: float（小数）および unsigned integer（符号なし整数）型のアイテムのみ使用できます。文字列・テキスト・ログ型は選択不可です。
- **ホストグループとホストパターンの併用**: `Host groups` と `Host patterns` を両方指定した場合、ホストパターンの検索範囲がホストグループでスコープ限定されます（OR マージではありません）。
- **最大値・最小値は未実装**: v0.2.x時点では平均（集団平均・集団期間平均）のみ対応しています。集計期間（Time period）はホスト取得・ツールチップの補助表示に加え、集団期間平均の算定にも使用されます。
- **Metric Navigator モードは `mn_selection` に依存**: 同一ダッシュボード上に Metric Navigator ウィジェットが存在し、`hosts[]` を含む `mn_selection`（Metric Navigator v0.2.2 以降）をブロードキャストしている必要があります。Overlay Radar Chart 側ではアイテムキーの再解決を行わないため、ペイロードに `itemid` が無いセルは欠損（データなし）扱いになります。Metric Navigator モードでは `Host groups` / `Hosts` / `Host patterns` / `Items` は無視されます。選択された Metric が3未満の場合は描画されません（Metric Navigator 側の選択数自体には制限がありません）。軸方向反転・集計方法選択（最新値/最大値/最小値/平均値）には対応していません。
- **Metric Navigator モードの軸上限は自動算出のみ**: アイテムごとの管理者設定（Tag による axis_max 指定等）には対応していません。軸最小値は常に0固定です（負値を含むデータの軸表現は本フェーズの対象外）。
- **ホストあたりの最小有効メトリック数の既定値（1）でも動作が変わる場合があります**: 既定値1は従来の全欠損ホスト非表示フィルターに近い挙動ですが、有効Metricが0件（＝全軸データなし）のホストは既定値のままでも除外対象になるため、その点のみ既定値でも従来と挙動が変わる可能性があります。

## インストール

### RPM パッケージ（Rocky Linux 9 / 10 共通）

```bash
rpm -Uvh zabbix-widget-overlay-radarchart-<version>.noarch.rpm
```

### DEB パッケージ（Ubuntu 22.04 / 24.04）

```bash
dpkg -i zabbix-widget-overlay-radarchart_<version>_all.deb
```

パッケージは `/usr/share/zabbix/ui/modules`（存在する場合）または `/usr/share/zabbix/modules` に `overlay-radarchart` として配置されます。

インストール後、Zabbix フロントエンドの **管理 → モジュール** からモジュールを有効化してください。

### 手動インストール

```bash
# Zabbix フロントエンドのモジュールディレクトリに配置
#   /usr/share/zabbix/ui/modules（存在する場合。例: Zabbix 8.0 の RPM パッケージ）
#   /usr/share/zabbix/modules（上記が無い場合）
cp -r zabbix-widget-overlay-radarchart /usr/share/zabbix/ui/modules/overlay-radarchart
```

配置後、**管理 → モジュール** の「ディレクトリのスキャン」を実行し、モジュールを有効化してください。

## RPM ビルド手順

```bash
# ソースを SOURCES に配置
mkdir -p ~/rpmbuild/SOURCES ~/rpmbuild/SPECS
cp -r zabbix-widget-overlay-radarchart ~/rpmbuild/SOURCES/
cp zabbix-widget-overlay-radarchart/packaging/rpm/zabbix-widget-overlay-radarchart.spec ~/rpmbuild/SPECS/

# .mo ファイルのコンパイル（msgfmt が必要）
msgfmt ~/rpmbuild/SOURCES/zabbix-widget-overlay-radarchart/locale/ja_JP/LC_MESSAGES/overlay-radarchart.po \
  -o ~/rpmbuild/SOURCES/zabbix-widget-overlay-radarchart/locale/ja_JP/LC_MESSAGES/overlay-radarchart.mo
msgfmt ~/rpmbuild/SOURCES/zabbix-widget-overlay-radarchart/locale/en_US/LC_MESSAGES/overlay-radarchart.po \
  -o ~/rpmbuild/SOURCES/zabbix-widget-overlay-radarchart/locale/en_US/LC_MESSAGES/overlay-radarchart.mo

# RPM ビルド
rpmbuild -bb ~/rpmbuild/SPECS/zabbix-widget-overlay-radarchart.spec
```

## 設定項目

| 項目 | 説明 |
|------|------|
| Role | `Stacked`（積層・データ取得＋ブロードキャスト元）/ `Cross section`（断面・受信専用） |
| Data source widget | 断面ロール時のみ。参照元となる積層ウィジェットを指定 |
| Data source | 積層ロール時のデータ供給元。`固定アイテム`（既定・従来どおりのホスト欄＋アイテム設定）/ `Metric Navigator`（`mn_selection` から供給・排他） |
| Metric Navigator widget | 積層ロールで Data source = Metric Navigator のときのみ。参照元の Metric Navigator ウィジェットを指定 |
| Host groups | 積層ロール・固定アイテムモード時のみ。対象ホストグループ（ナビゲーター連動または直接指定） |
| Hosts | 積層ロール・固定アイテムモード時のみ。対象ホスト（直接指定） |
| Host patterns | 積層ロール・固定アイテムモード時のみ。ホスト名パターン（`*` でワイルドカード指定）。Host groups 指定時はそのグループ内に限定 |
| Items | 積層ロール・固定アイテムモード時のみ。表示アイテム（3〜8個、数値型のみ）。各アイテムにラベル・最大値を設定 |
| Grid | 断面表示のグリッド列数・行数（各1〜6、既定3列×2行） |
| Minimum available metrics per host | 積層ロール時のみ（固定アイテム・Metric Navigator 両モード共通）。有効Metric数がこの値未満のホストをレーダー描画対象から除外（1〜レーダー最大軸数、既定1） |
| Style | 線の太さ・点の大きさ・重ね合わせの不透明度・チャート（軸線）の色と太さ・点/線/面の初期表示 |
| Average style | 平均オーバーレイの色・線の太さ・点の大きさ・線種（実線/破線）。各ホストのStyle設定とは独立（既定値: 色 #666699、太さ2、点サイズ3、破線） |
| Time period | 表示期間（ダッシュボードの時間軸と連動） |

## ライセンス

商用ライセンス（詳細は LICENSE ファイルを参照）

無断の再配布を禁じます。

このソフトウェアは Apache ECharts（Apache License 2.0）を同梱しています。詳細は NOTICE および THIRD_PARTY_NOTICES.md を参照してください。
