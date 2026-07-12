# Overlay Radar Chart Widget for Zabbix

複数のホストのアイテム値を1枚のレーダーチャートに透過重ね合わせ表示し、特異点・外れ値・平均からの逸脱を把握しやすくするウィジェットです。ホストグループナビゲーターと連携し、任意のアイテムを3〜8つ軸として設定できます。

> **v0.2.x スコープ**: 各アイテムの**最新値**の重ね合わせ表示に加え、集団平均・集団期間平均のオーバーレイ表示に対応しています（最大値・最小値は未実装）。

## 機能

- **複数ホストの重ね合わせ表示**: 1枚のレーダーチャートに全対象ホストの最新値を透過（半透明）重ね合わせ表示
- **積層/断面表示切り替え**: ウィジェット上部のトグルで、全ホストを1枚に重ね合わせる「積層」表示と、ホストごとに個別のレーダーチャートをグリッド表示する「断面」表示を切り替え可能。列数・行数は設定画面で指定でき、ホスト数がグリッド容量を超える場合はページングで閲覧
- **カスタム凡例**: 凡例クリックで個別ホストの表示/非表示を切り替え可能。行数増減アイコン・ページング・リセットアイコンを搭載し、フィルタ状態はウィジェット自動更新時も保持（ダッシュボードのリロードで初期状態に戻る）。積層表示時のみ表示
- **点/線/面の表示切り替え**: ウィジェット上部のチェックボックスで、全ホスト共通に点・線・面（塗りつぶし）の表示有無を制御可能
- **集団平均・集団期間平均のオーバーレイ**: ウィジェット上部のプルダウン（非表示/集団平均/期間平均）で、既存のホスト別表示に平均値ポリゴンを重ねて表示可能（積層・断面いずれのモードでも表示）。凡例でのホスト非表示フィルタとは独立して、候補ホスト群全体（全欠損ホスト非表示フィルタは適用）から算定
  - 集団平均: チャートに表示中の各ホストの最新値から算定
  - 集団期間平均: 各ホスト・各アイテムについてダッシュボードの指定期間の平均値を算定し（期間2時間未満はHistory、2時間以上はTrend）、ホスト間で単純平均
  - 平均オーバーレイのスタイル（色・線の太さ・点の大きさ・線種）は各ホストのスタイル設定とは独立して設定画面から制御可能（初期値: 色 #666699、太さ2、点サイズ3、破線）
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
| Zabbix | 7.0 以上 |
| PHP | **8.3 以上**（8.0 系では PHP エンジンの既知バグにより SIGSEGV が発生します） |
| OS | Rocky Linux 9 / Rocky Linux 10（その他 RHEL 系 Linux） |

> **注意**: PHP 8.0.x はダッシュボード描画時に複数ウィジェットのフォーム処理が並行実行される際、PHP エンジン内で SIGSEGV（セグメンテーション違反）が発生し、PHP-FPM ワーカーがクラッシュすることが確認されています。PHP 8.3 以上へのアップグレードで解消されます。

## 制約事項

- **数値アイテムのみ**: float（小数）および unsigned integer（符号なし整数）型のアイテムのみ使用できます。文字列・テキスト・ログ型は選択不可です。
- **ホストグループとホストパターンの併用**: `Host groups` と `Host patterns` を両方指定した場合、ホストパターンの検索範囲がホストグループでスコープ限定されます（OR マージではありません）。
- **最大値・最小値は未実装**: v0.2.x時点では平均（集団平均・集団期間平均）のみ対応しています。集計期間（Time period）はホスト取得・ツールチップの補助表示に加え、集団期間平均の算定にも使用されます。

## インストール

### RPM パッケージ（推奨）

```bash
# Rocky Linux 9 (el9)
rpm -ivh zabbix-widget-overlay-radarchart-0.2.0.el9.noarch.rpm

# Rocky Linux 10 (el10)
rpm -ivh zabbix-widget-overlay-radarchart-0.2.0.el10.noarch.rpm
```

インストール後、Zabbix フロントエンドの **管理 → モジュール** からモジュールを有効化してください。

### 手動インストール

```bash
cp -r zabbix-widget-overlay-radarchart /usr/share/zabbix/modules/overlay-radarchart
```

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
| Host groups | 対象ホストグループ（ナビゲーター連動または直接指定） |
| Hosts | 対象ホスト（直接指定） |
| Host patterns | ホスト名パターン（`*` でワイルドカード指定）。Host groups 指定時はそのグループ内に限定 |
| Items | 表示アイテム（3〜8個、数値型のみ）。各アイテムにラベル・最大値を設定 |
| Grid | 断面表示のグリッド列数・行数（各1〜6、既定3列×2行） |
| Style | 線の太さ・点の大きさ・重ね合わせの不透明度・チャート（軸線）の色と太さ・点/線/面の初期表示 |
| Average style | 平均オーバーレイの色・線の太さ・点の大きさ・線種（実線/破線）。各ホストのStyle設定とは独立（既定値: 色 #666699、太さ2、点サイズ3、破線） |
| Time period | 表示期間（ダッシュボードの時間軸と連動） |

## ライセンス

商用ライセンス（詳細は LICENSE ファイルを参照）

無断の再配布を禁じます。

このソフトウェアは Apache ECharts（Apache License 2.0）を同梱しています。詳細は NOTICE および THIRD_PARTY_NOTICES.md を参照してください。
