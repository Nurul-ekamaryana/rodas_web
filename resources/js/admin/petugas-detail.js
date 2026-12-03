import { apiRequest, apiUrl, escapeHtml, formatDate, showMessage, statusBadge } from './api.js';

const petugasId = document.body.dataset.petugasId;
const error = document.getElementById('petugas-detail-error');
const loading = document.getElementById('petugas-records-loading');
const content = document.getElementById('petugas-records');
let section = 'assignments';
let page = 1;
let lastPage = 1;

const safe = (value) => escapeHtml(value ?? '—');
const date = (value) => escapeHtml(formatDate(value, { dateStyle: 'medium', timeStyle: 'short' }));
const coordinate = (record) => `${safe(record.latitude)}, ${safe(record.longitude)}`;

function renderProfile(user) {
    const summary = [
        ['Penugasan', user.assigned_tasks_count],
        ['Penugasan aktif', user.active_assignments_count],
        ['Laporan kerusakan', user.damage_reports_count],
        ['Hasil survei', user.field_surveys_count],
        ['Dokumentasi', user.uploaded_documents_count],
    ];
    document.getElementById('petugas-profile').innerHTML = `
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-3"><h2 class="text-xl font-semibold text-slate-950">${safe(user.nama)}</h2>${statusBadge(user.is_active ? 'active' : 'inactive')}</div>
                <p class="mt-1 text-sm text-slate-500">${safe(user.username)} · ${safe(user.email)}</p>
                <p class="mt-2 text-sm text-slate-600">${safe(user.notlp)} · ${safe(user.alamat)}</p>
                <p class="mt-2 text-xs text-slate-500">Bergabung ${date(user.created_at)}</p>
            </div>
            <a href="/admin/petugas" class="text-sm font-medium text-blue-900 hover:underline">Kelola akun Petugas</a>
        </div>
        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            ${summary.map(([label, value]) => `<div class="rounded-lg bg-slate-50 px-4 py-3"><p class="text-xs text-slate-500">${safe(label)}</p><p class="mt-1 text-lg font-semibold text-slate-900">${new Intl.NumberFormat('id-ID').format(value || 0)}</p></div>`).join('')}
        </div>`;
}

function renderTable(records) {
    if (section === 'activity') {
        return `<div class="min-w-[760px] divide-y divide-slate-100">${records.map((item) => `
            <article class="flex gap-4 px-4 py-4 sm:px-6">
                <div class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-blue-800"></div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-2"><h3 class="font-medium text-slate-900">${safe(item.title)}</h3><time class="text-xs text-slate-500">${date(item.occurred_at)}</time></div>
                    <p class="mt-1 text-sm text-slate-600">${safe(item.details)}</p>
                    <p class="mt-1 text-xs text-slate-500">${safe(item.activity_type)} · #${safe(item.reference_id)} ${item.status ? `· ${statusBadge(item.status)}` : ''}${item.latitude !== null ? `· GPS ${coordinate(item)}` : ''}</p>
                </div>
            </article>`).join('')}</div>`;
    }

    const definitions = {
        assignments: {
            headers: ['Penugasan', 'Instruksi', 'Tenggat waktu', 'Status'],
            row: (item) => [safe(item.road_segment?.road_name || item.damage_report?.damage_type || `Penugasan #${item.id}`), safe(item.instruction), date(item.due_at), statusBadge(item.status)],
        },
        reports: {
            headers: ['Laporan', 'Lokasi GPS', 'Foto', 'Tanggal', 'Verifikasi'],
            row: (item) => [safe(`${item.damage_type} · ${item.severity || 'Severity belum ditentukan'}`), coordinate(item), item.image_path ? `<a class="text-blue-800 underline" href="${apiUrl(`/reports/${item.id}/photo`)}" target="_blank" rel="noopener">Lihat foto</a>` : '—', date(item.created_at), statusBadge(item.verification_status)],
        },
        surveys: {
            headers: ['Ruas / kondisi', 'Lokasi GPS', 'Foto', 'Waktu survei', 'Verifikasi'],
            row: (item) => [safe(`${item.road_segment?.road_name || 'Ruas tidak diketahui'} · ${item.condition}`), coordinate(item), item.image_path ? `<a class="text-blue-800 underline" href="${apiUrl(`/field-surveys/${item.id}/photo`)}" target="_blank" rel="noopener">Lihat foto</a>` : '—', date(item.surveyed_at), statusBadge(item.verification_status)],
        },
        documents: {
            headers: ['Foto dan keterangan', 'Pekerjaan', 'Kategori', 'Diunggah'],
            row: (item) => [`<a href="${apiUrl(`/handling-documents/${item.id}`)}" target="_blank" rel="noopener" class="inline-flex items-center gap-3 text-blue-900 hover:underline"><img src="${apiUrl(`/handling-documents/${item.id}`)}" alt="" loading="lazy" class="h-14 w-20 rounded object-cover">${safe(item.caption || item.original_name)}</a>`, safe(item.handling?.road_segment?.road_name || item.handling?.handling_type), statusBadge(item.category), date(item.created_at)],
        },
    };
    const definition = definitions[section];
    return `<table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>${definition.headers.map((header) => `<th class="px-4 py-3">${safe(header)}</th>`).join('')}</tr></thead>
        <tbody class="divide-y divide-slate-100">${records.map((item) => `<tr class="align-top hover:bg-slate-50">${definition.row(item).map((value) => `<td class="px-4 py-3.5 text-slate-600">${value}</td>`).join('')}</tr>`).join('')}</tbody>
    </table>`;
}

