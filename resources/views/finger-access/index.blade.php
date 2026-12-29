<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Monitoring Finger Akses Unit 2</title>
    <style>
        :root {
            --bg: #f5f7fa;
            --card: #ffffff;
            --border: #e2e8f0;
            --text: #1f2937;
            --muted: #6b7280;
            --green: #15803d;
            --green-bg: #dcfce7;
            --red: #b91c1c;
            --red-bg: #fee2e2;
            --gray: #4b5563;
            --gray-bg: #f1f5f9;
            --accent: #1d4ed8;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 24px 16px 48px;
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            font-size: 15px;
            line-height: 1.45;
        }

        .container { max-width: 1180px; margin: 0 auto; }

        .header {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .header h1 { margin: 0 0 4px; font-size: 24px; letter-spacing: -0.01em; }
        .subtitle { margin: 0; color: var(--muted); font-size: 14px; }

        .header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        .header-actions form { margin: 0; }

        .logout {
            font: inherit;
            font-size: 13px;
            color: var(--text);
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 8px 12px;
            cursor: pointer;
        }

        .logout:hover { border-color: var(--accent); color: var(--accent); }

        .live {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--muted);
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 8px 12px;
        }

        .dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--green);
            box-shadow: 0 0 0 3px var(--green-bg);
            transition: background 0.2s ease, box-shadow 0.2s ease;
        }

        .live.is-disconnected .dot { background: var(--red); box-shadow: 0 0 0 3px var(--red-bg); }
        .live.is-disconnected { color: var(--red); }

        .summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 14px 16px;
        }

        .card-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .card-value { font-size: 26px; font-weight: 600; line-height: 1.1; }
        .card-value.online { color: var(--green); }
        .card-value.offline { color: var(--red); }
        .card-value.unknown { color: var(--gray); }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
            align-items: center;
        }

        .toolbar input[type="search"],
        .toolbar select {
            font: inherit;
            font-size: 14px;
            color: var(--text);
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 9px 12px;
            min-width: 210px;
        }

        .toolbar input[type="search"] { flex: 1 1 260px; }
        .toolbar input:focus, .toolbar select:focus { outline: 2px solid #bfdbfe; border-color: var(--accent); }

        .btn {
            display: inline-block;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            color: #fff;
            background: var(--accent);
            border: none;
            border-radius: 8px;
            padding: 9px 14px;
            white-space: nowrap;
            cursor: pointer;
        }

        .btn:hover { background: #1e40af; }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; }

        .btn-secondary {
            display: inline-block;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            color: var(--text);
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 9px 14px;
            cursor: pointer;
        }

        .btn-secondary:hover { border-color: var(--accent); color: var(--accent); }

        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 50;
        }

        .modal-backdrop.is-open { display: flex; }

        .modal-dialog {
            width: 100%;
            max-width: 480px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.18);
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 18px;
        }

        .modal-close {
            font: inherit;
            font-size: 22px;
            line-height: 1;
            color: var(--muted);
            background: transparent;
            border: none;
            padding: 4px 8px;
            cursor: pointer;
        }

        .modal-close:hover { color: var(--text); }

        .form-group { margin-bottom: 14px; }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 5px;
        }

        .form-group input {
            width: 100%;
            font: inherit;
            font-size: 14px;
            color: var(--text);
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 9px 12px;
        }

        .form-group input:focus { outline: 2px solid #bfdbfe; border-color: var(--accent); }
        .form-group input.is-invalid { border-color: var(--red); }

        .field-error {
            margin: 4px 0 0;
            font-size: 12px;
            color: var(--red);
            min-height: 16px;
        }

        .form-error {
            margin-bottom: 14px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            color: var(--red);
            background: var(--red-bg);
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 18px;
        }

        .table-wrap { overflow-x: auto; }

        .unit { margin-bottom: 24px; }

        .unit h2 {
            display: flex;
            align-items: baseline;
            gap: 10px;
            font-size: 16px;
            margin: 0 0 10px;
        }

        .unit h2 .count { font-size: 13px; font-weight: 400; color: var(--muted); }

        table {
            width: 100%;
            border-collapse: collapse;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
            font-size: 14px;
        }

        thead th {
            text-align: left;
            background: #f8fafc;
            color: var(--muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 10px 12px;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        tbody td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #f8fafc; }

        /* IP tidak boleh pecah jadi dua baris. */
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 13px; white-space: nowrap; }

        .pill {
            display: inline-block;
            min-width: 74px;
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.05em;
            padding: 3px 8px;
            border-radius: 999px;
        }

        .pill-online { color: var(--green); background: var(--green-bg); }
        .pill-offline { color: var(--red); background: var(--red-bg); }
        .pill-unknown { color: var(--gray); background: var(--gray-bg); }

        /* Sel uptime: angka 24 jam dan strip batang harian. */
        .uptime-cell {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .uptime-value {
            min-width: 34px;
            font-variant-numeric: tabular-nums;
        }

        .uptime-bars {
            display: flex;
            align-items: flex-end;
            gap: 2px;
            height: 24px;
            padding: 2px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 4px;
        }

        .uptime-bar {
            width: 5px;
            min-height: 2px;
            border-radius: 1px;
            background: var(--green);
        }

        /* Hari di bawah batas uptime sehat dianggap bermasalah. */
        .uptime-bar.is-offline { background: var(--red); }

        /* Hari tanpa data tampil abu-abu setinggi penuh. */
        .uptime-bar.is-null { height: 100%; background: var(--border); }

        .empty {
            display: none;
            padding: 28px;
            text-align: center;
            color: var(--muted);
            background: var(--card);
            border: 1px dashed var(--border);
            border-radius: 10px;
        }

        .empty.is-visible { display: block; }

        .footer { margin-top: 24px; font-size: 12px; color: var(--muted); text-align: center; }

        @media (max-width: 760px) {
            .summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .header { align-items: flex-start; }
            table { min-width: 640px; }
        }
    </style>
</head>
<body>
<div class="container">
    <header class="header">
        <div>
            <h1>Monitoring Finger Akses Unit 2</h1>
            <p class="subtitle">Status perangkat fingerprint per ruangan &middot; PT Sanbe Farma Unit 2</p>
        </div>
        <div class="header-actions">
            <div class="live" id="live">
                <span class="dot" aria-hidden="true"></span>
                <span id="live-text">Menghubungkan...</span>
                <span>&middot;</span>
                <span>Diperbarui: <strong id="last-updated">{{ $lastUpdated ?? '-' }}</strong></span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout">Keluar</button>
            </form>
        </div>
    </header>

    <section class="summary" id="summary">
        <div class="card">
            <div class="card-label">Total Perangkat</div>
            <div class="card-value" id="summary-total">{{ $summary['total'] }}</div>
        </div>
        <div class="card">
            <div class="card-label">Online</div>
            <div class="card-value online" id="summary-online">{{ $summary['online'] }}</div>
        </div>
        <div class="card">
            <div class="card-label">Offline</div>
            <div class="card-value offline" id="summary-offline">{{ $summary['offline'] }}</div>
        </div>
        <div class="card">
            <div class="card-label">Belum Dicek</div>
            <div class="card-value unknown" id="summary-unknown">{{ $summary['unknown'] }}</div>
        </div>
    </section>

    <section class="toolbar">
        <input type="search" id="search" placeholder="Cari kode ruangan, nama ruangan, atau IP:port..." autocomplete="off">
        <select id="unit-filter">
            <option value="">Semua Unit</option>
            @foreach ($unitNames as $unitName)
                <option value="{{ $unitName }}">{{ $unitName }}</option>
            @endforeach
        </select>
        <button type="button" class="btn" id="open-add-modal">+ Tambah Server</button>
        <a class="btn" href="{{ route('finger-access.export') }}">Export CSV</a>
    </section>

    <div id="unit-sections">
        @foreach ($units as $unit)
            <section class="unit" data-unit="{{ $unit['name'] }}">
                <h2>{{ $unit['name'] }} <span class="count">{{ count($unit['devices']) }} perangkat</span></h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode Ruangan</th>
                                <th>Nama Ruangan</th>
                                <th>IP Address</th>
                                <th>Status</th>
                                <th>Uptime 24 Jam</th>
                                <th>Terakhir Dicek</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($unit['devices'] as $device)
                                @php
                                    $address = ! empty($device['ip_address']) ? $device['ip_address'].':'.($device['port'] ?? config('finger.port', 4370)) : '-';
                                    $searchAddress = ! empty($device['ip_address']) ? $address : '';
                                    $searchText = strtolower(trim(($device['kode_ruangan'] ?? '').' '.($device['nama_ruangan'] ?? '').' '.$searchAddress));
                                    $statusLabel = $device['status'] === 'online' ? 'ONLINE' : ($device['status'] === 'offline' ? 'OFFLINE' : 'BELUM');
                                @endphp
                                <tr data-search="{{ $searchText }}">
                                    <td>{{ $device['kode_ruangan'] ?? '-' }}</td>
                                    <td>{{ $device['nama_ruangan'] ?? '-' }}</td>
                                    <td class="mono">{{ $address }}</td>
                                    <td><span class="pill pill-{{ $device['status'] }}">{{ $statusLabel }}</span></td>
                                    <td class="uptime-cell">
                                        <span class="uptime-value">{{ $device['uptime_24h'] === null ? '-' : $device['uptime_24h'].'%' }}</span>
                                        <div class="uptime-bars">
                                            @foreach ($device['history'] as $day)
                                                @php
                                                    $percent = $day['percent'];
                                                    $barClass = $percent === null
                                                        ? 'is-null'
                                                        : ($percent >= $uptimeThreshold ? '' : 'is-offline');
                                                    $barLabel = $percent === null ? '-' : $percent.'%';
                                                @endphp
                                                <div class="uptime-bar {{ $barClass }}"
                                                     @if ($percent !== null) style="height: {{ max(2, min(100, $percent)) }}%" @endif
                                                     title="{{ $day['label'] }}: {{ $barLabel }}"></div>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td>{{ $device['last_checked_at'] ?? 'Belum dicek' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>

    <div class="empty" id="empty-state">Tidak ada perangkat yang cocok dengan pencarian.</div>

    <p class="footer">Sistem monitoring status jaringan perangkat finger access &mdash; skripsi, PT Sanbe Farma Unit 2</p>
</div>

<div class="modal-backdrop" id="add-server-modal" role="dialog" aria-modal="true" aria-labelledby="add-modal-title" hidden>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 id="add-modal-title">Tambah Server / Perangkat</h2>
            <button type="button" class="modal-close" id="close-add-modal" aria-label="Tutup">&times;</button>
        </div>
        <form id="add-server-form" novalidate>
            <div class="form-error" id="add-form-error" role="alert" hidden></div>

            <div class="form-group">
                <label for="field-unit">Unit</label>
                <input type="text" id="field-unit" name="unit" list="unit-options" autocomplete="off" required>
                <datalist id="unit-options">
                    @foreach ($unitNames as $unitName)
                        <option value="{{ $unitName }}"></option>
                    @endforeach
                </datalist>
                <p class="field-error" data-error-for="unit"></p>
            </div>

            <div class="form-group">
                <label for="field-kode_ruangan">Kode Ruangan</label>
                <input type="text" id="field-kode_ruangan" name="kode_ruangan" autocomplete="off" required>
                <p class="field-error" data-error-for="kode_ruangan"></p>
            </div>

            <div class="form-group">
                <label for="field-nama_ruangan">Nama Ruangan (opsional)</label>
                <input type="text" id="field-nama_ruangan" name="nama_ruangan" autocomplete="off">
                <p class="field-error" data-error-for="nama_ruangan"></p>
            </div>

            <div class="form-group">
                <label for="field-ip_address">IP Address</label>
                <input type="text" id="field-ip_address" name="ip_address" placeholder="Contoh: 192.168.1.10" autocomplete="off" required>
                <p class="field-error" data-error-for="ip_address"></p>
            </div>

            <div class="form-group">
                <label for="field-port">Port</label>
                <input type="number" id="field-port" name="port" value="{{ (int) config('finger.port', 4370) }}" min="1" max="65535" required>
                <p class="field-error" data-error-for="port"></p>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-secondary" id="cancel-add-modal">Batal</button>
                <button type="submit" class="btn" id="submit-add-modal">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    'use strict';

    var pollInterval = {{ (int) $pollInterval }};
    var defaultPort = {{ (int) config('finger.port', 4370) }};
    // Satu sumber angka untuk Blade dan JavaScript. Batas ini yang menentukan warna batang.
    var uptimeThreshold = {{ (int) $uptimeThreshold }};
    var dataUrl = @json(route('finger-access.data'), JSON_UNESCAPED_SLASHES);
    var storeUrl = @json(route('finger-access.store'), JSON_UNESCAPED_SLASHES);
    var streamUrl = @json(route('finger-access.stream'), JSON_UNESCAPED_SLASHES);
    var loginUrl = @json(route('login'), JSON_UNESCAPED_SLASHES);
    var csrfToken = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    var stream = null;
    var streamErrors = 0;
    var pollTimer = null;

    var unitSections = document.getElementById('unit-sections');
    var emptyState = document.getElementById('empty-state');
    var live = document.getElementById('live');
    var liveText = document.getElementById('live-text');
    var lastUpdated = document.getElementById('last-updated');
    var searchInput = document.getElementById('search');
    var unitFilter = document.getElementById('unit-filter');
    var openModalBtn = document.getElementById('open-add-modal');
    var addModal = document.getElementById('add-server-modal');
    var closeModalBtn = document.getElementById('close-add-modal');
    var cancelModalBtn = document.getElementById('cancel-add-modal');
    var addForm = document.getElementById('add-server-form');
    var submitModalBtn = document.getElementById('submit-add-modal');
    var formError = document.getElementById('add-form-error');
    var unitOptions = document.getElementById('unit-options');
    var fieldUnit = document.getElementById('field-unit');
    var fieldPort = document.getElementById('field-port');

    var summaryEls = {
        total: document.getElementById('summary-total'),
        online: document.getElementById('summary-online'),
        offline: document.getElementById('summary-offline'),
        unknown: document.getElementById('summary-unknown')
    };

    function esc(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function statusLabel(status) {
        if (status === 'online') { return 'ONLINE'; }
        if (status === 'offline') { return 'OFFLINE'; }
        return 'BELUM';
    }

    function safeStatus(status) {
        return status === 'online' || status === 'offline' ? status : 'unknown';
    }

    function formatAddress(device) {
        if (!device.ip_address) { return ''; }
        var port = device.port === null || device.port === undefined || device.port === ''
            ? defaultPort
            : device.port;
        return device.ip_address + ':' + port;
    }

    function searchText(device) {
        return [
            device.kode_ruangan || '',
            device.nama_ruangan || '',
            formatAddress(device)
        ].join(' ').toLowerCase().trim();
    }

    function barsHtml(device) {
        var history = Array.isArray(device.history) ? device.history : [];

        var bars = history.map(function (day) {
            var percent = day.percent === null || day.percent === undefined
                ? null
                : Math.max(0, Math.min(100, Math.round(day.percent)));
            var barClass = percent === null ? 'is-null' : (percent >= uptimeThreshold ? '' : 'is-offline');
            var barLabel = percent === null ? '-' : percent + '%';
            var style = percent === null ? '' : ' style="height: ' + Math.max(2, percent) + '%"';

            return '<div class="uptime-bar ' + barClass + '"' + style +
                ' title="' + esc(day.label) + ': ' + esc(barLabel) + '"></div>';
        }).join('');

        return '<div class="uptime-bars">' + bars + '</div>';
    }

    function rowHtml(device) {
        var status = safeStatus(device.status);
        var uptime = device.uptime_24h === null || device.uptime_24h === undefined
            ? '-'
            : esc(device.uptime_24h) + '%';

        return '<tr data-search="' + esc(searchText(device)) + '">' +
            '<td>' + esc(device.kode_ruangan || '-') + '</td>' +
            '<td>' + esc(device.nama_ruangan || '-') + '</td>' +
            '<td class="mono">' + esc(formatAddress(device) || '-') + '</td>' +
            '<td><span class="pill pill-' + status + '">' + statusLabel(status) + '</span></td>' +
            '<td class="uptime-cell"><span class="uptime-value">' + uptime + '</span>' + barsHtml(device) + '</td>' +
            '<td>' + esc(device.last_checked_at || 'Belum dicek') + '</td>' +
            '</tr>';
    }

    function unitHtml(unit) {
        var devices = Array.isArray(unit.devices) ? unit.devices : [];
        var rows = devices.map(rowHtml).join('');

        return '<section class="unit" data-unit="' + esc(unit.name || '') + '">' +
            '<h2>' + esc(unit.name || '-') + ' <span class="count">' + devices.length + ' perangkat</span></h2>' +
            '<div class="table-wrap"><table><thead><tr>' +
            '<th>Kode Ruangan</th><th>Nama Ruangan</th><th>IP Address</th>' +
            '<th>Status</th><th>Uptime 24 Jam</th><th>Terakhir Dicek</th>' +
            '</tr></thead><tbody>' + rows + '</tbody></table></div>' +
            '</section>';
    }

    function applyFilter() {
        var query = (searchInput.value || '').toLowerCase().trim();
        var unit = unitFilter.value || '';
        var visibleSections = 0;

        Array.prototype.forEach.call(unitSections.querySelectorAll('.unit'), function (section) {
            var unitMatches = unit === '' || section.getAttribute('data-unit') === unit;
            var visibleRows = 0;

            Array.prototype.forEach.call(section.querySelectorAll('tbody tr'), function (row) {
                var matches = unitMatches && (query === '' || (row.getAttribute('data-search') || '').indexOf(query) !== -1);
                row.style.display = matches ? '' : 'none';

                if (matches) { visibleRows++; }
            });

            section.style.display = visibleRows > 0 ? '' : 'none';

            if (visibleRows > 0) { visibleSections++; }
        });

        emptyState.classList.toggle('is-visible', visibleSections === 0);
    }

    function render(payload) {
        if (!payload || typeof payload !== 'object') { return; }

        var summary = payload.summary || {};
        summaryEls.total.textContent = summary.total || 0;
        summaryEls.online.textContent = summary.online || 0;
        summaryEls.offline.textContent = summary.offline || 0;
        summaryEls.unknown.textContent = summary.unknown || 0;

        lastUpdated.textContent = payload.updated_at || '-';

        var units = Array.isArray(payload.units) ? payload.units : [];

        unitSections.innerHTML = units.map(unitHtml).join('');

        // Pertahankan pilihan unit walau daftar unit berubah.
        var selectedUnit = unitFilter.value;
        unitFilter.innerHTML = '<option value="">Semua Unit</option>' + units.map(function (unit) {
            return '<option value="' + esc(unit.name || '') + '">' + esc(unit.name || '') + '</option>';
        }).join('');
        unitFilter.value = selectedUnit;

        if (unitFilter.value !== selectedUnit) { unitFilter.value = ''; }

        unitOptions.innerHTML = units.map(function (unit) {
            return '<option value="' + esc(unit.name || '') + '"></option>';
        }).join('');

        applyFilter();
    }

    function setLive(state) {
        live.classList.toggle('is-disconnected', state === 'offline');

        if (state === 'sse') {
            liveText.textContent = 'Langsung';
        } else if (state === 'polling') {
            liveText.textContent = 'Memperbarui tiap ' + pollInterval + ' detik';
        } else {
            liveText.textContent = 'Koneksi terputus, mencoba lagi...';
        }
    }

    // Satu pintu masuk data: stream SSE dan fallback polling sama-sama lewat sini.
    function applyPayload(payload) {
        render(payload);
    }

    function stopPolling() {
        if (pollTimer !== null) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function fetchDashboardData() {
        return fetch(dataUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store'
        }).then(function (response) {
            // Session berakhir. Arahkan browser ke halaman login, jangan tampilkan data lama.
            if (response.status === 401) {
                stopPolling();
                window.location.href = loginUrl;
                throw new Error('HTTP 401');
            }
            if (!response.ok) { throw new Error('HTTP ' + response.status); }
            return response.json();
        });
    }

    function poll() {
        fetchDashboardData().then(function (payload) {
            applyPayload(payload);
            setLive('polling');
        }).catch(function () {
            setLive('offline');
        });
    }

    // Jalur cadangan: dipakai bila SSE gagal dua kali berturut-turut.
    function startFallbackPolling() {
        if (pollTimer !== null) { return; }

        poll();
        pollTimer = setInterval(poll, Math.max(3, pollInterval) * 1000);
        setLive('polling');
    }

    function closeStream() {
        if (stream !== null) {
            stream.close();
            stream = null;
        }
    }

    function connectStream() {
        if (typeof EventSource === 'undefined') {
            startFallbackPolling();
            return;
        }

        closeStream();
        stream = new EventSource(streamUrl);

        stream.addEventListener('status', function (event) {
            streamErrors = 0;
            stopPolling();
            setLive('sse');

            try {
                applyPayload(JSON.parse(event.data));
            } catch (err) {
                // Payload rusak diabaikan. Event berikutnya membawa data baru.
            }
        });

        stream.addEventListener('close', function () {
            // Server menutup stream setelah N detik. Ini penutupan normal, bukan kegagalan.
            // Sambung ulang sendiri setelah jeda, dan jangan hitung sebagai error.
            streamErrors = 0;
            closeStream();
            window.setTimeout(connectStream, 1000);
        });

        stream.onerror = function () {
            streamErrors++;

            // Browser berhenti menyambung ulang jika server menjawab selain 200, misalnya 401.
            // Dalam kasus itu, error kedua tidak pernah datang. Jadi langsung pakai jalur cadangan.
            var browserGaveUp = stream.readyState === EventSource.CLOSED;

            if (streamErrors < 2 && !browserGaveUp) { return; }

            // SSE gagal dua kali. Tutup stream dan pakai jalur cadangan.
            closeStream();
            startFallbackPolling();
        };
    }

    function showFormError(message) {
        formError.textContent = message;
        formError.hidden = false;
    }

    function clearFormErrors() {
        formError.textContent = '';
        formError.hidden = true;

        Array.prototype.forEach.call(addForm.querySelectorAll('[data-error-for]'), function (el) {
            el.textContent = '';
        });

        Array.prototype.forEach.call(addForm.querySelectorAll('.is-invalid'), function (el) {
            el.classList.remove('is-invalid');
        });
    }

    function showFieldErrors(errors) {
        Object.keys(errors).forEach(function (field) {
            var message = Array.isArray(errors[field]) ? errors[field][0] : errors[field];
            var errorEl = addForm.querySelector('[data-error-for="' + field + '"]');
            var inputEl = document.getElementById('field-' + field);

            if (errorEl) { errorEl.textContent = message || ''; }
            if (inputEl) { inputEl.classList.add('is-invalid'); }
        });
    }

    function openModal() {
        clearFormErrors();
        if (!fieldPort.value) { fieldPort.value = String(defaultPort); }
        addModal.hidden = false;
        addModal.classList.add('is-open');
        fieldUnit.focus();
    }

    function closeModal() {
        addModal.classList.remove('is-open');
        addModal.hidden = true;
        openModalBtn.focus();
    }

    function resetModalForm() {
        addForm.reset();
        fieldPort.value = String(defaultPort);
        clearFormErrors();
    }

    openModalBtn.addEventListener('click', openModal);
    closeModalBtn.addEventListener('click', closeModal);
    cancelModalBtn.addEventListener('click', closeModal);

    addModal.addEventListener('click', function (event) {
        if (event.target === addModal) { closeModal(); }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && addModal.classList.contains('is-open')) {
            closeModal();
        }
    });

    addForm.addEventListener('submit', function (event) {
        event.preventDefault();
        clearFormErrors();
        submitModalBtn.disabled = true;

        var payload = {
            unit: fieldUnit.value,
            kode_ruangan: document.getElementById('field-kode_ruangan').value,
            nama_ruangan: document.getElementById('field-nama_ruangan').value,
            ip_address: document.getElementById('field-ip_address').value,
            port: fieldPort.value
        };

        fetch(storeUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        }).then(function (response) {
            if (response.status === 401) {
                window.location.href = loginUrl;
                return null;
            }

            return response.json().catch(function () { return {}; }).then(function (body) {
                if (response.status === 422) {
                    showFieldErrors(body.errors || {});
                    return;
                }

                if (!response.ok) {
                    showFormError('Gagal menyimpan data. Coba lagi.');
                    return;
                }

                resetModalForm();
                closeModal();
                fetchDashboardData().then(applyPayload).catch(function () {});
            });
        }).catch(function () {
            showFormError('Gagal menyimpan data. Coba lagi.');
        }).finally(function () {
            submitModalBtn.disabled = false;
        });
    });

    searchInput.addEventListener('input', applyFilter);
    unitFilter.addEventListener('change', applyFilter);

    applyFilter();
    connectStream();
})();
</script>
</body>
</html>
