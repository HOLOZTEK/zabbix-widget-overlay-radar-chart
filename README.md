# zabbix-widget-overlay-radarchart

English | [日本語](README.ja.md)

## Overview

Overlay Radar Chart is a Zabbix dashboard widget that draws numeric metrics from multiple hosts as semi-transparent polygons on one radar chart. It helps operators spot outliers, unusual shapes, and deviations from the population average at a glance.

A Stacked instance collects and displays the data, while one or more Cross section instances can mirror the same state as a paged grid of per-host charts. The Stacked role can use a fixed host/item selection or receive host × metric combinations from Metric Navigator.

[Latest release](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/tag/v0.4.5) | [RPM](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.5/zabbix-widget-overlay-radarchart-0.4.5.noarch.rpm) | [DEB](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.5/zabbix-widget-overlay-radarchart_0.4.5_all.deb)

## Why Overlay Radar Chart?

Looking at one chart per host makes it difficult to compare a large group. Overlay Radar Chart places the selected metrics for every host on the same axes, making isolated peaks, imbalanced profiles, and hosts that differ from the rest easier to recognize.

The population-average overlays provide a shared baseline, while tooltips retain the collected value, unit, and timestamp for initial investigation. Cross section views can then separate the same data into individual host charts without running another data query.

## Features

<table>
  <tr><th align="left" nowrap>Function</th><th align="left">Description</th></tr>
  <tr><td nowrap>Multi-host overlay</td><td>Overlays semi-transparent radar polygons for all eligible hosts on one chart.</td></tr>
  <tr><td nowrap>Stacked / Cross section roles</td><td>Uses a Stacked instance as the data and display-state source, and mirrors it to one or more paged per-host grids.</td></tr>
  <tr><td nowrap>Two data sources</td><td>Uses either fixed hosts and items or the host × metric selection broadcast by Metric Navigator.</td></tr>
  <tr><td nowrap>Average overlays</td><td>Adds a population average or population time average with independently configurable styling.</td></tr>
  <tr><td nowrap>Axis control</td><td>Supports per-item minimum values and normal/reversed axes in fixed-item mode; Metric Navigator mode calculates a shared dynamic maximum for each metric.</td></tr>
  <tr><td nowrap>Availability filter</td><td>Excludes hosts that have fewer available metrics than the configured threshold before missing-value compensation is applied.</td></tr>
  <tr><td nowrap>Interactive display</td><td>Provides a custom legend, host masking, paging, reset, point/line/area toggles, tooltips, and missing-data feedback.</td></tr>
  <tr><td nowrap>Widget integration</td><td>Receives host groups from Tree Navigator, Topology Navigator, or another compatible widget, and receives Metric Navigator selections through <code>mn_selection</code>.</td></tr>
  <tr><td nowrap>Localization</td><td>Includes English and Japanese user-interface translations.</td></tr>
</table>

## Settings

<table>
  <tr><th align="left" nowrap>Setting</th><th align="left">Description</th></tr>
  <tr><td nowrap>Role</td><td>Select <strong>Stacked</strong> for data retrieval and broadcasting, or <strong>Cross section</strong> for a receiving per-host grid.</td></tr>
  <tr><td nowrap>Data source widget</td><td>For the Cross section role, select the Stacked Overlay Radar Chart instance to mirror.</td></tr>
  <tr><td nowrap>Data source</td><td>For the Stacked role, select <strong>Fixed items</strong> or <strong>Metric Navigator</strong>. The modes are mutually exclusive.</td></tr>
  <tr><td nowrap>Metric Navigator widget</td><td>When Metric Navigator is the data source, select the widget that broadcasts <code>mn_selection</code>.</td></tr>
  <tr><td nowrap>Host groups</td><td>In fixed-item mode, select host groups directly or receive them from another widget.</td></tr>
  <tr><td nowrap>Hosts</td><td>In fixed-item mode, select individual target hosts.</td></tr>
  <tr><td nowrap>Host patterns</td><td>In fixed-item mode, filter host names with wildcards. A configured host group scopes the pattern.</td></tr>
  <tr><td nowrap>Items</td><td>In fixed-item mode, add three to eight numeric items and configure the label, minimum, maximum, and axis direction for each item.</td></tr>
  <tr><td nowrap>Grid</td><td>For the Cross section role, set columns and rows independently from 1 to 6 (default: 3 × 2).</td></tr>
  <tr><td nowrap>Minimum available metrics per host</td><td>Exclude hosts with fewer available metrics than this value before drawing (default: 1).</td></tr>
  <tr><td nowrap>Data limits › History rows</td><td>Limit History rows used for time averages over periods shorter than two hours (1,000–1,000,000; default: 50,000).</td></tr>
  <tr><td nowrap>Data limits › Latest fetch warning</td><td>Warn when host count × axis count reaches the configured threshold (10–100,000; default: 500).</td></tr>
  <tr><td nowrap>Style</td><td>Configure line width, point size, fill opacity, chart-axis color and width, and initial point/line/area visibility.</td></tr>
  <tr><td nowrap>Average style</td><td>Configure the average overlay color, line width, point size, and solid/dashed line independently from host styling.</td></tr>
  <tr><td nowrap>Time period</td><td>Use the dashboard time period for data retrieval and population time averages.</td></tr>