async function loadRecords() {
    showMessage(error, '', false);
    loading.classList.remove('hidden');
    content.innerHTML = '';
    document.getElementById('petugas-records-empty').classList.add('hidden');
    const route = section === 'activity'
        ? `/petugas/${petugasId}/activity`
        : `/petugas/${petugasId}/records/${section}`;

    try {
        const response = await apiRequest(`${apiUrl(route)}?page=${page}&per_page=20`);
        const paginator = response.data;
        const records = paginator.data || [];
        lastPage = Number(paginator.last_page || 1);
        content.innerHTML = records.length ? renderTable(records) : '';
        loading.classList.add('hidden');
        document.getElementById('petugas-records-empty').classList.toggle('hidden', records.length > 0);
        document.getElementById('petugas-records-pagination').textContent =
            `Halaman ${paginator.current_page || 1} dari ${lastPage} · ${new Intl.NumberFormat('id-ID').format(paginator.total || 0)} data`;
        document.getElementById('petugas-records-previous').disabled = page <= 1;
        document.getElementById('petugas-records-next').disabled = page >= lastPage;
    } catch (requestError) {
        loading.classList.add('hidden');
        showMessage(error, requestError.message);
    }
}

async function loadProfile() {
    try {
        const response = await apiRequest(apiUrl(`/petugas/${petugasId}`));
        renderProfile(response.data);
    } catch (requestError) {
        document.getElementById('petugas-profile').innerHTML = '<p class="text-sm text-slate-500">Profil Petugas tidak dapat dimuat.</p>';
        showMessage(error, requestError.message);
    }
}

document.getElementById('petugas-tabs').addEventListener('click', (event) => {
    const button = event.target.closest('[data-section]');
    if (!button) return;
    section = button.dataset.section;
    page = 1;
    document.querySelectorAll('#petugas-tabs [data-section]').forEach((tab) => {
        const active = tab === button;
        tab.classList.toggle('border-[#0b1f3a]', active);
        tab.classList.toggle('text-[#0b1f3a]', active);
        tab.classList.toggle('font-semibold', active);
        tab.classList.toggle('border-transparent', !active);
        tab.classList.toggle('text-slate-500', !active);
        tab.classList.toggle('font-medium', !active);
    });
    loadRecords();
});
document.getElementById('petugas-records-previous').addEventListener('click', () => {
    page = Math.max(1, page - 1);
    loadRecords();
});
document.getElementById('petugas-records-next').addEventListener('click', () => {
    page = Math.min(lastPage, page + 1);
    loadRecords();
});

loadProfile();
loadRecords();
