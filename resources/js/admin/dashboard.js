import { apiRequest, apiUrl, escapeHtml, formatDate, showMessage } from './api.js';

const number = new Intl.NumberFormat('id-ID');

function renderRecentSurveys(surveys = []) {
    const body = document.getElementById('dashboard-recent-surveys');
    const empty = document.getElementById('dashboard-surveys-empty');
    if (!surveys.length) {
        body.innerHTML = '';
        empty.classList.remove('hidden');
        return;
    }

    empty.classList.add('hidden');
    body.innerHTML = surveys.map((survey) => `
        <tr class="hover:bg-slate-50">
            <td class="px-5 py-3.5 text-slate-800">${escapeHtml(survey.surveyor?.nama || 'Surveyor tidak tersedia')}</td>
            <td class="px-5 py-3.5 text-slate-600">${escapeHtml(survey.road_segment?.road_name || 'Ruas tidak diketahui')}</td>
            <td class="px-5 py-3.5 text-slate-600">${escapeHtml(String(survey.condition || '—').replaceAll('_', ' '))}</td>
            <td class="px-5 py-3.5 text-slate-600">${escapeHtml(formatDate(survey.surveyed_at, { dateStyle: 'medium', timeStyle: 'short' }))}</td>
        </tr>`).join('');
}

async function loadDashboard() {
    const errorElement = document.getElementById('dashboard-api-error');
    const results = await Promise.allSettled([
        apiRequest(apiUrl('/dashboard/stats')),
        apiRequest(apiUrl('/petugas?per_page=1&status=active')),
        apiRequest(apiUrl('/field-surveys?per_page=5')),
    ]);

    const errors = [];
    if (results[0].status === 'fulfilled') {
        const stats = results[0].value.data;
        document.getElementById('stat-active-assignments').textContent = number.format(stats.assignments.active);
        document.getElementById('stat-completed-assignments').textContent = number.format(stats.assignments.completed);
        document.getElementById('stat-survey-results').textContent = number.format(stats.reports.total);
    } else {
        errors.push(`Ringkasan penugasan: ${results[0].reason.message}`);
    }

    if (results[1].status === 'fulfilled') {
        const response = results[1].value;
        document.getElementById('stat-active-petugas').textContent =
            number.format(response.total ?? response.meta?.total ?? response.data?.length ?? 0);
    } else {
        errors.push(`Data surveyor: ${results[1].reason.message}`);
    }

    if (results[2].status === 'fulfilled') {
        renderRecentSurveys(results[2].value.data || []);
    } else {
        renderRecentSurveys();
        errors.push(`Laporan hasil survei: ${results[2].reason.message}`);
    }

    showMessage(errorElement, errors.join(' '), errors.length > 0);
}

loadDashboard().catch((error) => {
    showMessage(document.getElementById('dashboard-api-error'), error.message);
    console.error(error);
});
