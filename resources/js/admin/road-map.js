import { apiRequest, apiUrl, confirmAction, escapeHtml, fetchAllPages, showMessage } from './api.js';

const mapElement = document.getElementById('road-map');
const map = L.map(mapElement).setView([-6.55, 107.75], 9);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
}).addTo(map);

const numberFormat = new Intl.NumberFormat('id-ID');
const colors = { baik: '#059669', sedang: '#eab308', rusak_ringan: '#f97316', rusak_berat: '#dc2626' };
const conditions = {
    baik: 'Baik',
    sedang: 'Sedang',
    rusak_ringan: 'Rusak Ringan',
    rusak_berat: 'Rusak Berat',
};
const searchInput = document.getElementById('road-search');
const statusFilter = document.getElementById('road-status-filter');
const conditionFilter = document.getElementById('road-condition-filter');
const roadsToggle = document.getElementById('show-roads');
const reportsToggle = document.getElementById('show-reports');
let roadLayer;
let reportLayer;
let geojsonFeatures = [];
let currentReports = [];

function colorFor(feature) {
    return colors[feature.properties?.condition] || '#94a3b8';
}

function roadPopup(properties) {
    const condition = properties.condition ? conditions[properties.condition] || properties.condition : 'Belum Dinilai';
    const length = Number(String(properties.Panjang_KM || '').replace(',', '.'));
    return `<div class="min-w-52 space-y-1 text-sm">
        <p class="font-semibold text-slate-900">${escapeHtml(properties.NM_RUAS_1 || properties.road_name || 'Nama ruas tidak tersedia')}</p>
        <p class="text-slate-600">Nomor: ${escapeHtml(properties.NO_RUAS_1 || properties.road_number || '—')}</p>
        <p class="text-slate-600">Klasifikasi: ${escapeHtml(properties.Status_1 || '—')}</p>
        <p class="text-slate-600">Kondisi: ${escapeHtml(condition)}</p>
        <p class="text-slate-600">Panjang: ${Number.isFinite(length) ? `${numberFormat.format(length)} km` : '—'}</p>
        <p class="text-slate-600">Laporan terkait: ${numberFormat.format(properties.reports_count || 0)}</p>
        <p class="text-xs text-slate-500">Survei terakhir: ${escapeHtml(properties.last_surveyed_at ? new Date(properties.last_surveyed_at).toLocaleDateString('id-ID') : 'Belum ada survei terverifikasi')}</p>
    </div>`;
}

function reportPopup(report) {
    const photoLink = report.image_path
        ? `<a class="font-medium text-blue-800 underline" href="${apiUrl(`/reports/${report.id}/photo`)}" target="_blank" rel="noopener">Lihat foto</a>`
        : '<span class="text-slate-500">Tidak ada foto</span>';
    return `<div class="min-w-52 space-y-1 text-sm">
        <p class="font-semibold text-slate-900">${escapeHtml(report.damage_type || 'Laporan kerusakan')}</p>
        <p class="text-slate-600">Pelapor: ${escapeHtml(report.reporter?.nama || 'Tidak tersedia')}</p>
        <p class="text-slate-600">Severity: ${escapeHtml(report.severity || 'Belum ditentukan')}</p>
        <p class="text-slate-600">Verifikasi: ${escapeHtml(report.verification_status || '—')}</p>
        <p class="text-xs text-slate-500">${escapeHtml(report.description || '')}</p>
        <div class="pt-1">${photoLink}</div>
        ${report.road_segment ? `<p class="pt-1 text-xs text-slate-600">Ruas: ${escapeHtml(report.road_segment.road_name || report.road_segment.road_number || '')}</p>` : ''}
        ${report.verification_status === 'verified' && !report.road_segment_id ? `<button type="button" data-road-candidates="${report.id}" class="mt-2 rounded-md bg-blue-900 px-2.5 py-1.5 text-xs font-medium text-white">Cari ruas terdekat</button><div data-candidates-for="${report.id}" class="mt-2"></div>` : ''}
    </div>`;
}

function applyFilters() {
    const search = searchInput.value.trim().toLocaleLowerCase('id-ID');
    const status = statusFilter.value;
    const condition = conditionFilter.value;
    let visibleRoads = 0;

    if (roadLayer) {
        roadLayer.eachLayer((layer) => {
            const properties = layer.feature.properties || {};
            const text = `${properties.NM_RUAS_1 || ''} ${properties.NO_RUAS_1 || ''}`.toLocaleLowerCase('id-ID');
            const matches = (!search || text.includes(search))
                && (!status || properties.Status_1 === status)
                && (!condition || (condition === 'unassessed' ? !properties.condition : properties.condition === condition));
            const visible = matches && roadsToggle.checked;
            if (visible) visibleRoads += 1;
            if (visible) layer.addTo(map);
            else map.removeLayer(layer);
        });
    }

    if (reportLayer) {
        reportLayer.eachLayer((layer) => {
            const report = layer.rodasReport || {};
            const reportText = `${report.damage_type || ''} ${report.reporter?.nama || ''}`.toLocaleLowerCase('id-ID');
            if (reportsToggle.checked && (!search || reportText.includes(search))) layer.addTo(map);
            else map.removeLayer(layer);
        });
    }

    document.getElementById('map-count').textContent = numberFormat.format(visibleRoads);
}

