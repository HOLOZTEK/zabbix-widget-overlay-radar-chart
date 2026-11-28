# zabbix-widget-overlay-radarchart

English | [日本語](README.ja.md)

## Overview

Overlay Radar Chart is a Zabbix dashboard widget that draws numeric metrics from multiple hosts as semi-transparent polygons on one radar chart. It helps operators spot outliers, unusual shapes, and deviations from the population average at a glance.

A Stacked instance collects and displays the data, while one or more Cross section instances can mirror the same state as a paged grid of per-host charts. New widgets use host and item selections; configurations saved in earlier versions with a Metric Navigator source remain compatible.

[Latest release](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/tag/v0.4.7) | [RPM](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.7/zabbix-widget-overlay-radarchart-0.4.7.noarch.rpm) | [DEB](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.7/zabbix-widget-overlay-radarchart_0.4.7_all.deb) | [ZIP](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.7/zabbix-widget-overlay-radarchart-0.4.7.zip)

## Why Overlay Radar Chart?

Looking at one chart per host makes it difficult to compare a large group. Overlay Radar Chart places the selected metrics for every host on the same axes, making isolated peaks, imbalanced profiles, and hosts that differ from the rest easier to recognize.

The population-average overlays provide a shared baseline, while tooltips retain the collected value, unit, and timestamp for initial investigation. Cross section views can then separate the same data into individual host charts without running another data query.

## Features

<table>
  <tr><th align="left" nowrap>Function</th><th align="left">Description</th></tr>
  <tr><td nowrap>Multi-host overlay</td><td>Overlays semi-transparent radar polygons for all eligible hosts on one chart.</td></tr>
  <tr><td nowrap>Stacked / Cross section roles</td><td>Uses a Stacked instance as the data and display-state source, and mirrors it to one or more paged per-host grids.</td></tr>
  <tr><td nowrap>Four-tab settings</td><td>Organizes the Stacked form into Targets, Axes, Display, and Data tabs, preserving unsaved values and opening the tab that contains a validation error.</td></tr>
  <tr><td nowrap>Axis list</td><td>Shows the label, host-qualified item, range, and direction; supports drag reordering, duplicate, edit, and remove.</td></tr>
  <tr><td nowrap>Average overlays</td><td>Adds a population average or population time average with independently configurable styling.</td></tr>
  <tr><td nowrap>Axis control</td><td>Supports per-axis minimum, maximum, and normal/reversed direction.</td></tr>
  <tr><td nowrap>Availability filter</td><td>Excludes hosts that have fewer available axes than the configured threshold before missing-value compensation is applied.</td></tr>
  <tr><td nowrap>Interactive display</td><td>Provides a custom legend with circular +/− row controls, host masking, paging, reset, point/line/area toggles, host counts, tooltips, and configurable no-data axis-label color.</td></tr>
  <tr><td nowrap>Empty-state handling</td><td>Clears the previous Stacked and Cross section charts and shows an explanatory message when no eligible host remains.</td></tr>
  <tr><td nowrap>Widget integration</td><td>Receives host groups from Tree Navigator, Topology Navigator, or another compatible navigator widget.</td></tr>
  <tr><td nowrap>Localization</td><td>Includes English and Japanese user-interface translations.</td></tr>
</table>

## Settings

<table>
  <tr><th align="left" nowrap>Setting</th><th align="left">Description</th></tr>
  <tr><td nowrap>Role</td><td>Select <strong>Stacked</strong> for data retrieval and broadcasting, or <strong>Cross section</strong> for a receiving per-host grid.</td></tr>
  <tr><td nowrap>Data source widget</td><td>For the Cross section role, select the Stacked Overlay Radar Chart instance to mirror.</td></tr>
  <tr><td nowrap>Targets › Host groups</td><td>Select host groups directly or receive them from a compatible navigator widget.</td></tr>
  <tr><td nowrap>Targets › Hosts</td><td>Select individual target hosts.</td></tr>
  <tr><td nowrap>Targets › Host patterns</td><td>Filter host names with wildcards. A configured host group scopes the pattern.</td></tr>
  <tr><td nowrap>Targets › Minimum available axes</td><td>Exclude hosts that have values on fewer axes than this value (default: 1).</td></tr>
  <tr><td nowrap>Axes</td><td>Add three to eight numeric items and configure the label, minimum, maximum, and direction. Drag rows to set chart order; edit, duplicate, or remove them from the action column.</td></tr>
  <tr><td nowrap>Display › Initial display</td><td>Set initial point, line, and area visibility.</td></tr>
  <tr><td nowrap>Display › Host</td><td>Set line width, point size, and area opacity.</td></tr>
  <tr><td nowrap>Display › Grid lines</td><td>Set color from the named palette and line width.</td></tr>
  <tr><td nowrap>Display › Average</td><td>Set color, line width, line style, and point size independently from host styling.</td></tr>
  <tr><td nowrap>Display › No-data axis labels</td><td>Set the label color used when none of the displayed hosts has data for an axis (default: light grey).</td></tr>
  <tr><td nowrap>Grid</td><td>For the Cross section role, set columns and rows independently from 1 to 6 (default: 3 × 2).</td></tr>
  <tr><td nowrap>Data › Time period</td><td>Set the period for data retrieval and population time averages. Dashboard, widget, and custom modes show only their relevant fields.</td></tr>
  <tr><td nowrap>Data › History data limit</td><td>Limit History rows used for time averages over periods shorter than two hours (1,000–1,000,000; default: 50,000).</td></tr>
  <tr><td nowrap>Data › Latest fetch warning threshold</td><td>Warn when displayed host count × axis count reaches the configured threshold (10–100,000; default: 500).</td></tr>
  <tr><td nowrap>Legacy data source</td><td>New widgets do not show a data-source selector. Widgets previously saved with a Metric Navigator source keep working and expose the legacy selection when edited.</td></tr>
