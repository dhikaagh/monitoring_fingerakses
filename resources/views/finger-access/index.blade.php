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
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            color: #fff;
            background: var(--accent);
            border-radius: 8px;
            padding: 9px 14px;
            white-space: nowrap;
        }

        .btn:hover { background: #1e40af; }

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

<script>
(function () {
    'use strict';

    var pollInterval = {{ (int) $pollInterval }};
    var defaultPort = {{ (int) config('finger.port', 4370) }};
    // Satu sumber angka untuk Blade dan JavaScript. Batas ini yang menentukan warna batang.
    var uptimeThreshold = {{ (int) $uptimeThreshold }};
    var dataUrl = @json(route('finger-access.data'), JSON_UNESCAPED_SLASHES);
    var streamUrl = @json(route('finger-access.stream'), JSON_UNESCAPED_SLASHES);
    var loginUrl = @json(route('login'), JSON_UNESCAPED_SLASHES);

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

    function poll() {
        fetch(dataUrl, {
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
        }).then(function (payload) {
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

    searchInput.addEventListener('input', applyFilter);
    unitFilter.addEventListener('change', applyFilter);

    applyFilter();
    connectStream();
})();
</script>
</body>
</html>
