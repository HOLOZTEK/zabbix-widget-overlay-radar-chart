# zabbix-widget-overlay-radarchart

[English](README.md) | 日本語

## 概要

Overlay Radar Chart は、複数ホストの数値メトリックを半透明のポリゴンとして1枚のレーダーチャートへ重ね合わせる Zabbix ダッシュボードウィジェットです。外れ値、特異な形状、集団平均からの逸脱をひと目で把握できます。

積層（Stacked）ロールのインスタンスがデータを取得・表示し、1つ以上の断面（Cross section）ロールのインスタンスが同じ状態をホスト別チャートのページ付きグリッドとしてミラーできます。積層ロールは、固定したホスト／アイテム指定、または Metric Navigator から受け取った「ホスト × Metric」の組み合わせをデータソースとして使用できます。

[最新リリース](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/tag/v0.4.5) | [RPM](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.5/zabbix-widget-overlay-radarchart-0.4.5.noarch.rpm) | [DEB](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.5/zabbix-widget-overlay-radarchart_0.4.5_all.deb)

## Overlay Radar Chart を使う理由

ホストごとに別々のチャートを確認する方法では、大規模な集団の比較が困難です。Overlay Radar Chart は、すべてのホストについて選択したメトリックを共通の軸へ重ね合わせ、孤立したピーク、不均衡なプロファイル、ほかのホストと異なる形状を見つけやすくします。

集団平均のオーバーレイを共通の基準として使いながら、ツールチップで取得値・単位・時刻を確認できます。さらに断面表示では、同じデータを再取得せず、ホスト別のチャートへ分離して確認できます。

## 機能

<table>
  <tr><th align="left" nowrap>機能</th><th align="left">説明</th></tr>
  <tr><td nowrap>複数ホストの重ね合わせ</td><td>対象となる全ホストのレーダーポリゴンを半透明で1枚のチャートへ重ね合わせます。</td></tr>
  <tr><td nowrap>積層／断面の2ロール</td><td>積層インスタンスをデータ・表示状態の送信元とし、1つ以上のページ付きホスト別グリッドへミラーします。</td></tr>
  <tr><td nowrap>2種類のデータソース</td><td>固定したホスト／アイテム、または Metric Navigator がブロードキャストする「ホスト × Metric」の選択を使用します。</td></tr>
  <tr><td nowrap>平均オーバーレイ</td><td>集団平均または集団期間平均を、ホスト別スタイルとは独立した表示設定で重ね合わせます。</td></tr>
  <tr><td nowrap>軸制御</td><td>固定アイテムモードではアイテムごとの最小値と通常／反転軸を使用し、Metric Navigator モードでは Metric ごとに全ホスト共通の動的な最大値を算出します。</td></tr>
  <tr><td nowrap>有効メトリック数フィルター</td><td>欠損値補正の前に、有効メトリック数が設定した閾値未満のホストを除外します。</td></tr>
  <tr><td nowrap>インタラクティブ表示</td><td>カスタム凡例、ホストの表示切り替え、ページング、リセット、点／線／面の切り替え、ツールチップ、欠損表示を提供します。</td></tr>
  <tr><td nowrap>ウィジェット連携</td><td>Tree Navigator、Topology Navigator、互換ウィジェットからホストグループを受信し、Metric Navigator から <code>mn_selection</code> を受信します。</td></tr>
  <tr><td nowrap>多言語対応</td><td>英語と日本語のユーザーインターフェース翻訳を同梱しています。</td></tr>
</table>

## 設定項目

