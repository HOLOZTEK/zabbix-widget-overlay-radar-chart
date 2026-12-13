# zabbix-widget-overlay-radarchart

[English](README.md) | 日本語

## 概要

Overlay Radar Chartは、複数ホストをレーダーチャートの共通の軸で比較するZabbixダッシュボードウィジェットです。CPU・メモリ・ディスクの使用率など、任意の数値アイテムを3～8個組み合わせて軸に設定し、同じ指標をホストごとに比較できます。

表示対象のホストについて、各軸の最新値に基づく **集団平均** と、指定期間内の値に基づく **期間平均** を切り替えて重ね表示できます。平均の計算には、凡例で絞り込む前の対象ホストを使います。

ウィジェットには、設定画面の **役割** から選ぶ2つのモードがあります。

- **積層** はデータの参照元です。設定した対象ホストと軸のデータを取得し、各ホストの形を1枚のチャートに重ねます。積層だけでも比較できます。
- **断面** は参照元となる積層ウィジェットが必要です。積層のデータ、軸、色、表示状態を引き継ぎ、ホストごとのチャートをグリッドに並べます。積層側の凡例でホストを非表示にすると、断面側では対応するカードがグレーアウトします。

[![積層の凡例で13台のうち4台を表示し、断面で非表示のホストをグレーアウトした例](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-legend-ja.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-legend-ja.png)

サンプルデータを使ったZabbixダッシュボードのスクリーンショット。左が積層、右が断面です。

[GitHub Releases](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/tag/v1.0.0) · [RPM](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v1.0.0/zabbix-widget-overlay-radarchart-1.0.0.noarch.rpm) · [DEB](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v1.0.0/zabbix-widget-overlay-radarchart_1.0.0_all.deb) · [ZIP](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v1.0.0/zabbix-widget-overlay-radarchart-1.0.0.zip)

## Overlay Radar Chartを使う理由

同じサービスを稼働させている複数のサーバーを個別のグラフで見ていると、CPU・メモリ・ディスクの使われ方の違いを見つけにくいことがあります。各ホストの形を共通の軸に重ねると、どのホストのどの指標に差があるかを見比べられます。たとえば、CPUとメモリの使用率は同程度でも、1台だけディスク使用率の軸が大きく伸びていれば、その頂点にカーソルを合わせて値と収集時刻を確認できます。形の重なりが多い場合は、断面でホストごとに確認します。

## 機能

| 機能 | できること |
| --- | --- |
| 積層と凡例 | 複数ホストの最新値を1枚に重ね、凡例で調べたいホストに絞ります。 |
| 断面グリッド | 積層と同じスケール・色のまま、ホストごとのチャートを並べます。 |
| 平均値の重ね表示 | 最新値または指定期間の値から求めた平均を基準に、各ホストの形を比較できます。 |
| 軸ごとの範囲・方向 | 異なる指標を共通の尺度に揃え、値の大小を軸のどちら側に描くか指定します。 |
| 欠測ラベルと絞り込み | 値がない軸を見分け、有効軸が少ないホストを除外できます。 |
| Tree Navigator連携 | ダッシュボード上で比較するホストグループやホストを切り替えます。 |

## 設定項目

積層では **対象・軸・表示・データ** の4タブで設定します。タブを切り替えても編集中の値は保持されます。入力エラーがあるタブが開き、該当項目または軸の行が示されます。

| 項目 | 設定内容 |
| --- | --- |
| 役割 | 複数ホストを重ねる **積層**、またはホストごとのカードを並べる **断面** を選びます。 |
| 対象 › ホストグループ／ホスト／ホストパターン | 比較対象を指定します。ホストパターンにはワイルドカード `*` を使えます。 |
| 対象 › 最小有効軸数 | 値を取得できた軸がこの数に満たないホストは表示しません（1～8、既定1）。CPU・メモリ・ディスクの3軸なら、3を指定すると全軸に値があるホストだけを表示します。 |
| 軸 | ラベル、アイテム、範囲、方向を設定します。行をドラッグして軸順を変えたり、編集・複製・削除したりできます。 |
| 表示 › 初期表示／ホスト | 点・線・面の初期表示と、ホストの線幅（1～10、既定2）・点の大きさ（1～20、既定4）・面の不透明度（0～100%、既定25%）を設定します。 |
| 表示 › グリッド線 | グリッド線の色と線幅（1～5、既定1）を設定します。 |
| 表示 › 平均値 | 平均値の色、線幅（1～10、既定2）、線種（実線／破線、既定は破線）、点の大きさ（1～20、既定3）を設定します。 |
| 表示 › 値がない軸のラベル | 欠測を示す軸ラベルの色を設定します。既定は薄いグレーです。 |
| データ › 期間 | 期間平均の集計期間を設定します。既定はダッシュボードの期間です。 |
| データ › ヒストリー件数上限 | 2時間未満の指定期間で、期間平均に使用するヒストリーの行数を数値のデータ型ごとに制限します（1,000～1,000,000、既定50,000）。 |
| データ › 最新値取得の警告閾値 | 凡例で絞り込む前の対象ホスト数 × 軸数が設定値に達すると警告を表示します（10～100,000、既定500）。 |
| 参照元ウィジェット／グリッド | 断面で参照する積層を選び、カードを並べる列数と行数をそれぞれ1～6で指定します（既定は3列×2行）。 |

### 比較するホストと軸の設定

1. ダッシュボードの編集画面で Overlay Radar Chart を追加し、**役割** を **積層** にします。
2. **対象** タブの **ホストグループ**、**ホスト**、または **ホストパターン** で比較対象を直接指定します。ホストグループとホストパターンを両方指定すると、そのグループ内でパターンに一致するホストが対象になります。
3. **軸** タブで **追加** をクリックします。**選択** から基準ホストの数値アイテムを選び、範囲を設定して軸を追加します。これを繰り返して3～8軸を登録します。
4. 保存すると、対象ホストの最新値を1枚のレーダーチャートで比較できます。頂点にカーソルを合わせると、ホスト名・値・単位・収集時刻を確認できます。

| 対象タブ | 軸タブ |
| --- | --- |
| [![ホストグループ、ホスト、ホストパターン、最小有効軸数を入力する対象タブ](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-settings-targets-ja.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-settings-targets-ja.png) | [![6軸のラベル、アイテム、範囲、方向を一覧で確認できる軸タブ](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-settings-axes-ja.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-settings-axes-ja.png) |
| ホストの選択と最小有効軸数の入力欄です。 | 基準ホストから6軸を登録した例です。 |

例えば、基準ホストで `CPU utilization` を選ぶと、各対象ホストで同じ名前の監視中の数値アイテムを使用します。照合条件は**アイテム名の完全一致**です。同じホスト上に同名の対象アイテムが複数ある場合は、最小のアイテムIDを採用します。

最初は同じテンプレートを使っているホストを選び、CPU・メモリ・ディスクの使用率など、全ホストで同じ意味と単位を持つ項目を比較すると設定しやすくなります。軸のラベルを変えても、照合には選択したアイテムの名前を使います。

#### 軸を編集する

| 項目 | 設定方法 |
| --- | --- |
| アイテム | 基準ホストから監視中の数値アイテムを選びます。 |
| ラベル | `CPU` などチャートに表示する短い名前を入力します。空欄の場合はアイテム名が表示されます。 |
| 最小値／最大値 | 指標を比較する共通の範囲を設定します。有限の値を入力し、最小値を最大値より小さくします。使用率（%）なら、まず0と100を指定できます。 |
| 方向 | **通常** は最大値が外周、**反転** は最小値が外周です。たとえば遅延を反転すると、遅延が小さいほど外側に伸びます。 |

[![CPU軸の編集画面。範囲は0～100、方向は通常](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-item-settings-ja.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-item-settings-ja.png)

`CPU utilization` を `CPU` と表示し、範囲を0～100、方向を通常に設定した例です。

描画位置は `(値 − 最小値) / (最大値 − 最小値)` で正規化し、設定範囲を超える値は軸の端に描きます。たとえば0～100の軸で値が75なら、通常は中心から4分の3、反転すると4分の1の位置に表示されます。どちらもツールチップで収集値と単位を確認できます。**軸** タブの行をドラッグするとチャート上の軸順を変更でき、**複製** すると元の行の直下に追加されます。

## ダッシュボード連携

### 断面ウィジェットを追加する（任意）

もう1つ Overlay Radar Chart を追加し、**役割** を **断面** にします。**参照元ウィジェット** に先ほどの積層ウィジェットを指定し、**グリッド** の列数と行数をそれぞれ1～6で設定します（既定は3列×2行）。

断面は、積層のデータや色を引き継いでホストごとのチャートを並べます。カード内の下端にある軸ラベルは3行まで表示できます。

たとえば4列×2行のグリッドでは、1ページに8枚のカードが並びます。対象が13台なら、右上の矢印で2ページを切り替えます。積層の凡例でホストを非表示にしても、該当するカードは同じ位置でグレーアウトするため、グリッド上の位置を見失いません。

### Tree Navigatorと連携する（任意）

1. 積層ウィジェットと同じダッシュボードページに Tree Navigator を追加します。
2. 積層の **対象** タブを開きます。ツリーで選んだグループ内のホストを比較する場合は **ホストグループ** で、ホストの選択に追従させる場合は **ホスト** で Tree Navigator を参照元に指定します。
3. 保存して、ツリーでグループまたはホストを選びます。積層の比較対象が更新され、その積層を参照する断面も切り替わります。

たとえば `Web servers` と `Database servers` を同じダッシュボードで確認する場合は、**ホストグループ** を連携してツリーでグループを順に選びます。軸は積層に設定したままなので、両グループで同じ指標を見るには、同じ名前で照合できるアイテムを選んでおきます。

ツリーの選択だけを比較対象にするには、直接指定で使っていた他の対象欄やホストパターンを空にします。ホストを個別指定すると、選択したグループのホストに加わる場合があります。ホストパターンを指定した場合は、選択したグループの中で絞り込みます。

[![Tree NavigatorでWebを選択し、積層と断面に5台を表示](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-tree-integration-ja.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-tree-integration-ja.png)

ツリーで `Web` を選ぶと、積層と断面に同じ5台が表示されます。

### 画面の読み方

| 機能 | 表示と操作 |
| --- | --- |
| 凡例 | 表示行数を調整でき、ホスト名をクリックすると表示・非表示を切り替えられます。リセットで凡例の絞り込みを解除できます。 |
| ホスト数とページ番号 | `4/13 ホスト` は対象13台のうち4台を表示中という意味です。断面でも全ページを通した台数を示します。断面右上の `1 / 2` は、全2ページのうち1ページ目を表示していることを示します。 |
| 欠測と実測値 | 積層では表示中の全ホストで値がない軸、断面ではそのホストで値がない軸に、設定したラベル色を使います。実測値 `0` は有効値です。凡例で非表示にしたホストは断面カード全体がグレーアウトします。 |
| 点・線・面 | ウィジェット上部の操作で、点・線・面の表示を切り替えられます。 |

#### 最新値と平均値の重ね表示

ホストごとの形には、対応する各アイテムの最新収集値が使われます。頂点にカーソルを合わせると、値・単位・収集時刻を確認できます。**期間** を変えると **期間平均** の集計対象が変わります。ホストごとの形は引き続き最新値を表示します。

積層ウィジェット上部のメニューで **集団平均** または **期間平均** を選びます。**集団平均** は、各軸についてホストごとの最新値を平均します。**期間平均** は、各軸について指定期間内の平均をホストごとに求め、その結果をホスト間で平均します。**凡例で一部のホストを非表示にしても、平均の対象は変わりません。**

<a href="https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-tooltip-average-ja.png"><img src="https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-tooltip-average-ja.png" width="360" alt="集団平均の破線と、web-03のCPU使用率50.3%および収集時刻を表示するツールチップ"></a>

破線は集団平均です。CPUの頂点にカーソルを合わせると、ホスト名、収集値、収集時刻を確認できます。

指定期間が2時間未満の場合、期間平均はヒストリーから算出します。2時間以上の場合はトレンドを使い、各ホストの平均を求める際にトレンド行を収集件数で重み付けします。ホスト間の平均では各ホストを同じ重みで扱います。ヒストリー件数上限に達した場合は警告を表示し、取得できた行から平均を算出します。

どちらの平均も軸ごとに求め、その軸に値がないホストは計算から除きます。

- **集団平均** では、アイテムがないホストと最新値がないホストを除きます。
- **期間平均** では、アイテムがないホストと指定期間内にデータがないホストを除きます。
- 収集値の0は実際の値として計算に含めます。
- どのホストにも値がない軸では、平均値はありません。その軸の頂点は中心に描かれ、ツールチップには数値の代わりに **値なし** と表示されます。すべての軸で値がない場合、平均値は表示されません。

トレンドは1時間ごとに保存されるため、指定期間が2時間以上の場合は直近の1時間の値がまだ含まれないことがあります。指定期間内のデータが直近の値だけのホストは、期間平均ではデータなしとして扱われます。また、2時間を境に参照するデータが切り替わるため、同じデータでも2時間をわずかに下回る期間と上回る期間で平均が異なることがあります。

#### 欠測の見分け方

対応するアイテムがない場合や値が未収集の場合、そのホストの該当軸は欠測となり、点は中心に描画されます。欠測を実測値0と区別するには軸ラベルの色を確認します。積層では表示中の全ホストに値がない軸のラベルが変わり、断面ではカードごとにそのホストの欠測が反映されます。

[![edge-01のDiskとInodeが欠測、edge-02のSwapが実測値0の断面カード](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-missing-data-ja.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-missing-data-ja.png)

断面では、`edge-01` の **Disk** と **Inode** に値がないため、ラベルが薄いグレーです。`edge-02` の **Swap** は実測値 `0` で、点は中心にありますが、ラベルは通常の色です。

### うまく表示されないとき

| 状況 | 確認すること |
| --- | --- |
| ホストが表示されない | 対象の指定と、Zabbix上で対象の監視中ホストを閲覧できるかを確認します。値を取得できた軸数が **最小有効軸数** に達しているかも確認します。 |
| 一部の軸に値がない | 対象ホストに完全に同じ名前の監視中の数値アイテムがあるか、そのアイテムに最新値があるかを確認します。 |
| 断面が空か、想定外のホストが並ぶ | **参照元ウィジェット** が同じページの意図した積層を指しているか、積層にデータが表示されているかを確認します。 |
| チャートの上に警告が出る | 最新値取得の警告なら対象ホストや軸を絞ります。ヒストリー件数上限の警告なら期間または上限を調整し、意図した期間の値で集計できているか確認します。 |

### 制約事項

- 数値（浮動小数）と数値（符号なし整数）のアイテムに対応します。
- ホストごとのチャートには最新値を使います。最大値・最小値による集計表示には対応していません。

## 動作要件

- Zabbix 7.0／8.0（7.0.32／8.0.0で動作確認）
- PHP 8.3以上
- RPMはRocky Linux 9／10、DEBはUbuntu 22.04／24.04
- Zabbixフロントエンドがサポートするブラウザー

## インストール

環境に合う形式を1つ選びます。RPMとDEBは、`/usr/share/zabbix/ui/modules` があればその配下に、なければ `/usr/share/zabbix/modules` の配下に、モジュールを `overlay-radarchart` として配置します。

### RPM

```bash
rpm -Uvh zabbix-widget-overlay-radarchart-1.0.0.noarch.rpm
```

### DEB

```bash
dpkg -i zabbix-widget-overlay-radarchart_1.0.0_all.deb
```

### 手動インストール

Releasesから手動インストール用ZIPを取得します。展開した `overlay-radarchart` ディレクトリをZabbixのモジュールディレクトリへコピーします。

```bash
unzip zabbix-widget-overlay-radarchart-1.0.0.zip
cp -r overlay-radarchart /usr/share/zabbix/ui/modules/
```

`/usr/share/zabbix/ui/modules` がない場合は、コピー先に `/usr/share/zabbix/modules/` を指定します。

### モジュールを有効にする

Zabbixフロントエンドの **管理 → 一般設定 → モジュール** で **ディレクトリのスキャン** を実行し、**Overlay Radar Chart** を有効にします。

## ドキュメント

- [パッケージ変更履歴](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/blob/v1.0.0/debian/changelog)と[モジュールマニフェスト](manifest.json)。

## 構成

- ウィジェット本体はリポジトリ直下と `actions/`、`assets/`、`includes/`、`locale/`、`views/` にあります。
- パッケージ定義は `packaging/rpm/` と `debian/`、README用の画面画像は `docs/images/` にあります。

## 同梱依存ライブラリ

Apache ECharts 6.1.0 を同梱しています。Apache ECharts には Apache License 2.0 が適用されます。Apache ECharts には ZRender（Apache License 2.0）、d3.js 由来のコード（BSD 3-Clause License）、tslib のヘルパー（0BSD）が含まれます。ライセンスの全文と上流の NOTICE は [licenses/echarts/](licenses/echarts/) にあります。詳細は [NOTICE](NOTICE) と [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md) を参照してください。

## メンテナ

開発・保守は [HOLOZTEK](https://github.com/HOLOZTEK) が担当します。

## ライセンス

本ソフトウェアは [MIT License](LICENSE) で提供します。

Copyright (c) 2026 ttake-55
HOLOZTEK by ttake-55
