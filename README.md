# zabbix-widget-overlay-radar-chart

English | [日本語](README.ja.md)

## Overview

Overlay Radar Chart is a Zabbix dashboard widget for comparing the latest values of multiple hosts on shared radar axes. Select three to eight numeric items, such as CPU, memory, and disk utilization, and compare each host with a **Population average** or **Period average**.

The **Role** setting offers two modes. **Stacked** overlays the host profiles on one chart and can be used on its own. **Cross section** uses a Stacked widget as its data source and displays a chart for each host with the same axes and colors. Hiding a host in the Stacked legend dims its Cross section card. Tree Navigator can optionally supply hosts or host groups to Stacked.

<a href="docs/images/overlay-radar-legend-en.png"><img src="docs/images/overlay-radar-legend-en.png" width="750" alt="The Stacked legend shows four of thirteen hosts, and the Cross section dims cards for hidden hosts" /></a>

The sample dashboard shows Stacked on the left and Cross section on the right. The legend shows 4 of the 13 target hosts.

[Latest release](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/tag/v1.0.1) | [RPM](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart-1.0.1.noarch.rpm) | [DEB](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart_1.0.1_all.deb) | [ZIP](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart-1.0.1.zip)

## Why Overlay Radar Chart?

CPU, memory, and disk utilization are easier to compare when hosts share the same axes. Overlaying the host profiles makes it easier to see which hosts and metrics differ. Cross section shows the same comparison one host at a time.

For example, if one server uses more disk space than the others while CPU and memory usage are similar, hover over the disk vertex to check the collected value, unit, and time.

