import { apiRequest, apiUrl, escapeHtml, fetchAllPages, showMessage } from './api.js';

const numberFormat = new Intl.NumberFormat('id-ID');
const errorElement = document.getElementById('reports-error');
const conditionLabels = [
    ['baik', 'Baik', 'bg-emerald-600'],
    ['sedang', 'Sedang', 'bg-yellow-500'],
    ['rusak_ringan', 'Rusak Ringan', 'bg-orange-500'],
    ['rusak_berat', 'Rusak Berat', 'bg-red-600'],
];

function renderList(element, entries, valueFormatter = (value) => numberFormat.format(value)) {
    const values = Object.entries(entries || {});
    if (!values.length) {
        element.innerHTML = '<p class="text-sm text-slate-500">Belum ada data untuk ditampilkan.</p>';
        return;
    }
    const maximum = Math.max(...values.map(([, value]) => Number(value || 0)), 1);
    element.innerHTML = values.map(([key, value]) => `
        <div>
            <div class="mb-1.5 flex justify-between gap-3 text-sm"><span class="text-slate-700">${escapeHtml(key.replaceAll('_', ' '))}</span><strong class="text-slate-900">${escapeHtml(valueFormatter(value))}</strong></div>
            <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-blue-800" style="width:${Math.max(1, Number(value || 0) / maximum * 100)}%"></div></div>
        </div>`).join('');
}

function renderConditions(conditions) {
    const element = document.getElementById('summary-condition-list');
    const total = conditionLabels.reduce((sum, [key]) => sum + Number(conditions?.[key] || 0), 0);
    element.innerHTML = conditionLabels.map(([key, label, color]) => {
        const value = Number(conditions?.[key] || 0);
        const width = total ? Math.max(value ? 2 : 0, value / total * 100) : 0;
        return `<div>
            <div class="mb-1.5 flex justify-between text-sm"><span class="text-slate-700">${label}</span><strong class="text-slate-900">${numberFormat.format(value)}</strong></div>
            <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full ${color}" style="width:${width}%"></div></div>
        </div>`;
    }).join('') + `<p class="border-t border-slate-100 pt-3 text-xs text-slate-500">${numberFormat.format(total)} ruas dinilai dari survei terverifikasi. Ruas lainnya belum dinilai.</p>`;
}

async function loadSummary() {
    showMessage(errorElement, '', false);
    const from = document.getElementById('summary-from').value;
    const to = document.getElementById('summary-to').value;
    if (from && to && from > to) {
        showMessage(errorElement, 'Tanggal awal tidak boleh melewati tanggal akhir.');
        return;
    }

    try {
        const params = {};
        if (from) params.from = from;
        if (to) params.to = to;
        const [statsResponse, reportRows, assignmentRows, surveyRows] = await Promise.all([
            apiRequest(apiUrl('/dashboard/stats')),
            fetchAllPages(apiUrl('/gis/reports'), { ...params, per_page: '100' }),
            fetchAllPages(apiUrl('/assignments')),
            fetchAllPages(apiUrl('/field-surveys'), { per_page: '100' }),
        ]);
        const stats = statsResponse.data;
        const pending = reportRows.filter((report) => report.verification_status === 'pending').length;
        const countBy = (rows, key) => rows.reduce((counts, row) => {
            const value = row[key] || 'belum ditentukan';
            counts[value] = (counts[value] || 0) + 1;
            return counts;
        }, {});
        const surveyorCounts = surveyRows.reduce((counts, survey) => {
            const name = survey.surveyor?.nama || 'Petugas tidak diketahui';
            counts[name] = (counts[name] || 0) + 1;
            return counts;
        }, {});
        document.getElementById('summary-report-total').textContent = numberFormat.format(reportRows.length);
        document.getElementById('summary-report-pending').textContent = numberFormat.format(pending);
        document.getElementById('summary-assignment-active').textContent = numberFormat.format(stats.assignments.active);
        document.getElementById('summary-assignment-completed').textContent = numberFormat.format(stats.assignments.completed);
        document.getElementById('summary-surveys-total').textContent = numberFormat.format(surveyRows.length);
        document.getElementById('summary-surveys-verified').textContent =
            `${numberFormat.format(surveyRows.filter((survey) => survey.verification_status === 'verified').length)} terverifikasi`;
        document.getElementById('summary-handling-progress').textContent = stats.handlings.average_progress_percent === null
            ? '—'
            : `${Number(stats.handlings.average_progress_percent).toFixed(0)}%`;
        renderConditions(stats.roads.conditions);
        renderList(document.getElementById('summary-handling-list'), stats.handlings.by_status);
        renderList(document.getElementById('summary-damage-types'), countBy(reportRows, 'damage_type'));
        renderList(document.getElementById('summary-severity-list'), countBy(reportRows, 'severity'));
        renderList(document.getElementById('summary-assignment-status'), countBy(assignmentRows, 'status'));
        renderList(document.getElementById('summary-surveyor-activity'), surveyorCounts);
    } catch (error) {
        showMessage(errorElement, error.message);
        console.error(error);
    }
}

document.getElementById('summary-apply').addEventListener('click', loadSummary);
loadSummary();
