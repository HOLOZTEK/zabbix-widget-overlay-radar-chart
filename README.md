# zabbix-widget-overlay-radarchart

English | [日本語](README.ja.md)

## Overview

Overlay Radar Chart is a Zabbix dashboard widget for comparing numeric items from multiple hosts on shared axes. Overlaying each host's values on one radar chart makes it easier to spot hosts with unusual patterns and metrics that vary widely across hosts.

A Stacked widget is enough to compare hosts. Add a Cross section widget to see their charts side by side. When you hide a host in the Stacked widget's legend, its Cross section card is dimmed.

[![The Stacked legend shows four of thirteen hosts, and the Cross section dims cards for hidden hosts](docs/images/overlay-radar-legend-en.png)](docs/images/overlay-radar-legend-en.png)

Zabbix dashboard screenshot using sample data. The Stacked widget is on the left and the Cross section is on the right.

Downloads are intended for users authorized under an agreement with the copyright holder. See the [license terms](#license).

[GitHub Releases](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/tag/v0.4.7) · [RPM](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.7/zabbix-widget-overlay-radarchart-0.4.7.noarch.rpm) · [DEB](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.7/zabbix-widget-overlay-radarchart_0.4.7_all.deb) · [ZIP](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.7/zabbix-widget-overlay-radarchart-0.4.7.zip)

## Requirements

- Zabbix 7.0 or 8.0 (tested with 7.0.32 and 8.0.0)
- PHP 8.3 or later
- RPM for Rocky Linux 9 or 10, DEB for Ubuntu 22.04 or 24.04
- A browser supported by the Zabbix frontend

## Installation

Choose the format for your environment. The RPM and DEB packages install the module as `overlay-radarchart` under `/usr/share/zabbix/ui/modules` if it exists, or under `/usr/share/zabbix/modules` otherwise.

### RPM

```bash
rpm -Uvh zabbix-widget-overlay-radarchart-0.4.7.noarch.rpm
```

### DEB

```bash
dpkg -i zabbix-widget-overlay-radarchart_0.4.7_all.deb
```

### Manual installation

Download the manual-installation ZIP from Releases. Extract it and copy the `overlay-radarchart` directory into the Zabbix modules directory.

```bash
unzip zabbix-widget-overlay-radarchart-0.4.7.zip
cp -r overlay-radarchart /usr/share/zabbix/ui/modules/
```

If `/usr/share/zabbix/ui/modules` does not exist, copy the directory into `/usr/share/zabbix/modules/`.

### Enable the module

In the Zabbix frontend, open **Administration → General → Modules**, click **Scan directory**, and enable **Overlay Radar Chart**.

## Configure the hosts and axes to compare

1. Edit the dashboard, add an Overlay Radar Chart widget, and set **Role** to **Stacked**.
2. On the **Targets** tab, select hosts directly with **Host groups**, **Hosts**, or **Host patterns**. If you set both host groups and host patterns, only matching hosts within the selected groups are included.
3. On the **Axes** tab, select three to eight numeric items from a reference host. Set the range for each axis and adjust the label and direction as needed.
4. Save to compare the latest values for the selected hosts on one radar chart. Hover over a vertex to see the host name, value, unit, and collection time.

For example, if you select `CPU utilization` on the reference host, the widget uses a monitored numeric item with that same name on each target host. The **item name must match exactly**. If a host has several eligible items with that name, the widget uses the one with the lowest item ID.

The plotted position is normalized as `(value − minimum) / (maximum − minimum)`. Values outside the range are drawn at the nearest end of the axis, and tooltips show the collected value. The minimum must be lower than the maximum. **Normal** puts the maximum on the outer edge, and **Reversed** puts the minimum there.

## Add a Cross section widget (optional)

Add a second Overlay Radar Chart and set **Role** to **Cross section**. Select the Stacked widget you just configured under **Data source widget**, then set **Columns** and **Rows** under **Grid** to between 1 and 6 each (default 3 columns × 2 rows).

Cross section uses the data and colors from the Stacked widget and shows a chart for each host. The axis label at the bottom inside each card can wrap onto up to three lines.

## Connect Tree Navigator (optional)

Add Tree Navigator to the same dashboard page. On the Stacked widget's **Targets** tab, set Tree Navigator as the source for **Host groups** or **Hosts**, depending on the selection you want to receive. A selection in the tree updates the hosts in the Stacked widget and any Cross section widget linked to it.

## Reading the chart

| Feature | What you see and how to use it |
| --- | --- |
| Legend | Adjust the number of legend rows and click a host name to toggle its visibility. The reset button clears the legend filter. |
| Host count and page number | `4/13 hosts` means that 4 of the 13 target hosts are visible. The Cross section count covers all pages. In its upper-right corner, `1 / 2` means that the first of two pages is open. |
| Missing data and measured zero | In the Stacked chart, an axis uses the configured label color when none of the visible hosts has a value for it. A Cross section card uses that color when the host on that card has no value on the axis. A measured `0` is valid data. Hiding a host in the legend dims its entire Cross section card. |
| Points, lines, and areas | Use the controls above the chart to toggle points, lines, and filled areas. |

**Population average** averages each host's latest displayed value on each axis. **Time average** calculates an average over the selected period for each host and axis, then averages those results across hosts. **Hiding hosts in the legend does not change which hosts are included in either average.**

## Settings

The Stacked widget has four tabs (**Targets**, **Axes**, **Display**, and **Data**). Unsaved values are kept when you switch tabs. If an input is invalid, the form opens its tab and marks the field or axis row.

| Setting | What it controls |
| --- | --- |
| Role | Choose **Stacked** to overlay hosts or **Cross section** to display a card for each host. |
| Targets › Host groups / Hosts / Host patterns | Choose the hosts to compare. Host patterns accept the wildcard `*`. |
| Targets › Minimum available axes | Hide hosts with values on fewer axes than this number. The default is `1`. |
| Axes | Set the label, item, range, and direction. Drag rows to reorder axes or use the actions to edit, duplicate, or remove a row. |
| Display › Initial display / Host | Set initial point, line, and area visibility, and the line width, point size, and area opacity for hosts. |
| Display › Grid lines | Set the grid line color and width. |
| Display › Average | Set the average overlay's color, line width, line style, and point size. |
| Display › No-data axis labels | Set the axis-label color for missing data. The default is light gray. |
| Data › Time period | Set the period used for the time-average overlay. |
| Data › History data limit | Limit History rows used for averages over periods shorter than two hours (1,000–1,000,000, default 50,000). |
| Data › Latest fetch warning threshold | Show a warning when the target host count before legend filtering × the axis count reaches this value (10–100,000, default 500). |
| Data source widget / Grid | Choose the Stacked widget to mirror and the number of columns and rows for Cross section cards. |

## Known limitations

- Numeric float and numeric unsigned items are supported.
- Host charts use the latest values. Maximum and minimum aggregation are unavailable.

## License

The widget and its accompanying documentation are proprietary and confidential. Use is subject to an agreement with the copyright holder. Unauthorized copying, redistribution, and use are prohibited. See [LICENSE](LICENSE) for the full terms.

The bundled Apache ECharts and ZRender components are distributed under Apache License 2.0. See [NOTICE](NOTICE) and [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md) for details.

## Maintainer

Developed and maintained by [HOLOZTEK](https://github.com/HOLOZTEK).