For independent charts per host with a choice of Latest, Max, Min, or Avg for each item, see [Radar Chart](https://github.com/HOLOZTEK/zabbix-widget-radar-chart).

## Features

| Function | Description |
| --- | --- |
| Stacked chart and legend | Overlays the latest values from multiple hosts and filters the displayed hosts through the legend. |
| Cross section grid | Displays a chart for each host using the same axes and colors as Stacked. |
| Average overlays | Displays the Population average of the latest values or the Period average for the selected period. |
| Per-axis range and direction | Normalizes item values to their configured ranges and supports reversed axes. |
| Missing-data labels and filtering | Marks axes without values and filters hosts by the number of available axes. |
| Tree Navigator integration | Receives groups or hosts selected in Tree Navigator on the dashboard. |

<table>
  <tr>
    <td align="center" valign="top" width="50%">
      <strong>Average overlay and tooltip</strong><br />
      <a href="docs/images/overlay-radar-tooltip-average-en.png"><img src="docs/images/overlay-radar-tooltip-average-en.png" width="300" alt="Stacked chart with a dashed population average and a tooltip showing web-03 CPU utilization at 50.3 percent and its collection time" /></a><br />
      Population average shown as a dashed line, with a tooltip for the CPU value.
    </td>
    <td align="center" valign="top" width="50%">
      <strong>Missing data and measured zero</strong><br />
      <a href="docs/images/overlay-radar-missing-data-en.png"><img src="docs/images/overlay-radar-missing-data-en.png" width="300" alt="Cross section cards comparing missing Disk and Inode data on edge-01 with a measured zero for Swap on edge-02" /></a><br />
      Cross section labels identify missing values. A measured zero retains the usual label color.
    </td>
  </tr>
</table>

## Settings

The Stacked widget form has four tabs (**Targets**, **Axes**, **Display**, and **Data**). The form preserves unsaved values when switching tabs. Validation opens the tab with the error and marks the field or axis row.

| Setting | Description |
| --- | --- |
| Role | Choose **Stacked** to overlay hosts or **Cross section** to display a card for each host. |
| Targets › Host groups / Hosts / Host patterns | Choose the hosts to compare. Host patterns accept the wildcard `*`. |
| Targets › Minimum available axes | Hide hosts with values on fewer axes than this number (1–8, default 1). For a CPU, memory, and disk chart, a setting of 3 requires a value on all three axes. |
| Axes | Set the label, item, range, and direction. Drag rows to reorder axes or use the actions to edit, duplicate, or remove a row. |
| Display › Initial display / Host | Set initial point, line, and area visibility. Set host line width (1–10, default 2), point size (1–20, default 4), or area opacity (0–100%, default 25%). |
| Display › Grid lines | Set the grid line color and width (1–5, default 1). |
| Display › Average | Set the average overlay's color, line width (1–10, default 2), line style (solid or dashed, default dashed), and point size (1–20, default 3). |
| Display › No-data axis labels | Set the axis-label color for missing data. The default is light gray. |
| Data › Time period | Set the period used for the **Period average** overlay. The dashboard time period is used by default. |
| Data › History data limit | Limit the number of History rows fetched per numeric value type for periods shorter than two hours (1,000–1,000,000, default 50,000). |
| Data › Latest fetch warning threshold | Show a warning when the target host count before legend filtering × the axis count reaches this value (10–100,000, default 500). |
| Data source widget / Grid | Choose the Stacked widget to mirror. Set Columns and Rows to 1–6 each (default 3 × 2). |

### Configure the hosts and axes to compare

1. Edit the dashboard, add an Overlay Radar Chart widget, and set **Role** to **Stacked**.
2. On the **Targets** tab, select hosts directly with **Host groups**, **Hosts**, or **Host patterns**. If you set both host groups and host patterns, only matching hosts within the selected groups are included.
3. On the **Axes** tab, click **Add**, use **Select** to choose a numeric item from a reference host, then set the range and add the axis. Repeat until you have three to eight axes.
4. Save to compare the latest values for the selected hosts on one radar chart. Hover over a vertex to see the host name, value, unit, and collection time.

<table>
  <tr>
    <td align="center" valign="top" width="50%">
      <strong>Targets</strong><br />
      <a href="docs/images/overlay-radar-settings-targets-en.png"><img src="docs/images/overlay-radar-settings-targets-en.png" width="300" alt="Targets tab with host groups, hosts, host patterns, and minimum available axes" /></a><br />
      Select the hosts and set the minimum number of available axes.
    </td>
    <td align="center" valign="top" width="50%">
      <strong>Axes</strong><br />
      <a href="docs/images/overlay-radar-settings-axes-en.png"><img src="docs/images/overlay-radar-settings-axes-en.png" width="300" alt="Axes tab listing six items with axis labels, ranges, and directions" /></a><br />
      Configure the items, ranges, and directions for each axis.
    </td>
  </tr>
</table>

For example, if you select `CPU utilization` on the reference host, the widget uses a monitored numeric item with that same name on each target host. The **item name must match exactly**. If a host has several eligible items with that name, the widget uses the one with the lowest item ID. With no matching item, that axis has no data for the host.

Hosts that share a template are a good starting point. Check that matching items measure the same thing in the same units on all target hosts. The widget uses the selected item's name for matching and the axis label for display.

#### Edit an axis

| Field | How to set it |
| --- | --- |
| Item | Select a monitored numeric item from the reference host. |
| Label | Enter a short chart label such as `CPU`. Leave it blank to use the item name. |
| Min value / Max value | Set the shared range for this metric. Enter finite values with the minimum below the maximum. For utilization in percent, start with 0 and 100. |
| Direction | Use **Normal** to put the maximum at the outer edge. With **Reversed**, the minimum is at the outer edge. For example, this can make lower latency extend farther out. |

<a href="docs/images/overlay-radar-item-settings-en.png"><img src="docs/images/overlay-radar-item-settings-en.png" width="620" alt="CPU axis editor with a 0–100 range and normal direction" /></a>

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

<a href="docs/images/overlay-radar-tree-integration-en.png"><img src="docs/images/overlay-radar-tree-integration-en.png" width="750" alt="Tree Navigator selects Web, and Stacked and Cross section both show five hosts" /></a>

With `Web` selected in the tree, the Stacked and Cross section widgets both show the same five hosts.

### Sample dashboard

[Sample dashboard ZIP for Zabbix 8.0](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart-1.0.1-sample-dashboard-zbx80.zip) provides two pages with fictional hosts, one with fixed targets and one with Tree Navigator. Enable Overlay Radar Chart, then follow the sample ZIP's README to import the YAML and re-link the axes. The sample README also explains how to load example values. Enable Tree Navigator to use the second page's navigator.

## Behavior

### Reading the chart

| Feature | What you see and how to use it |
| --- | --- |
| Legend | Adjust the number of legend rows and click a host name to toggle its visibility. The reset button clears the legend filter. |
| Host count and page number | `10/13 hosts` means that 10 of the 13 target hosts are visible. The overview screenshot shows `4/13 hosts` after a different legend selection. The Cross section count covers all pages, while the grid determines the number of cards per page. In the upper-right corner, `1 / 2` means that the first of two pages is open. |
| Missing data and measured zero | In the Stacked chart, an axis uses the configured label color when none of the visible hosts has a value for it. A Cross section card uses that color when the host on that card has no value on the axis. A measured `0` is valid data. Hiding a host in the legend dims its entire Cross section card. |
| Points, lines, and areas | Use the controls above the chart to toggle points, lines, and filled areas. |

### Latest values and average overlays

The host profiles use the latest collected value for each matched item. Hover over a vertex to check the value, unit, and collection time. Changing the **Time period** updates the **Period average** overlay.

Population average uses the latest value from each host on each axis. Period average first calculates each host’s average over the selected period, then gives each host equal weight. Both calculations exclude missing values and include measured zeros. If no host has data for an axis, no average is shown for that axis. Hiding hosts in the legend does not change the averages.

Choose the overlay from the menu above the Stacked chart. The **Minimum available axes** setting can exclude a host.

For example, if five hosts have values of `60`, `70`, `80`, a measured `0`, and one missing value, the average is `(60 + 70 + 80 + 0) / 4 = 52.5`. The widget calculates the average before applying the axis range and direction.

When no host has a value on an axis, the average vertex is drawn at the center and its tooltip shows **No value**. If every axis lacks data, the average overlay is omitted.

#### How the selected period is calculated

For periods shorter than two hours, **Period average** uses the arithmetic mean of History samples for each host and axis. If the History row limit is reached, the widget shows a warning and calculates the average from the rows it retrieved. At two hours or longer, it uses hourly Trends and weights each hourly average by its sample count within each host.

The most recent hour may still be waiting to be written to Trends. If a host only has data from that hour on an axis, it can be excluded from the average for that axis. The switch from History to Trends at two hours can change the average for the same underlying data.

### Missing data

A missing item or a matched item with no collected value leaves the axis without data for that host. The chart places the missing point at the center. In the Stacked chart the label is marked when every visible host lacks data on that axis. When only some hosts lack data, check the axis-label color on their Cross section cards to distinguish missing measurements from measured zeros. A dimmed card indicates that the entire host is hidden by the Stacked legend.

In Cross section, `edge-01` has no **Disk** or **Inode** data, so those labels are light gray. On `edge-02`, **Swap** has a measured value of `0`. Its point is at the center, and its label keeps its usual color.

### Theme

#### Dark theme

Ordinary axis labels, Cross section host names, host counts, and page numbers use the theme's text color. Cross section cards have transparent backgrounds and visible borders. Missing-data labels, series, and average lines use their configured colors.

<a href="docs/images/overlay-radar-dark-blue.png"><img src="docs/images/overlay-radar-dark-blue.png" width="420" alt="Dark blue sample with normal and missing labels and bordered, transparent Cross section cards" /></a>

Dark blue example with sample hosts. The gray **Disk** and **Inode** labels in the first card mark missing values.

If the average line is hard to see against a dark background, change its color in the Stacked widget's **Display** tab under **Average**.

### Troubleshooting

| Symptom | What to check |
| --- | --- |
| No hosts are shown | Check the selected host group, hosts, or host pattern and that you can see those monitored hosts in Zabbix. Compare the number of items with collected values against **Minimum available axes**. |
| One axis has no data | On the affected host, check for a monitored numeric item with exactly the same name and confirm that it has a latest value. |
| Cross section is empty or shows the wrong hosts | Check that **Data source widget** points to the intended Stacked widget on the dashboard page. Confirm that the Stacked widget currently has data. |
| A warning appears above the chart | Narrow the host scope or reduce the number of axes if the latest-value warning appears. For a History limit warning, adjust the period or row limit and check whether the average still represents the intended period. |

## Known limitations

- Numeric float and numeric unsigned items are supported.
- Each host's profile uses the latest values. Per-item Max, Min, and Avg are unavailable. The two averages are overlays for comparing hosts.

## Requirements

- Supported versions: Zabbix 7.0 and 8.0
- Tested versions: Zabbix 7.0.32 and 8.0.0
- PHP 8.3 or later
- A browser supported by the Zabbix frontend

### Tested environments

Installation and removal were tested with both RPM and DEB.

| OS | PHP used in testing | Preparation |
| --- | --- | --- |
| Rocky Linux 9.8 | 8.3.36 | Use the AppStream `php:8.3` module stream. |
| Rocky Linux 10.2 | 8.3.36 and 8.4.27 | The OS-provided PHP 8.3 meets the requirement. |
| Ubuntu 22.04 | 8.3.36 (Apache) | The standard PHP 8.1 falls below the requirement. Prepare PHP 8.3 or later for the Zabbix frontend before installation. The test used the PHP packages from the Ondřej Surý PPA. |
| Ubuntu 24.04 | 8.3.6 | The OS-provided PHP 8.3 meets the requirement. |

## Installation

Download the package for your [environment](#requirements) from [GitHub Releases](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases). Run the command for the selected package from the download directory in a shell with installation privileges.

| Package | Environment | Download |
| --- | --- | --- |
| RPM | Rocky Linux 9 or 10 | [zabbix-widget-overlay-radar-chart-1.0.1.noarch.rpm](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart-1.0.1.noarch.rpm) |
| DEB | Ubuntu 22.04 or 24.04 | [zabbix-widget-overlay-radar-chart_1.0.1_all.deb](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart_1.0.1_all.deb) |
| Manual-installation ZIP | Manual installation into the Zabbix modules directory | [zabbix-widget-overlay-radar-chart-1.0.1.zip](https://github.com/HOLOZTEK/zabbix-widget-overlay-radar-chart/releases/download/v1.0.1/zabbix-widget-overlay-radar-chart-1.0.1.zip) |

### RPM package

```bash
dnf install ./zabbix-widget-overlay-radar-chart-1.0.1.noarch.rpm
```

### DEB package

```bash
apt install ./zabbix-widget-overlay-radar-chart_1.0.1_all.deb
```

RPM and DEB put the module files in `/usr/share/zabbix-widget-overlay-radar-chart/`. Their installation scripts copy the module to `/usr/share/zabbix/ui/modules/holoztek_overlay_radar_chart` if the `ui/modules` directory exists, or to `/usr/share/zabbix/modules/holoztek_overlay_radar_chart` otherwise. The tested Zabbix 8.0 setup used the first path, and the tested 7.0 setups used the second.

### Manual installation

Use the manual-installation ZIP attached to the release under **Assets**. GitHub lists its automatically generated **Source code (zip)** archive separately. Extract the manual-installation ZIP and copy the `holoztek_overlay_radar_chart` directory into the Zabbix modules directory.

```bash
unzip zabbix-widget-overlay-radar-chart-1.0.1.zip
cp -r holoztek_overlay_radar_chart /usr/share/zabbix/ui/modules/
```

If `/usr/share/zabbix/ui/modules` does not exist, copy the directory into `/usr/share/zabbix/modules/`.

### After installation

1. In the Zabbix frontend, open **Administration → General → Modules**, click **Scan directory**, and enable **Overlay Radar Chart**.
2. [Add a Stacked widget and configure its target hosts and axes](#configure-the-hosts-and-axes-to-compare). Save the widget to display the comparison.
3. Optionally [add a Cross section widget](#add-a-cross-section-widget-optional) to see a chart for each host.
4. Optionally [connect Tree Navigator](#connect-tree-navigator-optional) to switch between hosts or groups on the dashboard.

## Documentation

- [Package changelog](debian/changelog)
- [Module manifest](manifest.json)

## Repository Layout

- Runtime module: repository root, `actions/`, `assets/`, `includes/`, `locale/`, and `views/`
- Packaging: `packaging/rpm/` and `debian/`
- Screenshots: `docs/images/`

## Bundled dependencies

The widget bundles Apache ECharts 6.1.0 and ZRender under Apache License 2.0. Apache ECharts includes code derived from d3.js under the BSD 3-Clause License and tslib helpers under the Zero-Clause BSD License. See the [upstream license files](licenses/echarts/), [NOTICE](NOTICE), and [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).

## Maintainer

Developed and maintained by [HOLOZTEK](https://github.com/HOLOZTEK).

See [Development Approach](https://github.com/HOLOZTEK#development-approach) for how HOLOZTEK uses AI in development.

## License

The widget and its accompanying documentation are licensed under the [MIT License](LICENSE).

Copyright (c) 2026 ttake-55

HOLOZTEK by ttake-55
