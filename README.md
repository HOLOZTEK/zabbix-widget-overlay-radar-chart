# zabbix-widget-overlay-radarchart

English | [日本語](README.ja.md)

## Overview

Overlay Radar Chart is a Zabbix dashboard widget for comparing hosts on shared radar-chart axes. Choose any combination of three to eight numeric items, such as CPU, memory, and disk utilization, and compare that same set of metrics for each host.

You can overlay an average for each axis across the target hosts. **Population average** uses the latest values, and **Period average** uses values from a selected period. The averages are calculated across the target hosts before legend filtering.

The widget has two modes, called roles in the settings.

- **Stacked** is the source widget. It retrieves data for the configured hosts and axes and overlays the host profiles in one chart. You can use it on its own.
- **Cross section** requires a Stacked widget as its data source. It uses the source's data, axes, colors, and display state to draw one chart per host in a grid. When you hide a host in the Stacked legend, its Cross section card is dimmed.

[![The Stacked legend shows four of thirteen hosts, and the Cross section dims cards for hidden hosts](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-legend-en.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-legend-en.png)

Zabbix dashboard screenshot using sample data. The Stacked widget is on the left and the Cross section is on the right.

[GitHub Releases](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/tag/v1.0.0) · [RPM](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v1.0.0/zabbix-widget-overlay-radarchart-1.0.0.noarch.rpm) · [DEB](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v1.0.0/zabbix-widget-overlay-radarchart_1.0.0_all.deb) · [ZIP](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v1.0.0/zabbix-widget-overlay-radarchart-1.0.0.zip)

## Why Overlay Radar Chart?

When several servers run the same service, differences in CPU, memory, or disk usage can be hard to spot across separate graphs. Overlay their profiles on shared axes to see which host differs and on which metric. For example, if a web server has comparable CPU and memory usage but a much longer disk-usage axis, hover over that vertex to check its value and collection time. Open a Cross section view when overlapping profiles are difficult to separate.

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
| Data › Time period | Set the period used for the period-average overlay. The dashboard time period is used by default. |
| Data › History data limit | Limit History rows per numeric value type for averages over periods shorter than two hours (1,000–1,000,000, default 50,000). |
| Data › Latest fetch warning threshold | Show a warning when the target host count before legend filtering × the axis count reaches this value (10–100,000, default 500). |
| Data source widget / Grid | Choose the Stacked widget to mirror. Set Columns and Rows to 1–6 each (default 3 × 2). |

### Configure the hosts and axes to compare

1. Edit the dashboard, add an Overlay Radar Chart widget, and set **Role** to **Stacked**.
2. On the **Targets** tab, select hosts directly with **Host groups**, **Hosts**, or **Host patterns**. If you set both host groups and host patterns, only matching hosts within the selected groups are included.
3. On the **Axes** tab, click **Add**, use **Select** to choose a numeric item from a reference host, then set the range and add the axis. Repeat until you have three to eight axes.
4. Save to compare the latest values for the selected hosts on one radar chart. Hover over a vertex to see the host name, value, unit, and collection time.

| Targets tab | Axes tab |
| --- | --- |
| [![Targets tab with host groups, hosts, host patterns, and minimum available axes](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-settings-targets-en.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-settings-targets-en.png) | [![Axes tab listing six items with axis labels, ranges, and directions](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-settings-axes-en.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-settings-axes-en.png) |
| Fields for selecting hosts and setting the minimum number of available axes. | Six axes configured from a reference host. |

For example, if you select `CPU utilization` on the reference host, the widget uses a monitored numeric item with that same name on each target host. The **item name must match exactly**. If a host has several eligible items with that name, the widget uses the one with the lowest item ID.

For a first comparison, use hosts that share a template and choose items with the same units and meaning across them, such as CPU, memory, and disk utilization. An axis label is for display. The selected item's name still determines which items match.

#### Edit an axis

| Field | How to set it |
| --- | --- |
| Item | Select a monitored numeric item from the reference host. |
| Label | Enter a short chart label such as `CPU`. Leave it blank to use the item name. |
| Min value / Max value | Set the shared range for this metric. Enter finite values with the minimum below the maximum. For utilization in percent, start with 0 and 100. |
| Direction | Use **Normal** to put the maximum at the outer edge. With **Reversed**, the minimum is at the outer edge. For example, this can make lower latency extend farther out. |

[![CPU axis editor with a 0–100 range and normal direction](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-item-settings-en.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-item-settings-en.png)

The `CPU utilization` item appears as `CPU` on a normal 0–100 axis.

The plotted position is normalized as `(value − minimum) / (maximum − minimum)` and clipped to the axis range. On a normal 0–100 axis, a value of 75 appears three-quarters of the way out. Reversing the axis puts it one-quarter of the way out. The tooltip preserves the collected value and unit in both cases. Drag the rows on the **Axes** tab to set their order on the chart. **Duplicate** inserts a copy below the original.

## Dashboard Integration

### Add a Cross section widget (optional)

Add a second Overlay Radar Chart and set **Role** to **Cross section**. Select the Stacked widget you just configured under **Data source widget**, then set **Columns** and **Rows** under **Grid** to between 1 and 6 each (default 3 columns × 2 rows).

Cross section uses the data and colors from the Stacked widget and shows a chart for each host. The axis label at the bottom inside each card can wrap onto up to three lines.

For example, a 4 × 2 grid has eight cards per page. With 13 target hosts, use the arrows in the upper-right corner to move between two pages. Hiding a host in the Stacked legend dims its card in place, so you can still locate it in the grid.

### Connect Tree Navigator (optional)

1. Add Tree Navigator to the same dashboard page as the Stacked widget.
2. Open the Stacked widget's **Targets** tab. Set Tree Navigator as the source for **Host groups** to compare hosts in the selected group. Use **Hosts** if you want the Stacked widget to follow host selections.
3. Save and select a group or host in the tree. The Stacked chart updates its targets, and each Cross section widget connected to that Stacked widget follows the change.

For example, in a dashboard with `Web servers` and `Database servers`, link **Host groups** to Tree Navigator and select each group in turn. The axes remain configured on the Stacked widget. Choose items that match by name in both groups if you want the same metrics in both views.

To compare only the tree selection, clear any other host selectors and patterns carried over from a direct configuration. Explicitly selected hosts can be included in addition to the selected group. If a host pattern is set, it filters hosts within the selected group.

[![Tree Navigator selects Web, and Stacked and Cross section both show five hosts](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-tree-integration-en.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-tree-integration-en.png)

With `Web` selected in the tree, the Stacked and Cross section widgets both show the same five hosts.

### Reading the chart

| Feature | What you see and how to use it |
| --- | --- |
| Legend | Adjust the number of legend rows and click a host name to toggle its visibility. The reset button clears the legend filter. |
| Host count and page number | `4/13 hosts` means that 4 of the 13 target hosts are visible. The Cross section count covers all pages. In its upper-right corner, `1 / 2` means that the first of two pages is open. |
| Missing data and measured zero | In the Stacked chart, an axis uses the configured label color when none of the visible hosts has a value for it. A Cross section card uses that color when the host on that card has no value on the axis. A measured `0` is valid data. Hiding a host in the legend dims its entire Cross section card. |
| Points, lines, and areas | Use the controls above the chart to toggle points, lines, and filled areas. |

#### Latest values and average overlays

The host profiles use the latest collected value for each matched item. Hover over a vertex to check the value, unit, and collection time. Changing the **Time period** changes the calculation of the **Period average** overlay. The host profiles continue to use the latest values.

Select **Population average** or **Period average** from the menu above the Stacked chart. **Population average** averages each host's latest value on each axis. **Period average** calculates an average over the selected period for each host and axis, then averages those results across hosts. **Hiding hosts in the legend does not change which hosts are included in either average.**

<a href="https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-tooltip-average-en.png"><img src="https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-tooltip-average-en.png" width="360" alt="Stacked chart with a dashed population average and a tooltip showing web-03 CPU utilization at 50.3 percent and its collection time"></a>

The dashed line shows the population average. The tooltip at the CPU vertex shows the host, its collected value, and the collection time.

For periods shorter than two hours, **Period average** uses History. From two hours onward it uses Trends and weights each trend row by its sample count when calculating each host's average. The resulting host averages have equal weight. If the History row limit is reached, the widget warns you and calculates the average from the rows it retrieved.

Both averages are calculated separately for each axis, and hosts without a value on that axis are left out:

- **Population average** leaves out hosts whose item is missing or has no latest value.
- **Period average** leaves out hosts whose item is missing or has no data in the period.
- A collected value of 0 is a real value and is included.
- If no host has a value on an axis, the average has no value on that axis. Its vertex is drawn at the center and its tooltip shows **No value** instead of a number. If no axis has a value, the average overlay is not drawn.

Trends are stored once per hour, so for periods of two hours or more, values from the most recent hour may not be included yet. A host whose only data in the period is that recent data counts as having no data for **Period average**. Because the data source switches at two hours, a period just under two hours and one just over can give different averages for the same data.

#### Missing data

A missing item or a matched item with no collected value leaves the axis without data for that host. The missing point is drawn at the center. Use the no-data label color to distinguish missing data from a collected zero. In the Stacked chart the label is marked when every visible host lacks data on that axis. In a Cross section card the label reflects the data for that card's host.

[![Cross section cards comparing missing Disk and Inode data on edge-01 with a measured zero for Swap on edge-02](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-missing-data-en.png)](https://raw.githubusercontent.com/HOLOZTEK/zabbix-widget-overlay-radarchart/v1.0.0/docs/images/overlay-radar-missing-data-en.png)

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
- Host charts use the latest values. Maximum and minimum aggregation are unavailable.

## Requirements

- Zabbix 7.0 or 8.0 (tested with 7.0.32 and 8.0.0)
- PHP 8.3 or later
- RPM for Rocky Linux 9 or 10, DEB for Ubuntu 22.04 or 24.04
- A browser supported by the Zabbix frontend

## Installation

Choose the format for your environment. The RPM and DEB packages install the module as `overlay-radarchart` under `/usr/share/zabbix/ui/modules` if it exists, or under `/usr/share/zabbix/modules` otherwise.

### RPM

```bash
rpm -Uvh zabbix-widget-overlay-radarchart-1.0.0.noarch.rpm
```

### DEB

```bash
dpkg -i zabbix-widget-overlay-radarchart_1.0.0_all.deb
```

### Manual installation

Download the manual-installation ZIP from Releases. Extract it and copy the `overlay-radarchart` directory into the Zabbix modules directory.

```bash
unzip zabbix-widget-overlay-radarchart-1.0.0.zip
cp -r overlay-radarchart /usr/share/zabbix/ui/modules/
```

If `/usr/share/zabbix/ui/modules` does not exist, copy the directory into `/usr/share/zabbix/modules/`.

### Enable the module

In the Zabbix frontend, open **Administration → General → Modules**, click **Scan directory**, and enable **Overlay Radar Chart**.

## Documentation

- [Package changelog](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/blob/v1.0.0/debian/changelog) and [module manifest](manifest.json).

## Repository Layout

- Runtime code is in the repository root and in `actions/`, `assets/`, `includes/`, `locale/`, and `views/`.
- Package definitions are in `packaging/rpm/` and `debian/`. README screenshots are in `docs/images/`.

## Bundled dependencies

The widget bundles Apache ECharts 6.1.0, which is distributed under the Apache License 2.0. Apache ECharts includes ZRender (Apache License 2.0), code derived from d3.js (BSD 3-Clause License), and tslib helpers (0BSD). The full license texts and the upstream NOTICE are in [licenses/echarts/](licenses/echarts/). See [NOTICE](NOTICE) and [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md) for details.

## Maintainer

Developed and maintained by [HOLOZTEK](https://github.com/HOLOZTEK).

## License

This project is licensed under the [MIT License](LICENSE).

Copyright (c) 2026 ttake-55
HOLOZTEK by ttake-55
