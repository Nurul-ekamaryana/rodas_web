import { apiRequest, apiUrl, escapeHtml, formatDate, showMessage, statusBadge } from './api.js';

const number = new Intl.NumberFormat('id-ID');
const conditionInfo = [
    { key: 'baik', label: 'Baik', color: 'bg-emerald-600' },
    { key: 'sedang', label: 'Sedang', color: 'bg-yellow-500' },
    { key: 'rusak_ringan', label: 'Rusak Ringan', color: 'bg-orange-500' },
    { key: 'rusak_berat', label: 'Rusak Berat', color: 'bg-red-600' },
];

function renderConditionChart(data) {
    const chart = document.getElementById('condition-chart');
    const allAssessed = conditionInfo.reduce((sum, item) => sum + Number(data.conditions?.[item.key] || 0), 0);

    document.getElementById('condition-assessed').textContent = number.format(allAssessed);
    document.getElementById('condition-total').textContent = number.format(data.count || 0);
    chart.innerHTML = conditionInfo.map((item) => {
        const count = Number(data.conditions?.[item.key] || 0);
        const width = allAssessed ? Math.max(2, (count / allAssessed) * 100) : 0;
        return `<div>
            <div class="mb-1.5 flex justify-between gap-3 text-sm"><span class="text-slate-700">${item.label}</span><strong class="font-semibold text-slate-900">${number.format(count)} <span class="font-normal text-slate-400">${allAssessed ? `${Math.round((count / allAssessed) * 100)}%` : ''}</span></strong></div>
            <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full ${item.color} rounded-full" style="width:${width}%"></div></div>
        </div>`;
    }).join('');

    document.getElementById('unassessed-roads').textContent =
        `${number.format(data.unassessed || 0)} ruas belum dinilai berdasarkan survei terverifikasi.`;
}

function renderReportChart(entries = []) {
    const chart = document.getElementById('report-chart');
    const values = Array.isArray(entries) ? entries : [];
    const countsByDate = new Map(values.map((entry) => [entry.label, Number(entry.value || 0)]));
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const days = Array.from({ length: 30 }, (_, index) => {
        const date = new Date(today);
        date.setDate(today.getDate() - (29 - index));
        return { date, key: dateKey(date) };
    });
    const maximum = Math.max(...days.map((day) => countsByDate.get(day.key) || 0), 1);
    const total = days.reduce((sum, day) => sum + (countsByDate.get(day.key) || 0), 0);
    const dateLabel = (date) => new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' }).format(date);

    chart.innerHTML = `<div role="img" aria-label="Grafik jumlah laporan harian selama 30 hari terakhir" class="flex h-40 items-end gap-1 border-b border-l border-slate-200 px-1 pb-1">
        ${days.map((day, index) => {
            const value = countsByDate.get(day.key) || 0;
            const height = Math.max(value ? 5 : 1, (value / maximum) * 100);
            const barColor = value ? 'bg-blue-800' : 'bg-slate-200';
            return `<div class="group relative flex h-full flex-1 items-end" title="${escapeHtml(day.key)}: ${number.format(value)}">
                <span class="absolute bottom-full left-1/2 z-10 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded bg-slate-900 px-2 py-1 text-[10px] text-white group-hover:block">${escapeHtml(day.key)} · ${number.format(value)}</span>
                <span class="w-full rounded-t-sm ${barColor}" style="height:${height}%"></span>
            </div>`;
        }).join('')}
    </div><div class="mt-2 flex justify-between text-[10px] text-slate-400"><span>${dateLabel(days[0].date)}</span><span>${dateLabel(days[9].date)}</span><span>${dateLabel(days[19].date)}</span><span>${dateLabel(days[29].date)}</span></div>
    <p class="mt-3 text-xs text-slate-500">${number.format(total)} laporan dalam 30 hari terakhir${total ? '.' : ' (belum ada laporan pada periode ini).'}</p>`;
}