</table>

## Dashboard Integration

### Stacked and Cross section roles

Use one Stacked instance to retrieve data, draw the multi-host overlay, and broadcast its live display state. A Cross section instance selects that Stacked widget as its data source and mirrors the filtered hosts, colors, axis definitions, average overlay, legend filter, no-data label color, and visibility state as individual host charts. Cross section paging changes only the displayed page; it does not query or recalculate the source data. Axis labels below each Cross section card can use up to three lines.

Both roles show the current host count as `shown/total hosts` when the legend hides hosts, or simply `total hosts` when all hosts are visible. The Cross section count covers every page.

### Fixed-item mode

The default workflow selects hosts by host group, individual host, or wildcard host pattern and uses three to eight configured numeric items as axes. Each item has a label, minimum, maximum, and normal or reversed direction. Values are normalized as `(value - minimum) / (maximum - minimum)` and clipped to the axis range; tooltips continue to show the collected value.

The minimum must be lower than the maximum. Non-finite values and ranges whose difference is not finite are rejected when the item dialog or widget is saved.

### Item matching across hosts

Select each axis item on one host. The widget finds the corresponding item on every target host by exact **item name**, not by item key, template, or host. Only monitored numeric float or numeric unsigned items are eligible; if several items on one host have the same name, the smallest item ID wins.

When a host has no matching item or the item has no value, that axis is drawn at 0 and its tooltip shows the dashboard period instead of a collection time. If no displayed host has data for an axis, its label uses the configured no-data color. A collected value of 0 is valid data and keeps the normal label color.

### Legacy Metric Navigator mode

New widgets no longer display a data-source selector. A widget saved by an earlier version with a Metric Navigator source continues to consume the `mn_selection` broadcast and shows the legacy source selection when edited. It uses the provided host × metric combinations and `itemid` values directly without resolving item names.

At least three selected metrics are required to draw a radar chart. The axis minimum is fixed at 0. For `%` metrics, the maximum is 100 until observed values exceed 100; other metrics use a readable “nice ceiling.” The maximum is shared by all hosts for the same metric and remains fixed for the current selection and time period.

### Average overlays and filtering

Population average uses the latest displayed value for each host and item. Population time average first calculates the average for each host and item over the dashboard period, using History below two hours and Trends for longer periods, and then averages across hosts. Average overlays are independent of legend host masking but honor the all-missing-host filter.

The minimum-available-axes filter runs before missing values are filled for display. Hosts below the threshold are excluded from both the Stacked and Cross section views. The latest-fetch warning counts these eligible hosts before any legend filter is applied.

## Known Limitations

- Only numeric float and unsigned-integer items are supported.
- When both Host groups and Host patterns are configured, the pattern is evaluated only inside the selected groups; the two fields are not combined with OR.
- Host polygons use latest values. Max/Min aggregation is not implemented; the available aggregate overlays are population average and population time average.
- With the default Minimum available axes value of 1, hosts with no data on any axis are excluded.
- New widgets do not expose Metric Navigator as a data source. Previously saved Metric Navigator configurations remain compatible and require a valid `mn_selection` payload; cells without an `itemid` are treated as missing.
- Legacy Metric Navigator mode does not use fixed-item minimum values or reversed axes and supports non-negative dynamic axes only.

## Requirements

- Supported versions: Zabbix 7.0 and 8.0
- Tested versions: Zabbix 7.0.32 and 8.0.0
- PHP 8.3 or later
- RPM package: Rocky Linux 9 / 10
- DEB package: Ubuntu 22.04 / 24.04
- A browser supported by the Zabbix frontend

> **PHP 8.0 notice:** PHP 8.0.x can trigger a known PHP-engine SIGSEGV when multiple widget forms are processed during dashboard rendering. Use PHP 8.3 or later.

## Installation

Download the RPM, DEB, or manual-installation ZIP from [GitHub Releases](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases). RPM and DEB install the module as `overlay-radarchart` under `/usr/share/zabbix/ui/modules` when that directory exists, otherwise under `/usr/share/zabbix/modules`.

### RPM package

```bash
rpm -Uvh zabbix-widget-overlay-radarchart-0.4.7.noarch.rpm
```

### DEB package

```bash
dpkg -i zabbix-widget-overlay-radarchart_0.4.7_all.deb
```

### Manual installation

RPM or DEB installation is recommended. Authorized users can install from the official ZIP attached to the release:

```bash
unzip zabbix-widget-overlay-radarchart-0.4.7.zip
cp -r overlay-radarchart /usr/share/zabbix/ui/modules/   # or /usr/share/zabbix/modules/
```

After installation, open **Administration → General → Modules**, click **Scan directory**, enable Overlay Radar Chart, and add the widget to a dashboard.

## Documentation

- [Package changelog](debian/changelog)
- [Module manifest](manifest.json)
- [Third-party notices](THIRD_PARTY_NOTICES.md)

## Package Contents

The RPM, DEB, and ZIP are built from the same revision. Each contains the runtime module, `README.md`, `README.ja.md`, `LICENSE`, `NOTICE`, and `THIRD_PARTY_NOTICES.md`. RPM and DEB keep a copy under `/usr/share/zabbix-widget-overlay-radarchart/` and copy it to the active module directory during installation.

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