</table>

## Dashboard Integration

### Stacked and Cross section roles

Use one Stacked instance to retrieve data, draw the multi-host overlay, and broadcast its live display state. A Cross section instance selects that Stacked widget as its data source and mirrors the filtered hosts, colors, axis definitions, average overlay, and visibility state as individual host charts. Cross section paging changes only the displayed page; it does not query or recalculate the source data.

### Fixed-item mode

Fixed-item mode selects hosts by host group, individual host, or wildcard host pattern and uses three to eight configured numeric items as axes. Each item has a label, minimum, maximum, and normal or reversed direction. Values are normalized as `(value - minimum) / (maximum - minimum)` and clipped to the axis range; tooltips continue to show the collected value.

The minimum must be lower than the maximum. Non-finite values and ranges whose difference is not finite are rejected when the item dialog or widget is saved.

### Metric Navigator mode

Metric Navigator mode consumes the `mn_selection` broadcast without re-resolving item keys. It uses the provided host × metric combinations and `itemid` values directly, preserves the `metrics[]` → `targets[]` order, and reads display names from the `hosts[]` map provided by Metric Navigator v0.2.2 or later.

At least three selected metrics are required to draw a radar chart. The axis minimum is fixed at 0. For `%` metrics, the maximum is 100 until observed values exceed 100; other metrics use a readable “nice ceiling.” The maximum is shared by all hosts for the same metric and remains fixed for the current selection and time period.

### Average overlays and filtering

Population average uses the latest displayed value for each host and item. Population time average first calculates the average for each host and item over the dashboard period, using History below two hours and Trends for longer periods, and then averages across hosts. Average overlays are independent of legend host masking but honor the all-missing-host filter.

The minimum-available-metrics filter runs before missing values are filled for display. Hosts below the threshold are excluded from both the Stacked and Cross section views and from dynamic-axis calculation.

## Known Limitations

- Only numeric float and unsigned-integer items are supported.
- When both Host groups and Host patterns are configured, the pattern is evaluated only inside the selected groups; the two fields are not combined with OR.
- Fixed-item mode uses latest values for host polygons. Max/Min aggregation is not implemented; the available aggregate overlays are population average and population time average.
- Metric Navigator mode requires a compatible `mn_selection` payload that includes `itemid` values and the `hosts[]` map. Cells without an `itemid` are treated as missing.
- Metric Navigator mode does not use fixed-item minimum values or reversed axes and supports non-negative dynamic axes only.
- With the default minimum-available-metrics value of 1, hosts with no available metrics are excluded even when the previous all-missing-host toggle would have shown them.

## Requirements

- Supported versions: Zabbix 7.0 and 8.0
- Tested versions: Zabbix 7.0.32 and 8.0.0
- PHP 8.3 or later
- RPM package: Rocky Linux 9 / 10
- DEB package: Ubuntu 22.04 / 24.04
- A browser supported by the Zabbix frontend

> **PHP 8.0 notice:** PHP 8.0.x can trigger a known PHP-engine SIGSEGV when multiple widget forms are processed during dashboard rendering. Use PHP 8.3 or later.

## Installation

Download the RPM or DEB package from [GitHub Releases](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases). Packages install the module as `overlay-radarchart` under `/usr/share/zabbix/ui/modules` when that directory exists, otherwise under `/usr/share/zabbix/modules`.

### RPM package

```bash
rpm -Uvh zabbix-widget-overlay-radarchart-0.4.5.noarch.rpm
```

### DEB package

```bash
dpkg -i zabbix-widget-overlay-radarchart_0.4.5_all.deb
```

### From source

RPM or DEB installation is recommended. Authorized users can install from the tagged source:

```bash
git clone --branch v0.4.5 --depth 1 https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart.git
install -d /usr/share/zabbix/ui/modules/overlay-radarchart
cd zabbix-widget-overlay-radarchart
cp -a manifest.json Module.php Widget.php actions assets includes locale views /usr/share/zabbix/ui/modules/overlay-radarchart/
```

If `/usr/share/zabbix/ui/modules` does not exist, use `/usr/share/zabbix/modules/overlay-radarchart` instead.

After installation, rescan the module directory from **Administration → Modules**, enable Overlay Radar Chart, and add the widget to a dashboard.

## Documentation

- [Package changelog](debian/changelog)
- [Module manifest](manifest.json)
- [Third-party notices](THIRD_PARTY_NOTICES.md)

## Repository Layout

- Runtime module: repository root, `actions/`, `assets/`, `includes/`, `locale/`, and `views/`
- Packaging: `packaging/rpm/` and `debian/`
- Localization: `locale/en_US/` and `locale/ja_JP/`

## Bundled Dependencies

`assets/js/echarts.min.js` is a minified build of Apache ECharts, including ZRender. It is distributed under the Apache License 2.0. See [NOTICE](NOTICE) and [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md) for details.

## Maintainer

Developed and maintained by [HOLOZTEK](https://github.com/HOLOZTEK).

## License

This project is proprietary software. Unauthorized copying, redistribution, or use is prohibited. Use is allowed only under an agreement with the copyright holder. See [LICENSE](LICENSE) for the complete terms.

The bundled Apache ECharts and ZRender components remain subject to their respective Apache License 2.0 terms.