function dateKey(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function renderRecentReports(reports = []) {
    const list = document.getElementById('recent-reports');
    const records = Array.isArray(reports) ? reports : [];
    if (!records.length) {
        list.innerHTML = '<p class="py-10 text-center text-sm text-slate-500">Belum ada laporan kerusakan.</p>';
        return;
    }

    list.innerHTML = records.map((report) => `
        <a href="/admin/damage-reports" class="block rounded-lg px-2 py-3 transition hover:bg-slate-50">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">${escapeHtml(report.damage_type || 'Laporan kerusakan')}</p>
                    <p class="mt-1 truncate text-xs text-slate-500">${escapeHtml(report.reporter?.nama || 'Pelapor tidak tersedia')} · ${escapeHtml(formatDate(report.created_at, { dateStyle: 'medium', timeStyle: 'short' }))}</p>
                </div>
                <span class="shrink-0">${statusBadge(report.verification_status)}</span>
            </div>
            <p class="mt-2 text-xs text-slate-500">${escapeHtml(report.severity || 'Tingkat keparahan belum diisi')}</p>
        </a>`).join('');
}

function styleRoad(feature) {
    const condition = feature.properties?.condition;
    const colors = { baik: '#059669', sedang: '#eab308', rusak_ringan: '#f97316', rusak_berat: '#dc2626' };
    return { color: colors[condition] || '#94a3b8', opacity: 0.8, weight: 2 };
}

async function loadMiniMap() {
    const element = document.getElementById('dashboard-mini-map');
    const error = document.getElementById('dashboard-map-error');
    const map = L.map(element, { scrollWheelZoom: false, zoomControl: true }).setView([-6.55, 107.75], 9);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    const geoResponse = await fetch(element.dataset.geojsonUrl, { headers: { Accept: 'application/json' } });
    if (!geoResponse.ok) throw new Error('Data jaringan jalan gagal dimuat.');
    const geojson = await geoResponse.json();
    let apiError = '';
    let roadsByNumber = new Map();
    try {
        const roadsResponse = await apiRequest(apiUrl('/gis/roads'));
        roadsByNumber = new Map((roadsResponse.features || []).map((feature) => [
            String(feature.properties?.NO_RUAS_1 || feature.id),
            feature.properties,
        ]));
    } catch (requestError) {
        apiError = requestError.message;
    }
    geojson.features.forEach((feature) => {
        const key = String(feature.properties?.NO_RUAS_1 || feature.id);
        Object.assign(feature.properties, roadsByNumber.get(key) || {});
    });
    const roads = L.geoJSON(geojson, { style: styleRoad }).addTo(map);
    const bounds = roads.getBounds();
    if (bounds.isValid()) map.fitBounds(bounds, { padding: [12, 12] });

    try {
        const reports = await apiRequest(apiUrl('/gis/reports?per_page=100'));
        (reports.data || []).forEach((report) => {
            if (!report.latitude || !report.longitude) return;
            L.circleMarker([Number(report.latitude), Number(report.longitude)], {
                radius: 5, color: '#fff', weight: 1.5, fillColor: '#1d4ed8', fillOpacity: 0.9,
            }).bindPopup(`<strong>${escapeHtml(report.damage_type)}</strong><br>${escapeHtml(report.reporter?.nama || 'Pelapor tidak tersedia')}`).addTo(map);
        });
    } catch (requestError) {
        apiError = [apiError, requestError.message].filter(Boolean).join(' ');
    }
    if (apiError) showMessage(error, `Peta GeoJSON tersedia, tetapi sinkronisasi API bermasalah: ${apiError}`);
    window.setTimeout(() => map.invalidateSize(), 100);
}

async function loadDashboard() {
    const errorElement = document.getElementById('dashboard-api-error');
    document.getElementById('dashboard-date').textContent = new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date());
    const results = await Promise.allSettled([
        apiRequest(apiUrl('/dashboard/stats')),
        apiRequest(apiUrl('/petugas?per_page=1')),
        apiRequest(apiUrl('/petugas?per_page=1&status=active')),
        apiRequest(apiUrl('/gis/reports?per_page=5')),
    ]);

    const errors = [];
    if (results[0].status === 'fulfilled') {
        const stats = results[0].value.data;
        document.getElementById('stat-roads').textContent = number.format(stats.roads.count);
        document.getElementById('stat-length').textContent = number.format(Number(stats.roads.length_km).toFixed(2));
        document.getElementById('stat-pending-reports').textContent = number.format(stats.reports.pending_verification);
        document.getElementById('stat-total-reports').textContent = number.format(stats.reports.total);
        document.getElementById('stat-handlings').textContent = number.format(stats.handlings.in_progress || 0);
        document.getElementById('stat-handling-progress').textContent = stats.handlings.average_progress_percent === null
            ? 'belum tersedia'
            : `${Number(stats.handlings.average_progress_percent).toFixed(0)}%`;
        document.getElementById('stat-active-assignments').textContent = number.format(stats.assignments.active);
        document.getElementById('stat-completed-assignments').textContent = number.format(stats.assignments.completed);
        const reportStatuses = stats.reports.by_verification_status || {};
        document.getElementById('stat-report-pending').textContent = number.format(reportStatuses.pending || 0);
        document.getElementById('stat-report-verified').textContent = number.format(reportStatuses.verified || 0);
        document.getElementById('stat-report-rejected').textContent = number.format(reportStatuses.rejected || 0);
        renderConditionChart(stats.roads);
        renderReportChart(stats.reports.timeline_30_days);
    } else {
        errors.push(`Ringkasan statistik: ${results[0].reason.message}`);
    }

    if (results[1].status === 'fulfilled') {
        const response = results[1].value;
        document.getElementById('stat-petugas').textContent = number.format(response.total ?? response.meta?.total ?? response.data?.length ?? 0);
    } else {
        errors.push(`Data Petugas: ${results[1].reason.message}`);
    }

    if (results[2].status === 'fulfilled') {
        const response = results[2].value;
        document.getElementById('stat-active-petugas').textContent = number.format(response.total ?? response.meta?.total ?? response.data?.length ?? 0);
    } else {
        errors.push(`Petugas aktif: ${results[2].reason.message}`);
    }

    if (results[3].status === 'fulfilled') {
        renderRecentReports(results[3].value.data);
    } else {
        document.getElementById('recent-reports').innerHTML = '<p class="py-10 text-center text-sm text-slate-500">Laporan terbaru tidak dapat dimuat.</p>';
        errors.push(`Laporan terbaru: ${results[3].reason.message}`);
    }

    showMessage(errorElement, errors.join(' '), errors.length > 0);

    try {
        await loadMiniMap();
    } catch (error) {
        showMessage(document.getElementById('dashboard-map-error'), error.message);
        console.error(error);
    }
}

loadDashboard().catch((error) => {
    showMessage(document.getElementById('dashboard-api-error'), error.message);
    console.error(error);
});
