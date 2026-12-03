import { apiRequest, apiUrl, escapeHtml, formatDate, showMessage, statusBadge } from './api.js';

const error = document.getElementById('monitoring-error');
const rows = document.getElementById('monitoring-rows');
let page = 1;
let lastPage = 1;
let searchTimer;

function renderRows(assignments) {
    rows.innerHTML = assignments.map((assignment) => {
        const survey = assignment.surveys?.[0];
        const coordinates = survey
            ? `${survey.latitude}, ${survey.longitude}`
            : 'Belum ada GPS survei';
        const place = assignment.road_segment?.road_name
            || assignment.road_segment?.road_number
            || assignment.damage_report?.damage_type
            || `Penugasan #${assignment.id}`;

        return `<tr class="align-top transition hover:bg-slate-50">
            <td class="px-4 py-3.5">
                <a href="/admin/petugas/${escapeHtml(assignment.petugas?.id)}" class="font-medium text-blue-900 hover:underline">${escapeHtml(assignment.petugas?.nama || 'Petugas tidak tersedia')}</a>
                <span class="mt-1 block text-xs text-slate-500">${escapeHtml(place)} · Tugas #${escapeHtml(assignment.id)}</span>
                <span class="mt-1 block max-w-sm text-xs text-slate-500">${escapeHtml(assignment.instruction || '')}</span>
            </td>
            <td class="px-4 py-3.5 text-slate-600">${escapeHtml(coordinates)}${survey ? `<span class="mt-1 block text-xs text-slate-500">${escapeHtml(formatDate(survey.surveyed_at, { dateStyle: 'medium', timeStyle: 'short' }))}</span>` : ''}</td>
            <td class="px-4 py-3.5 text-slate-600">${escapeHtml(formatDate(assignment.started_at, { dateStyle: 'medium', timeStyle: 'short' }))}</td>
            <td class="px-4 py-3.5 text-slate-600">${escapeHtml(formatDate(assignment.completed_at, { dateStyle: 'medium', timeStyle: 'short' }))}</td>
            <td class="px-4 py-3.5">${statusBadge(assignment.status)}</td>
        </tr>`;
    }).join('');
}

async function loadMonitoring() {
    showMessage(error, '', false);
    document.getElementById('monitoring-loading').classList.remove('hidden');
    document.getElementById('monitoring-empty').classList.add('hidden');
    rows.classList.add('hidden');
    const params = new URLSearchParams({ page: String(page), per_page: '25' });
    const search = document.getElementById('monitoring-search').value.trim();
    const status = document.getElementById('monitoring-status').value;
    if (search) params.set('search', search);
    if (status) params.set('status', status);

    try {
        const response = await apiRequest(`${apiUrl('/petugas/monitoring')}?${params}`);
        const data = response.data;
        Object.entries(response.stats || {}).forEach(([key, value]) => {
            const element = document.querySelector(`[data-stat="${key}"]`);
            if (element) element.textContent = new Intl.NumberFormat('id-ID').format(value);
        });
        const assignments = data.data || [];
        lastPage = Number(data.last_page || 1);
        renderRows(assignments);
        document.getElementById('monitoring-loading').classList.add('hidden');
        document.getElementById('monitoring-empty').classList.toggle('hidden', assignments.length > 0);
        rows.classList.toggle('hidden', assignments.length === 0);
        document.getElementById('monitoring-pagination-label').textContent =
            `Halaman ${data.current_page || 1} dari ${lastPage} · ${new Intl.NumberFormat('id-ID').format(data.total || 0)} penugasan`;
        document.getElementById('monitoring-previous').disabled = page <= 1;
        document.getElementById('monitoring-next').disabled = page >= lastPage;
    } catch (requestError) {
        document.getElementById('monitoring-loading').classList.add('hidden');
        showMessage(error, requestError.message);
    }
}

document.getElementById('monitoring-search').addEventListener('input', () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => {
        page = 1;
        loadMonitoring();
    }, 250);
});
document.getElementById('monitoring-status').addEventListener('change', () => {
    page = 1;
    loadMonitoring();
});
document.getElementById('monitoring-previous').addEventListener('click', () => {
    page = Math.max(1, page - 1);
    loadMonitoring();
});
document.getElementById('monitoring-next').addEventListener('click', () => {
    page = Math.min(lastPage, page + 1);
    loadMonitoring();
});
loadMonitoring();
