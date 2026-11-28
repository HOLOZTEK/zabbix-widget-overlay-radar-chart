# zabbix-widget-overlay-radarchart

English | [日本語](README.ja.md)

Overlay Radar Chart is a Zabbix dashboard widget that draws the same numeric items from many hosts as semi-transparent polygons on one radar chart. Hosts that stand out from the rest, unbalanced profiles, and deviations from the group average become visible at a glance.

## Usage example

You run seven web servers and want to know which one behaves differently.

1. Add an Overlay Radar Chart widget with the role **Stacked**. On the **Targets** tab, select the host group `Web servers`.
2. On the **Axes** tab, add six items from one of the servers: `CPU utilization`, `Memory utilization`, `Load average (1m avg)`, `Space utilization` of `/`, `Number of processes`, and `Interface eth0: Bits received`. Set a range for each axis (for example 0–100 for percentages).
3. Save. All seven servers appear as overlapping polygons. A server whose polygon sticks out on one axis is the one to investigate. Point at a vertex to see the host, value, unit, and collection time.
4. Optionally add a second Overlay Radar Chart widget with the role **Cross section** and select the first widget as its data source. It shows one small radar chart per host in a 3 × 3 grid, using the same data and colors.

Click hosts in the legend to hide them. The host count above the chart then reads, for example, "3/7 hosts" (point at it to see "3 of 7 hosts shown"). When all hosts are shown, it reads "7 hosts".

## Download

| Package | Link |
|---|---|
| RPM (Rocky Linux 9 / 10) | [zabbix-widget-overlay-radarchart-0.4.7.noarch.rpm](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.7/zabbix-widget-overlay-radarchart-0.4.7.noarch.rpm) |
| DEB (Ubuntu 22.04 / 24.04) | [zabbix-widget-overlay-radarchart_0.4.7_all.deb](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.7/zabbix-widget-overlay-radarchart_0.4.7_all.deb) |
| ZIP (manual installation) | [zabbix-widget-overlay-radarchart-0.4.7.zip](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases/download/v0.4.7/zabbix-widget-overlay-radarchart-0.4.7.zip) |

