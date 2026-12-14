# zabbix-widget-overlay-radar-chart

English | [日本語](README.ja.md)

[Latest release](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/tag/v1.0.1) | [RPM](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart-1.0.1.noarch.rpm) | [DEB](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart_1.0.1_all.deb) | [ZIP](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart-1.0.1.zip)

## Overview

Overlay Radar Chart is a Zabbix widget that overlays the latest values from multiple hosts on one radar chart so you can see which metrics differ and on which hosts. Choose three to eight numeric items, such as CPU, memory, and disk utilization, to use as shared axes.

Compare each host with a **Population average** of the latest values or a **Time average** over a selected period.

The widget has two modes, called roles in the settings.

- **Stacked** is the source widget. It retrieves data for the configured hosts and axes and overlays the host profiles in one chart. You can use it on its own.
- **Cross section** requires a Stacked widget as its data source. It uses the source's data, axes, colors, and display state to draw one chart per host in a grid. When you hide a host in the Stacked legend, its Cross section card is dimmed.

You can also connect Tree Navigator to Stacked to switch between host groups or hosts from the dashboard. Cross section and Tree Navigator are both optional.

[![The Stacked legend shows four of thirteen hosts, and the Cross section dims cards for hidden hosts](docs/images/overlay-radar-legend-en.png)](docs/images/overlay-radar-legend-en.png)

Zabbix dashboard screenshot using sample data. The Stacked widget is on the left and the Cross section is on the right.

### Downloads

[GitHub Releases](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases)

| Package | Environment | 1.0.1 download |
| --- | --- | --- |
| RPM | Rocky Linux 9 or 10 | [zabbix-widget-overlay-radar-chart-1.0.1.noarch.rpm](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart-1.0.1.noarch.rpm) |
| DEB | Ubuntu 22.04 or 24.04 | [zabbix-widget-overlay-radar-chart_1.0.1_all.deb](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart_1.0.1_all.deb) |
| Manual-installation ZIP | Manual installation into the Zabbix modules directory | [zabbix-widget-overlay-radar-chart-1.0.1.zip](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart-1.0.1.zip) |

For a manual install, choose the named ZIP asset under **Assets**. GitHub lists its automatic **Source code (zip)** archive separately.

[Sample dashboard ZIP for Zabbix 8.0](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart-1.0.1-sample-dashboard-zbx80.zip) provides two pages with fictional hosts, one with fixed targets and one with Tree Navigator. Enable Overlay Radar Chart, then follow the sample ZIP's README to import the YAML and re-link the axes. The sample README also explains how to load example values. Enable Tree Navigator to use the second page's navigator.