async function loadReports() {
    const params = { per_page: '100' };
    const from = document.getElementById('report-from').value;
    const to = document.getElementById('report-to').value;
    if (from) params.from = from;
    if (to) params.to = to;
    currentReports = await fetchAllPages(apiUrl('/gis/reports'), params);
    reportLayer?.eachLayer((layer) => map.removeLayer(layer));
    reportLayer = L.layerGroup();

    currentReports.forEach((report) => {
        const latitude = Number(report.latitude);
        const longitude = Number(report.longitude);
        if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;
        const marker = L.circleMarker([latitude, longitude], {
            radius: 7,
            color: '#fff',
            weight: 2,
            fillColor: '#1d4ed8',
            fillOpacity: 0.95,
        }).bindPopup(reportPopup(report));
        marker.rodasReport = report;
        marker.addTo(reportLayer);
    });
    applyFilters();
}

async function loadMap() {
    const error = document.getElementById('map-api-error');
    const loader = document.getElementById('map-loading');
    try {
        const geoResponse = await fetch(mapElement.dataset.geojsonUrl, { headers: { Accept: 'application/json' } });
        if (!geoResponse.ok) throw new Error('GeoJSON jaringan jalan gagal dimuat.');
        const geojson = await geoResponse.json();
        if (geojson.type !== 'FeatureCollection' || !Array.isArray(geojson.features)) {
            throw new Error('Format data jaringan jalan tidak valid.');
        }
        geojsonFeatures = geojson.features;

        let roads = [];
        let backendError = '';
        try {
            const response = await apiRequest(apiUrl('/gis/roads'));
            roads = response.features || [];
            document.getElementById('map-backend-status').textContent = 'Kondisi ruas tersinkron dari survei terverifikasi.';
        } catch (apiError) {
            document.getElementById('map-backend-status').textContent = 'Data GIS tersedia; kondisi aktual backend belum dapat dimuat.';
            backendError = apiError.message;
        }

        const roadsByNumber = new Map(roads.map((feature) => [
            String(feature.properties?.NO_RUAS_1 || feature.id),
            feature.properties || {},
        ]));
        geojsonFeatures.forEach((feature) => {
            const key = String(feature.properties?.NO_RUAS_1 || feature.id);
            Object.assign(feature.properties, roadsByNumber.get(key) || {});
        });

        const statusValues = [...new Set(geojsonFeatures.map((feature) => feature.properties?.Status_1).filter(Boolean))].sort();
        statusValues.forEach((status) => {
            const option = document.createElement('option');
            option.value = status;
            option.textContent = status;
            statusFilter.appendChild(option);
        });

        roadLayer = L.geoJSON(geojson, {
            renderer: L.canvas(),
            style: (feature) => ({ color: colorFor(feature), opacity: 0.9, weight: 2.5 }),
            onEachFeature: (feature, layer) => layer.bindPopup(roadPopup(feature.properties || {})),
        }).addTo(map);
        const bounds = roadLayer.getBounds();
        if (bounds.isValid()) map.fitBounds(bounds, { padding: [18, 18] });

        try {
            await loadReports();
        } catch (apiError) {
            backendError = [backendError, apiError.message].filter(Boolean).join(' ');
        }
        loader.classList.add('hidden');
        if (backendError) showMessage(error, `Jaringan jalan dari GeoJSON tetap ditampilkan. Sinkronisasi backend gagal: ${backendError}`);
        else showMessage(error, '', false);
        window.setTimeout(() => map.invalidateSize(), 100);
    } catch (requestError) {
        showMessage(error, requestError.message);
        console.error(requestError);
        loader.classList.add('hidden');
    }
}

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-road-candidates]');
    if (!button) return;
    const reportId = button.dataset.roadCandidates;
    const candidatesPanel = document.querySelector(`[data-candidates-for="${reportId}"]`);
    button.disabled = true;
    button.textContent = 'Mencari ruas…';
    try {
        const response = await apiRequest(apiUrl(`/gis/reports/${reportId}/road-candidates`));
        const candidates = response.candidates || [];
        if (!candidates.length) {
            candidatesPanel.textContent = 'Tidak ditemukan kandidat ruas.';
            return;
        }
        candidatesPanel.innerHTML = candidates.map((candidate) => `
            <button type="button" data-confirm-road="${reportId}" data-road-id="${candidate.road_segment_id}" class="mt-1 block w-full rounded-md border border-slate-200 px-2 py-1.5 text-left text-xs hover:bg-slate-50">
                ${escapeHtml(candidate.road_number)} · ${escapeHtml(candidate.road_name || '')} · ${numberFormat.format(candidate.distance_meters)} m${candidate.within_tolerance ? '' : ' · di luar toleransi'}
                <span class="block text-blue-800 underline">Konfirmasi ruas ini</span>
            </button>`).join('');
    } catch (error) {
        candidatesPanel.textContent = error.message;
    } finally {
        button.textContent = 'Cari ruas terdekat';
        button.disabled = false;
    }
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-confirm-road]');
    if (!button) return;
    const { confirmRoad: reportId, roadId } = button.dataset;
    if (!await confirmAction({
        title: 'Konfirmasi ruas laporan',
        message: 'Hubungkan laporan ini dengan ruas jalan yang dipilih?',
        acceptLabel: 'Konfirmasi ruas',
    })) return;
    button.disabled = true;
    try {
        await apiRequest(apiUrl(`/gis/reports/${reportId}/road`), {
            method: 'PATCH',
            body: JSON.stringify({ road_segment_id: roadId }),
        });
        await loadReports();
    } catch (error) {
        window.alert(error.message);
        button.disabled = false;
    }
});

searchInput.addEventListener('input', applyFilters);
statusFilter.addEventListener('change', applyFilters);
conditionFilter.addEventListener('change', applyFilters);
roadsToggle.addEventListener('change', applyFilters);
reportsToggle.addEventListener('change', applyFilters);
document.getElementById('apply-map-filters').addEventListener('click', () => loadReports().catch((error) => showMessage(document.getElementById('map-api-error'), error.message)));

loadMap();