| 項目 | 説明 |
|------|------|
| Role | `Stacked`（積層・データ取得＋ブロードキャスト元）/ `Cross section`（断面・受信専用） |
| Data source widget | 断面ロール時のみ。参照元となる積層ウィジェットを指定 |
| Data source | 積層ロール時のデータ供給元。`Fixed items` / `Metric Navigator`（`mn_selection` から供給・排他） |
| Metric Navigator widget | 積層ロールで Data source = Metric Navigator のときのみ。参照元の Metric Navigator ウィジェットを指定 |
| Host groups | 積層ロール・固定アイテムモード時のみ。対象ホストグループ（ナビゲーター連動または直接指定） |
| Hosts | 積層ロール・固定アイテムモード時のみ。対象ホスト（直接指定） |
| Host patterns | 積層ロール・固定アイテムモード時のみ。ホスト名パターン（`*` でワイルドカード指定）。Host groups 指定時はそのグループ内に限定 |
| Items | 積層ロール・固定アイテムモード時のみ。表示アイテム（3〜8個、数値型のみ）。各アイテムにラベル・最小値・最大値・軸方向（通常／反転）を設定 |
| Grid | 断面ロール時のみ。グリッド列数・行数（各1〜6、既定3列×2行） |
| Minimum available metrics per host | 積層ロール時のみ。有効Metric数がこの値未満のホストを描画対象から除外（既定1） |
| Data limits | `History rows`＝期間平均の History 取得行数上限（1,000〜1,000,000、既定50,000）/ `Latest fetch warning`＝ホスト数×軸数の警告閾値（10〜100,000、既定500） |
| Style | 線の太さ・点の大きさ・重ね合わせの不透明度・チャート軸の色と太さ・点／線／面の初期表示 |
| Average style | 平均オーバーレイの色・線の太さ・点の大きさ・実線／破線をホスト別スタイルとは独立して設定 |
| Time period | データ取得と集団期間平均にダッシュボードの期間を使用 |

## ダッシュボード連携

### 積層ロールと断面ロール

1つの積層インスタンスがデータ取得、複数ホストの重ね合わせ表示、現在の表示状態のブロードキャストを担当します。断面インスタンスは、この積層ウィジェットをデータソースとして選択し、フィルター後のホスト、色、軸定義、平均オーバーレイ、表示状態をホスト別チャートとしてミラーします。断面側のページ切り替えでは、表示ページだけが変わり、データの再取得や再計算は行いません。

### 固定アイテムモード

固定アイテムモードでは、ホストグループ、個別ホスト、ワイルドカードによるホストパターンで対象を指定し、3〜8個の数値アイテムを軸に使用します。各アイテムにラベル、最小値、最大値、通常／反転の軸方向を設定できます。値は `(値 - 最小値) / (最大値 - 最小値)` で正規化され、軸の範囲外はクリップされます。ツールチップには取得した実値を表示します。

最小値は最大値より小さくする必要があります。有限でない値や、差が有限値に収まらない範囲は、アイテム編集ダイアログまたはウィジェットの保存時に拒否されます。

### Metric Navigator モード

Metric Navigator モードでは、アイテムキーを再解決せず、`mn_selection` が提供する「ホスト × Metric」の組み合わせと `itemid` をそのまま使用します。並び順は `metrics[]` → `targets[]` の順で安定させ、表示名は Metric Navigator v0.2.2 以降が提供する `hosts[]` マップから取得します。

レーダーチャートの描画には3つ以上の Metric が必要です。軸の最小値は0固定です。`%` の Metric は観測値が100を超えるまで最大値を100とし、それ以外は人が読みやすい「Nice Ceiling」を使います。同じ Metric の最大値は全ホストで共通となり、現在の選択と期間に対して固定されます。

### 平均オーバーレイとフィルター

集団平均は、ホスト／アイテムごとの最新表示値を使います。集団期間平均は、ダッシュボード期間についてホスト／アイテムごとの平均を算出し、2時間未満では History、長い期間では Trend を使用したうえで、ホスト間の平均を算出します。平均オーバーレイは凡例によるホスト非表示とは独立していますが、全欠損ホストのフィルターは適用されます。

有効メトリック数フィルターは、表示用の欠損値補正より前に実行されます。閾値未満のホストは積層・断面の両方から除外され、動的軸の算出対象にも含まれません。

## 制約事項