[Settings](#settings) · [Dashboard integration](#dashboard-integration) · [Requirements](#requirements) · [Installation](#installation) · [License](#license)

## Why Overlay Radar Chart?

When several servers run the same service, differences in CPU, memory, or disk usage can be hard to spot across separate graphs. Overlay their profiles on shared axes to see which host differs and on which metric. For example, if a web server has comparable CPU and memory usage but a much longer disk-usage axis, hover over that vertex to check its value and collection time. Open a Cross section view when overlapping profiles are difficult to separate.

For independent charts per host with a choice of Latest, Max, Min, or Avg for each item, see [Radar Chart](https://github.com/HOLOZTEK/zabbix-widget-radar-chart).

## Features

| Feature | What it helps you do |
| --- | --- |
| Stacked chart and legend | Compare the latest values of multiple hosts on one chart and isolate the hosts you want to inspect. |
| Cross section grid | View a chart for each host on the same scale and in the same colors as the Stacked chart. |
| Average overlays | Compare individual profiles with a baseline calculated from the latest values or from a selected period. |
| Per-axis range and direction | Put different metrics on a common visual scale and set which end of an axis represents higher values. |
| Missing-data labels and filtering | See which axes lack data and exclude hosts that have too few available axes. |
| Tree Navigator integration | Change the host group or host being compared directly on the dashboard. |

## Settings

The Stacked widget has four tabs (**Targets**, **Axes**, **Display**, and **Data**). Unsaved values are kept when you switch tabs. If an input is invalid, the form opens its tab and marks the field or axis row.

| Setting | What it controls |
| --- | --- |
| Role | Choose **Stacked** to overlay hosts or **Cross section** to display a card for each host. |
| Targets › Host groups / Hosts / Host patterns | Choose the hosts to compare. Host patterns accept the wildcard `*`. |
| Targets › Minimum available axes | Hide hosts with values on fewer axes than this number (1–8, default 1). For a CPU, memory, and disk chart, a setting of 3 requires a value on all three axes. |
| Axes | Set the label, item, range, and direction. Drag rows to reorder axes or use the actions to edit, duplicate, or remove a row. |
| Display › Initial display / Host | Set initial point, line, and area visibility. Set host line width (1–10, default 2), point size (1–20, default 4), or area opacity (0–100%, default 25%). |
| Display › Grid lines | Set the grid line color and width (1–5, default 1). |
| Display › Average | Set the average overlay's color, line width (1–10, default 2), line style (solid or dashed, default dashed), and point size (1–20, default 3). |
| Display › No-data axis labels | Set the axis-label color for missing data. The default is light gray. |
| Data › Time period | Set the period used for the **Time average** overlay. The dashboard time period is used by default. |
| Data › History data limit | Limit the number of History rows fetched per numeric value type for periods shorter than two hours (1,000–1,000,000, default 50,000). |
| Data › Latest fetch warning threshold | Show a warning when the target host count before legend filtering × the axis count reaches this value (10–100,000, default 500). |
| Data source widget / Grid | Choose the Stacked widget to mirror. Set Columns and Rows to 1–6 each (default 3 × 2). |

### Configure the hosts and axes to compare

1. Edit the dashboard, add an Overlay Radar Chart widget, and set **Role** to **Stacked**.
2. On the **Targets** tab, select hosts directly with **Host groups**, **Hosts**, or **Host patterns**. If you set both host groups and host patterns, only matching hosts within the selected groups are included.
3. On the **Axes** tab, click **Add**, use **Select** to choose a numeric item from a reference host, then set the range and add the axis. Repeat until you have three to eight axes.
4. Save to compare the latest values for the selected hosts on one radar chart. Hover over a vertex to see the host name, value, unit, and collection time.

| Targets tab | Axes tab |
| --- | --- |
| [![Targets tab with host groups, hosts, host patterns, and minimum available axes](docs/images/overlay-radar-settings-targets-en.png)](docs/images/overlay-radar-settings-targets-en.png) | [![Axes tab listing six items with axis labels, ranges, and directions](docs/images/overlay-radar-settings-axes-en.png)](docs/images/overlay-radar-settings-axes-en.png) |
| Fields for selecting hosts and setting the minimum number of available axes. | Six axes configured from a reference host. |

For example, if you select `CPU utilization` on the reference host, the widget uses a monitored numeric item with that same name on each target host. The **item name must match exactly**. If a host has several eligible items with that name, the widget uses the one with the lowest item ID. With no matching item, that axis has no data for the host.

For a first comparison, use hosts that share a template. Check that items with the same name measure the same thing in the same units on all target hosts. An axis label is for display. The selected item's name still determines which items match.

#### Edit an axis

| Field | How to set it |
| --- | --- |
| Item | Select a monitored numeric item from the reference host. |
| Label | Enter a short chart label such as `CPU`. Leave it blank to use the item name. |
| Min value / Max value | Set the shared range for this metric. Enter finite values with the minimum below the maximum. For utilization in percent, start with 0 and 100. |
| Direction | Use **Normal** to put the maximum at the outer edge. With **Reversed**, the minimum is at the outer edge. For example, this can make lower latency extend farther out. |

[![CPU axis editor with a 0–100 range and normal direction](docs/images/overlay-radar-item-settings-en.png)](docs/images/overlay-radar-item-settings-en.png)

The `CPU utilization` item appears as `CPU` on a normal 0–100 axis.

The plotted position is normalized as `(value − minimum) / (maximum − minimum)` and clipped to the axis range. On a normal 0–100 axis, a value of 75 appears three-quarters of the way out. Reversing the axis puts it one-quarter of the way out. The tooltip preserves the collected value and unit in both cases. Drag the rows on the **Axes** tab to set their order on the chart. **Duplicate** inserts a copy below the original.

## Dashboard Integration

### Add a Cross section widget (optional)

Add a second Overlay Radar Chart and set **Role** to **Cross section**. Select the Stacked widget you just configured under **Data source widget**, then set **Columns** and **Rows** under **Grid** to between 1 and 6 each (default 3 columns × 2 rows).

Cross section uses the data and colors from the Stacked widget and shows a chart for each host. The axis label at the bottom inside each card can wrap onto up to three lines.

For example, a 4 × 2 grid has eight cards per page. With 13 target hosts, use the arrows in the upper-right corner to move between two pages. Hiding a host in the Stacked legend dims its card in place, so you can still locate it in the grid.

### Connect Tree Navigator (optional)

1. Add Tree Navigator to the same dashboard page as the Stacked widget.
2. Open the Stacked widget's **Targets** tab and choose the reference you need.
   - **Host groups**. Open the menu beside its **Select** button, choose **Widget**, then choose Tree Navigator. The chart compares hosts in the selected group.
   - **Hosts**. Open the menu beside its **Select** button, choose **Widget**, then choose Tree Navigator. The chart compares the hosts selected in the tree.
3. Save and select a group or host in the tree. The Stacked chart updates its targets, and each Cross section widget connected to that Stacked widget follows the change.

For example, in a dashboard with `Web servers` and `Database servers`, link **Host groups** to Tree Navigator and select each group in turn. The axes remain configured on the Stacked widget. Choose items that match by name in both groups if you want the same metrics in both views.

To compare only the tree selection, clear any other host selectors and patterns carried over from a direct configuration. Explicitly selected hosts can be included in addition to the selected group. If a host pattern is set, it filters hosts within the selected group.

[![Tree Navigator selects Web, and Stacked and Cross section both show five hosts](docs/images/overlay-radar-tree-integration-en.png)](docs/images/overlay-radar-tree-integration-en.png)

With `Web` selected in the tree, the Stacked and Cross section widgets both show the same five hosts.

### Reading the chart

| Feature | What you see and how to use it |
| --- | --- |
| Legend | Adjust the number of legend rows and click a host name to toggle its visibility. The reset button clears the legend filter. |
| Host count and page number | `10/13 hosts` means that 10 of the 13 target hosts are visible. The overview screenshot shows `4/13 hosts` after a different legend selection. The Cross section count covers all pages, while the grid determines the number of cards per page. In the upper-right corner, `1 / 2` means that the first of two pages is open. |
| Missing data and measured zero | In the Stacked chart, an axis uses the configured label color when none of the visible hosts has a value for it. A Cross section card uses that color when the host on that card has no value on the axis. A measured `0` is valid data. Hiding a host in the legend dims its entire Cross section card. |
| Points, lines, and areas | Use the controls above the chart to toggle points, lines, and filled areas. |

#### Theme colors

In 1.0.1, ordinary axis labels, Cross section host names, host counts, and page numbers use the theme's text color. Cross section cards have transparent backgrounds and visible borders. Missing-data labels, series, and average lines still use their configured colors.

[![Dark blue sample with normal and missing labels and bordered, transparent Cross section cards](docs/images/overlay-radar-dark-blue.png)](docs/images/overlay-radar-dark-blue.png)

Dark blue example with sample hosts. The gray **Disk** and **Inode** labels in the first card mark missing values.

If the average line is hard to see against a dark background, change its color in the Stacked widget's **Display** tab under **Average**.

#### Latest values and average overlays

The host profiles use the latest collected value for each matched item. Hover over a vertex to check the value, unit, and collection time. Changing the **Time period** updates the **Time average** overlay.

Population average uses the latest value from each host on each axis. Time average first calculates each host’s average over the selected period, then gives each host equal weight. Both calculations exclude missing values and include measured zeros. If no host has data for an axis, no average is shown for that axis. Hiding hosts in the legend does not change the averages.

Choose the overlay from the menu above the Stacked chart. The English UI labels **Time average** as **Period average**. The **Minimum available axes** setting can exclude a host.

<a href="docs/images/overlay-radar-tooltip-average-en.png"><img src="docs/images/overlay-radar-tooltip-average-en.png" width="360" alt="Stacked chart with a dashed population average and a tooltip showing web-03 CPU utilization at 50.3 percent and its collection time"></a>

The dashed line shows the population average. The tooltip at the CPU vertex shows the host, its collected value, and the collection time.

For example, if five hosts have values of `60`, `70`, `80`, a measured `0`, and one missing value, the average is `(60 + 70 + 80 + 0) / 4 = 52.5`. The widget calculates the average before applying the axis range and direction.

When no host has a value on an axis, the average vertex is drawn at the center and its tooltip shows **No value**. If every axis lacks data, the average overlay is omitted.

##### How the selected period is calculated

For periods shorter than two hours, **Time average** uses the arithmetic mean of History samples for each host and axis. If the History row limit is reached, the widget shows a warning and calculates the average from the rows it retrieved. At two hours or longer, it uses hourly Trends and weights each hourly average by its sample count within each host.

The most recent hour may still be waiting to be written to Trends. If a host only has data from that hour on an axis, it can be excluded from the average for that axis. The switch from History to Trends at two hours can change the average for the same underlying data.

#### Missing data

A missing item or a matched item with no collected value leaves the axis without data for that host. The chart places the missing point at the center. In the Stacked chart the label is marked when every visible host lacks data on that axis. When only some hosts lack data, check the axis-label color on their Cross section cards to distinguish missing measurements from measured zeros. A dimmed card indicates that the entire host is hidden by the Stacked legend.

[![Cross section cards comparing missing Disk and Inode data on edge-01 with a measured zero for Swap on edge-02](docs/images/overlay-radar-missing-data-en.png)](docs/images/overlay-radar-missing-data-en.png)

In Cross section, `edge-01` has no **Disk** or **Inode** data, so those labels are light gray. On `edge-02`, **Swap** has a measured value of `0`. Its point is at the center, and its label keeps its usual color.

### Troubleshooting

| Symptom | What to check |
| --- | --- |
| No hosts are shown | Check the selected host group, hosts, or host pattern and that you can see those monitored hosts in Zabbix. Compare the number of items with collected values against **Minimum available axes**. |
| One axis has no data | On the affected host, check for a monitored numeric item with exactly the same name and confirm that it has a latest value. |
| Cross section is empty or shows the wrong hosts | Check that **Data source widget** points to the intended Stacked widget on the dashboard page. Confirm that the Stacked widget currently has data. |
| A warning appears above the chart | Narrow the host scope or reduce the number of axes if the latest-value warning appears. For a History limit warning, adjust the period or row limit and check whether the average still represents the intended period. |

### Known limitations

- Numeric float and numeric unsigned items are supported.
- Each host's profile uses the latest values. Per-item Max, Min, and Avg are unavailable. The two averages are overlays for comparing hosts.

## Requirements

- Zabbix 7.0 or 8.0
- PHP 8.3 or later
- A browser supported by the Zabbix frontend

### Tested environments

Version 1.0.1 was tested on Zabbix 7.0.32 and 8.0.0. The package tests covered upgrades, removal, and fresh installation with both RPM and DEB.

| OS | PHP used in testing | Preparation |
| --- | --- | --- |
| Rocky Linux 9.8 | 8.3.36 | Use the AppStream `php:8.3` module stream. |
| Rocky Linux 10.2 | 8.3.36 and 8.4.27 | The OS-provided PHP 8.3 meets the requirement. |
| Ubuntu 22.04 | 8.3.36 (Apache) | The standard PHP 8.1 falls below the requirement. Prepare PHP 8.3 or later for the Zabbix frontend before installation. The test used the PHP packages from the Ondřej Surý PPA. |
| Ubuntu 24.04 | 8.3.6 | The OS-provided PHP 8.3 meets the requirement. |

## Installation

1. Choose one package for your environment from [Downloads](#downloads).
2. Install it using the [RPM](#rpm), [DEB](#deb), or [manual ZIP](#manual-installation) instructions.
3. [Scan for modules and enable Overlay Radar Chart](#enable-the-module).
4. [Add a Stacked widget and configure its target hosts and axes](#configure-the-hosts-and-axes-to-compare). Save the widget to see the comparison.
5. Optionally [add a Cross section widget](#add-a-cross-section-widget-optional) to see a chart for each host.
6. Optionally [connect Tree Navigator](#connect-tree-navigator-optional) to change the hosts or groups on the dashboard.

Open a shell with installation privileges in the directory containing the downloaded file and run the command for the format you chose.

RPM and DEB put the module files in `/usr/share/zabbix-widget-overlay-radar-chart/`. Their installation scripts copy the module to `/usr/share/zabbix/ui/modules/holoztek_overlay_radar_chart` if the `ui/modules` directory exists, or to `/usr/share/zabbix/modules/holoztek_overlay_radar_chart` otherwise. The tested Zabbix 8.0 setup used the first path, and the tested 7.0 setups used the second.

### RPM

```bash
dnf install ./zabbix-widget-overlay-radar-chart-1.0.1.noarch.rpm
```

### DEB

```bash
apt install ./zabbix-widget-overlay-radar-chart_1.0.1_all.deb
```

### Manual installation

Download the manual-installation ZIP from Releases. Extract it and copy the `holoztek_overlay_radar_chart` directory into the Zabbix modules directory.

```bash
unzip zabbix-widget-overlay-radar-chart-1.0.1.zip
cp -r holoztek_overlay_radar_chart /usr/share/zabbix/ui/modules/
```

If `/usr/share/zabbix/ui/modules` does not exist, copy the directory into `/usr/share/zabbix/modules/`.

### Enable the module

In the Zabbix frontend, open **Administration → General → Modules**, click **Scan directory**, and enable **Overlay Radar Chart**.

### Upgrading from 1.0.0

In 1.0.1, the module ID changed from `overlay-radarchart` to `holoztek_overlay_radar_chart`, and the package name changed from `zabbix-widget-overlay-radarchart` to `zabbix-widget-overlay-radar-chart`.

1. For an existing RPM or DEB installation, install the corresponding 1.0.1 package using the command above. The package manager replaces the old package. For a new manual installation, see [Manual installation](#manual-installation).
2. Open **Administration → General → Modules**, click **Scan directory**, and enable **Overlay Radar Chart** with the new module ID.
3. Widgets added with 1.0.0 keep the old widget type and are no longer displayed. Add them to the dashboards again. To keep their settings instead, use the Zabbix API: get the dashboard with `dashboard.get` (`selectPages: "extend"`), change the `type` of each widget from `overlay-radarchart` to `holoztek_overlay_radar_chart`, and save the pages with `dashboard.update`.

## Documentation

- [Package changelog](debian/changelog) and [module manifest](manifest.json).

## Repository Layout

- Runtime code is in the repository root and in `actions/`, `assets/`, `includes/`, `locale/`, and `views/`.
- Package definitions are in `packaging/rpm/` and `debian/`. README screenshots are in `docs/images/`.

## Bundled dependencies

The widget bundles Apache ECharts 6.1.0 and ZRender under Apache License 2.0. Apache ECharts includes code derived from d3.js under the BSD 3-Clause License and tslib helpers under the Zero-Clause BSD License. See the [upstream license files](licenses/echarts/), [NOTICE](NOTICE), and [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).

## Maintainer

Developed and maintained by [HOLOZTEK](https://github.com/HOLOZTEK).

See [Development Approach](https://github.com/HOLOZTEK#development-approach) for how HOLOZTEK uses AI in development.

## License

The widget and its accompanying documentation are licensed under the [MIT License](LICENSE).

Copyright (c) 2026 ttake-55

HOLOZTEK by ttake-55