All releases: [GitHub Releases](https://github.com/HOLOZTEK/zabbix-widget-overlay-radarchart/releases)

## Requirements

- Zabbix 7.0 or 8.0 (tested with 7.0.32 and 8.0.0)
- PHP 8.3 or later
- RPM: Rocky Linux 9 / 10. DEB: Ubuntu 22.04 / 24.04
- A browser supported by the Zabbix frontend

> **PHP 8.0 notice:** PHP 8.0.x can crash PHP-FPM workers (SIGSEGV) when several widget forms are processed while a dashboard is drawn. Use PHP 8.3 or later.

## Setup

Follow these steps in order.

### 1. Install the package

RPM:

```bash
rpm -Uvh zabbix-widget-overlay-radarchart-0.4.7.noarch.rpm
```

DEB:

```bash
dpkg -i zabbix-widget-overlay-radarchart_0.4.7_all.deb
```

The packages place the module as `overlay-radarchart` in `/usr/share/zabbix/ui/modules` when that directory exists (for example, Zabbix 8.0 RPM packages), otherwise in `/usr/share/zabbix/modules`.

ZIP (manual installation): extract the archive and copy the `overlay-radarchart` directory into the module directory.

```bash
unzip zabbix-widget-overlay-radarchart-0.4.7.zip
cp -r overlay-radarchart /usr/share/zabbix/ui/modules/   # or /usr/share/zabbix/modules/
```

### 2. Enable the module

In the Zabbix frontend, open **Administration → General → Modules**, click **Scan directory**, and enable **Overlay Radar Chart**.

### 3. Add the Stacked widget

Edit a dashboard, add a widget, choose the type **Overlay Radar Chart**, and keep the role **Stacked**. The Stacked widget reads the data and draws all hosts on one chart. Its settings are split into four tabs.

| Tab | What to set |
|---|---|
| **Targets** | The hosts to compare: **Host groups**, **Hosts**, and/or **Host patterns** (wildcards with `*`). Host groups can also come from a navigator widget such as Tree Navigator. **Minimum available axes** hides hosts with values on fewer axes than this number (default 1). |
| **Axes** | Three to eight numeric items. Each row shows the drag handle, **Label**, **Item** (with its host), **Range**, **Direction**, and the actions **Edit**, **Duplicate**, and **Remove**. Drag rows to change the order; the saved order is the order of the axes on the chart. Duplicate inserts a copy directly below the original. Long item names are shortened with …; point at them to see the full name with the host. |
| **Display** | One row per drawn element. **Initial display**: point, line, area. **Host**: line width, point size, area opacity (%). **Grid lines**: color palette, line width. **Average**: color palette, line width, line style, point size. **No-data axis labels**: color palette (default light grey). Point at a palette to see what it sets. |
| **Data** | **Time period**, **History data limit**, and **Latest fetch warning threshold**. The warning threshold is compared with the number of displayed hosts multiplied by the number of axes; when it is reached, a warning appears above the chart. Hosts are counted after the minimum available axes filter and before hosts are hidden in the legend. With the default of 500, the warning appears from 84 hosts with 6 axes, or from 63 hosts with 8 axes. |

Unsaved values are kept when you switch tabs. If a value is invalid when you save, the form opens the tab that contains it and marks the field (or the axis row) in red.

### 4. Edit each axis

In the axis dialog, select an item and set:

- **Label**: the text shown on the chart. Leave it empty to use the item name.
- **Min value** and **Max value**: the range of the axis. Values outside the range are drawn at the center or the outer edge. Tooltips always show the collected value. Min must be smaller than Max.
- **Direction**: **Normal** puts Max on the outer edge. **Reversed** puts Min on the outer edge, which suits metrics where smaller is better (for example response time).

### 5. Save and check the chart

Use the controls at the top of the widget to show or hide points, lines, and areas, to add an average overlay (**Population average** or **Time average**), and to hide hosts that have no data at all. Click hosts in the legend to hide them; the reset icon shows them again.

### 6. (Optional) Add a Cross section widget

Add another Overlay Radar Chart widget and set:

- **Role**: **Cross section**
- **Data source widget**: the Stacked widget from step 3
- **Grid**: **Columns** and **Rows** (1–6 each, default 3 × 2)

The Cross section widget does not read data itself. It mirrors the hosts, colors, axes, average overlay, legend filter, and no-data label color of the Stacked widget, one host per card. Use the page buttons when there are more hosts than cards. The host count is the same as on the Stacked widget and covers all pages.

### 7. (Optional) Link a navigator

On the **Targets** tab, set **Host groups** to receive its value from a navigator widget (for example Tree Navigator). Selecting a group in the navigator then changes the hosts shown in both the Stacked and the Cross section widget.

## How items are matched across hosts

You select each axis item on one host. The widget then looks for the same item on every target host:

- Items are matched by **item name** exactly as configured in Zabbix, not by item key, template, or host.
- Only monitored items of type numeric float or numeric unsigned are used.
- If a host has several items with the same name, the one with the smallest item ID is used.
- If a host has no matching item, or the item has no value yet, that axis has no data for that host. The point is drawn as the value 0, and the tooltip shows the dashboard time period instead of a collection time.
- When none of the displayed hosts has data for an axis, the axis label is drawn in the color set for **No-data axis labels** (Display tab). A value of 0 is data and uses the normal label color.

Items that come from the same template usually have the same name on every host, so they match without extra work. If item names differ between hosts (for example because the item was renamed on one host), those hosts show no data for that axis.

## Features

- Semi-transparent overlay of all target hosts on one radar chart
- Stacked and Cross section roles; the Cross section grid pages through the hosts without reading data again
- Population average (latest values) and time average (History below two hours, Trends otherwise) overlays with their own style
- Per-axis minimum, maximum, and normal or reversed direction
- Legend with host hiding, paging, row count buttons, and reset
- Tooltips with host, value, unit, and collection time
- Warnings when the History row limit is reached or when hosts × axes reaches the warning threshold
- English and Japanese user interface

## Known limitations

- Only numeric float and numeric unsigned items are supported.
- When both **Host groups** and **Host patterns** are set, the patterns are evaluated only inside the selected groups (the fields are not combined with OR).
- Host polygons always use the latest value. Max and min aggregation is not implemented.
- With the default **Minimum available axes** value of 1, hosts with no data on any axis are not drawn.
- Earlier versions could take axes from a Metric Navigator widget (`mn_selection`). New widgets no longer show the data source selection. Widgets that were saved with the Metric Navigator source keep working and show the selection when you edit them.

## Package contents

The RPM, DEB, and ZIP are built from the same revision. Each contains the module files, `README.md`, `README.ja.md`, `LICENSE`, `NOTICE`, and `THIRD_PARTY_NOTICES.md`. The RPM and DEB keep a copy in `/usr/share/zabbix-widget-overlay-radarchart/` and copy it to the module directory during installation.

## Bundled dependencies

`assets/js/echarts.min.js` is a minified build of Apache ECharts, including ZRender, distributed under the Apache License 2.0. See [NOTICE](NOTICE) and [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).

## Maintainer

Developed and maintained by [HOLOZTEK](https://github.com/HOLOZTEK).

## License

This project is proprietary software. Unauthorized copying, redistribution, or use is prohibited. Use is allowed only under an agreement with the copyright holder. See [LICENSE](LICENSE) for the complete terms.

The bundled Apache ECharts and ZRender components remain subject to the Apache License 2.0.