- **数値アイテムのみ**: float（小数）および unsigned integer（符号なし整数）型のアイテムのみ使用できます。文字列・テキスト・ログ型は選択不可です。
- **ホストグループとホストパターンの併用**: `Host groups` と `Host patterns` を両方指定した場合、ホストパターンの検索範囲がホストグループでスコープ限定されます（OR マージではありません）。
- **集計方法（最大値・最小値）は未実装**: 平均（集団平均・集団期間平均）のみ対応しています。集計期間（Time period）はホスト取得・ツールチップの補助表示に加え、集団期間平均の算定にも使用されます。
- **Metric Navigator モードは `mn_selection` に依存**: 同一ダッシュボード上に Metric Navigator ウィジェットが存在し、`hosts[]` を含む `mn_selection`（Metric Navigator v0.2.2 以降）をブロードキャストしている必要があります。Overlay Radar Chart 側ではアイテムキーの再解決を行わないため、ペイロードに `itemid` が無いセルは欠損（データなし）扱いになります。Metric Navigator モードでは `Host groups` / `Hosts` / `Host patterns` / `Items` は無視されます。選択された Metric が3未満の場合は描画されません（Metric Navigator 側の選択数自体には制限がありません）。軸方向反転・集計方法選択（最新値/最大値/最小値/平均値）には対応していません。
- **Metric Navigator モードの軸上限は自動算出のみ**: アイテムごとの管理者設定（Tag による axis_max 指定等）には対応していません。軸最小値は常に0固定です（負値を含むデータの軸表現は本フェーズの対象外）。
- **ホストあたりの最小有効メトリック数の既定値（1）でも動作が変わる場合があります**: 既定値1は従来の全欠損ホスト非表示フィルターに近い挙動ですが、有効Metricが0件（＝全軸データなし）のホストは既定値のままでも除外対象になるため、その点のみ既定値でも従来と挙動が変わる可能性があります。

## 動作要件

- 対応バージョン: Zabbix 7.0／8.0
- 動作確認済み: Zabbix 7.0.32／8.0.0
- PHP 8.3 以上
- RPM パッケージ: Rocky Linux 9／10
- DEB パッケージ: Ubuntu 22.04／24.04
- Zabbix フロントエンドがサポートするブラウザ

> **PHP 8.0 に関する注意:** PHP 8.0.x では、ダッシュボード描画中に複数のウィジェットフォームを処理すると、既知の PHP エンジン不具合によって SIGSEGV が発生する場合があります。PHP 8.3 以上を使用してください。

## インストール

[GitHub Releases](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases) から RPM または DEB パッケージを取得します。パッケージは、`/usr/share/zabbix/ui/modules` が存在する場合はその配下へ、存在しない場合は `/usr/share/zabbix/modules` の配下へ、`overlay-radarchart` としてモジュールを配置します。

### RPM パッケージ

```bash
rpm -Uvh zabbix-widget-overlay-radarchart-0.4.5.noarch.rpm
```

### DEB パッケージ

```bash
dpkg -i zabbix-widget-overlay-radarchart_0.4.5_all.deb
```

### ソースからのインストール

通常は RPM または DEB でのインストールを推奨します。利用許諾を得た利用者がタグ付きソースから配置する場合:

```bash
git clone --branch v0.4.5 --depth 1 https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart.git
install -d /usr/share/zabbix/ui/modules/overlay-radarchart
cd zabbix-widget-overlay-radarchart
cp -a manifest.json Module.php Widget.php actions assets includes locale views /usr/share/zabbix/ui/modules/overlay-radarchart/
```

`/usr/share/zabbix/ui/modules` が存在しない場合は、`/usr/share/zabbix/modules/overlay-radarchart` を使用してください。

インストール後、Zabbix の **管理 → モジュール** からモジュールディレクトリを再スキャンし、Overlay Radar Chart を有効化してダッシュボードへ追加してください。

## ドキュメント

- [パッケージ変更履歴](debian/changelog)
- [モジュールマニフェスト](manifest.json)
- [サードパーティー通知](THIRD_PARTY_NOTICES.md)

## 構成

- 実行モジュール: リポジトリ直下、`actions/`、`assets/`、`includes/`、`locale/`、`views/`
- パッケージング: `packaging/rpm/`、`debian/`
- ローカライズ: `locale/en_US/`、`locale/ja_JP/`

## 同梱依存ライブラリ

`assets/js/echarts.min.js` は ZRender を含む Apache ECharts の minified build です。Apache License 2.0 の条件に基づいて配布されます。詳細は [NOTICE](NOTICE) と [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md) を参照してください。

## メンテナ

[HOLOZTEK](https://github.com/HOLOZTEK) が開発・保守しています。

## ライセンス

本プロジェクトはプロプライエタリソフトウェアです。許可のない複製、再配布、利用を禁止します。著作権者との契約に従う場合に限り利用できます。完全な条件は [LICENSE](LICENSE) を参照してください。

同梱する Apache ECharts と ZRender には、それぞれの Apache License 2.0 の条件が適用されます。
