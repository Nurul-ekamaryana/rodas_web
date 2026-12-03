import {
    apiRequest,
    apiUrl,
    confirmAction,
    escapeHtml,
    fetchAllPages,
    formatDate,
    openDialog,
    requestNote,
    showMessage,
    statusBadge,
} from './api.js';

const moduleName = document.body.dataset.adminModule;
const errorElement = document.getElementById('module-error');
const numberFormat = new Intl.NumberFormat('id-ID');
const formDialog = document.getElementById('module-form-dialog');
const detailDialog = document.getElementById('module-detail-dialog');
const dataState = { records: [], currentPage: 1, lastPage: 1, total: 0, refs: null, activeRecord: null };
const reportStatuses = [['open', 'Terbuka'], ['resolved', 'Selesai']];
const assignmentStatuses = [['assigned', 'Ditugaskan'], ['in_progress', 'Berjalan'], ['completed', 'Selesai'], ['cancelled', 'Dibatalkan']];
const handlingStatuses = [['planned', 'Direncanakan'], ['in_progress', 'Berjalan'], ['completed', 'Selesai'], ['cancelled', 'Dibatalkan']];
let petugasSearchTimer;
let petugasPasswordId = null;

const modulePaths = {
    petugas: '/petugas',
    reports: '/gis/reports',
    verifications: '/gis/reports',
    assignments: '/assignments',
    surveys: '/field-surveys',
    handlings: '/road-handlings',
};

function populateSelect(element, options, placeholder) {
    if (!element) return;
    element.innerHTML = `<option value="">${escapeHtml(placeholder)}</option>${options.map(([value, label]) =>
        `<option value="${escapeHtml(value)}">${escapeHtml(label)}</option>`).join('')}`;
}

function setFilters() {
    const show = (id, visible) => document.getElementById(id)?.classList.toggle('hidden', !visible);
    const statusOptions = {
        petugas: [['active', 'Aktif'], ['inactive', 'Nonaktif']],
        assignments: assignmentStatuses,
        handlings: handlingStatuses,
        reports: reportStatuses,
    };

    show('status-filter-wrap', Boolean(statusOptions[moduleName]));
    show('verification-filter-wrap', ['reports', 'surveys'].includes(moduleName));
    show('damage-type-filter-wrap', moduleName === 'reports');
    show('severity-filter-wrap', moduleName === 'reports');
    show('condition-filter-wrap', moduleName === 'surveys');
    show('surveyor-filter-wrap', moduleName === 'surveys');
    show('date-filter-wrap', ['reports', 'surveys'].includes(moduleName));

    if (statusOptions[moduleName]) {
        populateSelect(document.getElementById('module-status-filter'), statusOptions[moduleName], 'Semua status');
    }

    if (moduleName === 'verifications') {
        show('module-create', false);
    }
}

function actionButton(action, id, label, style = 'text-slate-700 hover:bg-slate-100') {
    return `<button type="button" data-action="${action}" data-id="${escapeHtml(id)}" class="rounded-md px-2.5 py-1.5 text-xs font-medium ${style}">${label}</button>`;
}

function actionsFor(record) {
    if (moduleName === 'petugas') {
        const statusAction = record.is_active
            ? actionButton('toggle-status', record.id, 'Nonaktifkan', 'text-amber-800 hover:bg-amber-50')
            : actionButton('toggle-status', record.id, 'Aktifkan', 'text-emerald-800 hover:bg-emerald-50');
        return `<div class="flex flex-wrap gap-1">
            <a href="/admin/petugas/${escapeHtml(record.id)}" class="rounded-md px-2.5 py-1.5 text-xs font-medium text-blue-800 hover:bg-blue-50">Detail</a>
            ${actionButton('edit', record.id, 'Edit')}
            ${actionButton('password', record.id, 'Password')}
            ${statusAction}
            ${actionButton('delete', record.id, 'Hapus', 'text-red-700 hover:bg-red-50')}
        </div>`;
    }

    const buttons = [actionButton('detail', record.id, 'Detail', 'text-blue-800 hover:bg-blue-50')];
    if (moduleName === 'assignments') {
        if (record.status === 'assigned' || record.status === 'in_progress') {
            buttons.push(actionButton('edit', record.id, 'Edit'));
            buttons.push(actionButton('cancel-assignment', record.id, 'Batalkan', 'text-red-700 hover:bg-red-50'));
        }
    } else if (moduleName === 'handlings') {
        buttons.push(actionButton('edit', record.id, 'Edit'));
        buttons.push(actionButton('delete', record.id, 'Hapus', 'text-red-700 hover:bg-red-50'));
    }
    if (moduleName === 'reports' && record.verification_status === 'pending') {
        buttons.push(actionButton('edit', record.id, 'Edit'));
        buttons.push(actionButton('delete', record.id, 'Hapus', 'text-red-700 hover:bg-red-50'));
    }
    return `<div class="flex flex-wrap gap-1">${buttons.join('')}</div>`;
}

function tableCells(record) {
    switch (moduleName) {
        case 'petugas':
            return [
                `<span class="font-medium text-slate-900">${escapeHtml(record.nama || '—')}</span><span class="mt-0.5 block text-xs text-slate-500">${escapeHtml(record.username || '')}</span>`,
                escapeHtml(record.email || '—'),
                escapeHtml(record.notlp || '—'),
                statusBadge(record.is_active ? 'active' : 'inactive'),
                `${numberFormat.format(record.active_assignments_count || 0)} aktif · ${numberFormat.format(record.assigned_tasks_count || 0)} total`,
                escapeHtml(formatDate(record.created_at)),
                actionsFor(record),
            ];
        case 'reports':
        case 'verifications':
            return [
                `<span class="font-medium text-slate-900">${escapeHtml(record.damage_type || '—')}</span><span class="mt-0.5 block text-xs text-slate-500">${escapeHtml(record.severity || 'Severity belum ditentukan')}</span>`,
                escapeHtml(record.reporter?.nama || '—'),
                statusBadge(record.status),
                statusBadge(record.verification_status),
                escapeHtml(formatDate(record.created_at)),
                actionsFor(record),
            ];
        case 'assignments':
            return [
                `<span class="font-medium text-slate-900">${escapeHtml(record.petugas?.nama || '—')}</span><span class="mt-0.5 block text-xs text-slate-500">${escapeHtml(record.petugas?.username || '')}</span>`,
                escapeHtml(record.road_segment?.road_name || record.damage_report?.damage_type || 'Belum dipilih'),
                escapeHtml(record.due_at ? formatDate(record.due_at) : '—'),
                statusBadge(record.status),
                actionsFor(record),
            ];
        case 'surveys':
            return [
                `<span class="font-medium text-slate-900">${escapeHtml(record.surveyor?.nama || '—')}</span><span class="mt-0.5 block text-xs text-slate-500">${escapeHtml(record.road_segment?.road_name || '')}</span>`,
                statusBadge(record.condition),
                escapeHtml(record.damage_type || '—'),
                statusBadge(record.verification_status),
                escapeHtml(formatDate(record.surveyed_at)),
                actionsFor(record),
            ];
        case 'handlings':
            return [
                `<span class="font-medium text-slate-900">${escapeHtml(record.road_segment?.road_name || '—')}</span><span class="mt-0.5 block text-xs text-slate-500">${escapeHtml(record.handling_type || '')}</span>`,
                escapeHtml(record.assignee?.nama || 'Belum ditugaskan'),
                `<div class="min-w-28"><div class="mb-1 flex justify-between text-xs"><span>Progres</span><strong>${numberFormat.format(record.progress_percent || 0)}%</strong></div><div class="h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-blue-800" style="width:${Math.max(0, Math.min(100, Number(record.progress_percent || 0)))}%"></div></div></div>`,
                statusBadge(record.status),
                escapeHtml(record.target_completion_on ? formatDate(record.target_completion_on) : '—'),
                actionsFor(record),
            ];
        default:
            return [];
    }
}

function columnsForModule() {
    const columns = {
        petugas: ['Petugas', 'Email', 'Telepon', 'Status akun', 'Penugasan aktif / total', 'Bergabung', 'Aksi'],
        reports: ['Jenis kerusakan', 'Pelapor', 'Status laporan', 'Verifikasi', 'Tanggal', 'Aksi'],
        verifications: ['Jenis kerusakan', 'Pelapor', 'Status laporan', 'Verifikasi', 'Tanggal', 'Aksi'],
        assignments: ['Petugas', 'Laporan / ruas', 'Tenggat waktu', 'Status tugas', 'Aksi'],
        surveys: ['Surveyor / ruas', 'Kondisi', 'Jenis kerusakan', 'Verifikasi', 'Waktu survei', 'Aksi'],
        handlings: ['Ruas / pekerjaan', 'Petugas', 'Progres', 'Status', 'Target selesai', 'Aksi'],
    };
    return columns[moduleName] || [];
}

function localFilter(record) {
    const query = document.getElementById('module-search').value.trim().toLocaleLowerCase('id-ID');
    const searchable = JSON.stringify(record).toLocaleLowerCase('id-ID');
    if (query && !searchable.includes(query)) return false;

    const status = document.getElementById('module-status-filter').value;
    if (status && moduleName === 'petugas' && Boolean(record.is_active) !== (status === 'active')) return false;
    if (status && moduleName !== 'petugas' && record.status !== status) return false;

    const verification = document.getElementById('module-verification-filter').value;
    if (verification && record.verification_status !== verification) return false;

    const damageType = document.getElementById('module-damage-type-filter').value;
    if (damageType && record.damage_type !== damageType) return false;

    const severity = document.getElementById('module-severity-filter').value;
    if (severity && record.severity !== severity) return false;

    const condition = document.getElementById('module-condition-filter').value;
    if (condition && record.condition !== condition) return false;
    const surveyorId = document.getElementById('module-surveyor-filter')?.value;
    if (surveyorId && String(record.surveyor?.id) !== surveyorId) return false;

    if (moduleName === 'surveys') {
        const from = document.getElementById('module-date-from').value;
        const to = document.getElementById('module-date-to').value;
        const date = String(record.surveyed_at || '').slice(0, 10);
        if (from && date < from) return false;
        if (to && date > to) return false;
    }
    return true;
}

function renderRows() {
    const head = document.getElementById('module-table-head');
    const body = document.getElementById('module-table-body');
    const empty = document.getElementById('module-empty');
    document.getElementById('module-loading').classList.add('hidden');
    const columns = columnsForModule();
    head.innerHTML = `<tr>${columns.map((label) => `<th class="px-4 py-3">${escapeHtml(label)}</th>`).join('')}</tr>`;

    const records = dataState.records.filter(localFilter);
    body.innerHTML = records.map((record) =>
        `<tr class="align-top transition hover:bg-slate-50">${tableCells(record).map((cell) => `<td class="max-w-72 px-4 py-3.5 text-slate-600">${cell}</td>`).join('')}</tr>`
    ).join('');
    empty.classList.toggle('hidden', records.length > 0);
    body.classList.toggle('hidden', records.length === 0);
    document.getElementById('module-pagination-label').textContent =
        `Halaman ${dataState.currentPage} dari ${dataState.lastPage} · ${numberFormat.format(dataState.total)} data`;
    document.getElementById('module-previous').disabled = dataState.currentPage <= 1;
    document.getElementById('module-next').disabled = dataState.currentPage >= dataState.lastPage;
}

async function loadRecords() {
    showMessage(errorElement, '', false);
    document.getElementById('module-loading').classList.remove('hidden');
    document.getElementById('module-empty').classList.add('hidden');
    document.getElementById('module-table-body').classList.add('hidden');
    const params = new URLSearchParams({ page: String(dataState.currentPage) });
    if (['reports', 'verifications', 'surveys', 'handlings'].includes(moduleName)) params.set('per_page', '100');
    if (moduleName === 'petugas') {
        const search = document.getElementById('module-search').value.trim();
        const status = document.getElementById('module-status-filter').value;
        if (search) params.set('search', search);
        if (status) params.set('status', status);
    }

    const verification = document.getElementById('module-verification-filter')?.value;
    if (moduleName === 'verifications') params.set('verification_status', 'pending');
    else if (['reports', 'surveys'].includes(moduleName) && verification) params.set('verification_status', verification);

    const status = document.getElementById('module-status-filter')?.value;
    if (['handlings', 'assignments'].includes(moduleName) && status) params.set('status', status);

    if (moduleName === 'reports') {
        const from = document.getElementById('module-date-from').value;
        const to = document.getElementById('module-date-to').value;
        if (from) params.set('from', from);
        if (to) params.set('to', to);
    }

    try {
        const response = await apiRequest(`${apiUrl(modulePaths[moduleName])}?${params}`);
        dataState.records = response.data || [];
        dataState.currentPage = Number(response.current_page || dataState.currentPage);
        dataState.lastPage = Number(response.last_page || 1);
        dataState.total = Number(response.total ?? dataState.records.length);
        renderRows();
    } catch (error) {
        document.getElementById('module-loading').classList.add('hidden');
        showMessage(errorElement, error.message);
        document.getElementById('module-pagination-label').textContent = 'Data gagal dimuat.';
        console.error(error);
    }
}

function fieldMarkup(field) {
    const required = field.required ? 'required' : '';
    const value = field.value ?? '';
    const labelClass = 'block text-sm font-medium text-slate-700';
    const inputClass = 'mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-900/10';
    let control = '';

    if (field.type === 'select') {
        control = `<select name="${field.name}" ${required} class="${inputClass}"><option value="">Pilih ${escapeHtml(field.label.toLocaleLowerCase('id-ID'))}</option>${field.options.map((option) => {
            const optionValue = Array.isArray(option) ? option[0] : option.value;
            const optionLabel = Array.isArray(option) ? option[1] : option.label;
            return `<option value="${escapeHtml(optionValue)}" ${String(value) === String(optionValue) ? 'selected' : ''}>${escapeHtml(optionLabel)}</option>`;
        }).join('')}</select>`;
    } else if (field.type === 'textarea') {
        control = `<textarea name="${field.name}" rows="${field.rows || 3}" ${required} maxlength="${field.maxlength || 10000}" class="${inputClass}">${escapeHtml(value)}</textarea>`;
    } else {
        control = `<input name="${field.name}" type="${field.type || 'text'}" value="${escapeHtml(value)}" ${required} ${field.min !== undefined ? `min="${field.min}"` : ''} ${field.max !== undefined ? `max="${field.max}"` : ''} ${field.step ? `step="${field.step}"` : ''} ${field.accept ? `accept="${field.accept}"` : ''} class="${inputClass}">`;
    }
    return `<label class="${labelClass} ${field.wide ? 'sm:col-span-2' : ''}">${escapeHtml(field.label)}${control}</label>`;
}

function toLocalDateTime(value) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return String(value).slice(0, 16);
    const local = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
    return local.toISOString().slice(0, 16);
}

function toDateInput(value) {
    return value ? String(value).slice(0, 10) : '';
}

async function loadReferences() {
    if (dataState.refs) return dataState.refs;
    const needsRoadAndReportReferences = ['assignments', 'handlings'].includes(moduleName);
    const [petugas, roadsResponse, reports] = await Promise.all([
        fetchAllPages(apiUrl('/petugas'), { per_page: '100', status: 'active' }),
        needsRoadAndReportReferences ? apiRequest(apiUrl('/gis/roads')) : Promise.resolve({ features: [] }),
        needsRoadAndReportReferences ? fetchAllPages(apiUrl('/gis/reports'), { per_page: '100' }) : Promise.resolve([]),
    ]);
    dataState.refs = {
        petugas: petugas.map((person) => [person.id, person.nama]),
        roads: (roadsResponse.features || []).map((road) => [
            road.properties?.road_segment_id,
            `${road.properties?.NO_RUAS_1 || road.id} · ${road.properties?.NM_RUAS_1 || ''}`,
        ]),
        reports: reports.map((report) => [report.id, `${report.damage_type} · ${report.reporter?.nama || 'Pelapor'}`]),
        verifiedReports: reports
            .filter((report) => report.verification_status === 'verified')
            .map((report) => [report.id, `${report.damage_type} · ${report.reporter?.nama || 'Pelapor'}`]),
    };
    return dataState.refs;
}

function schemaFor(record = null, refs = {}) {
    const value = (name, fallback = '') => record?.[name] ?? fallback;
    const fields = {
        petugas: [
            { name: 'nama', label: 'Nama lengkap', type: 'text', required: true, value: value('nama') },
            { name: 'username', label: 'Username', type: 'text', required: true, value: value('username') },
            { name: 'email', label: 'Email', type: 'email', required: true, value: value('email') },
            ...(!record ? [
                { name: 'password', label: 'Password awal', type: 'password', required: true },
                { name: 'password_confirmation', label: 'Konfirmasi password', type: 'password', required: true },
            ] : [
                { name: 'is_active', label: 'Status akun', type: 'select', required: true, value: String(Boolean(value('is_active', true))), options: [['true', 'Aktif'], ['false', 'Nonaktif']] },
            ]),
            { name: 'notlp', label: 'Nomor telepon', type: 'tel', value: value('notlp') },
            { name: 'alamat', label: 'Alamat', type: 'textarea', value: value('alamat'), wide: true },
        ],
        reports: record ? [
            { name: 'status', label: 'Status administratif', type: 'select', required: true, value: value('status'), options: reportStatuses },
        ] : [
            { name: 'user_id', label: 'Pelapor (Petugas)', type: 'select', required: true, options: refs.petugas || [] },
            { name: 'damage_type', label: 'Jenis kerusakan', type: 'text', required: true, value: value('damage_type') },
            { name: 'severity', label: 'Severity', type: 'text', value: value('severity'), placeholder: 'Contoh: ringan, sedang, berat' },
            { name: 'latitude', label: 'Latitude', type: 'number', required: true, min: -90, max: 90, step: 'any', value: value('latitude') },
            { name: 'longitude', label: 'Longitude', type: 'number', required: true, min: -180, max: 180, step: 'any', value: value('longitude') },
            { name: 'description', label: 'Deskripsi', type: 'textarea', value: value('description'), wide: true },
        ],
        assignments: [
            ...(!record?.started_at ? [
                { name: 'petugas_id', label: 'Petugas', type: 'select', required: true, value: value('petugas_id'), options: refs.petugas || [] },
                { name: 'damage_report_id', label: 'Laporan terverifikasi (opsional)', type: 'select', value: value('damage_report_id'), options: refs.reports || [] },
                { name: 'road_segment_id', label: 'Ruas jalan (opsional)', type: 'select', value: value('road_segment_id'), options: refs.roads || [] },
            ] : []),
            { name: 'due_at', label: 'Tenggat waktu', type: 'datetime-local', value: toLocalDateTime(value('due_at')) },
            { name: 'instruction', label: 'Instruksi', type: 'textarea', required: true, value: value('instruction'), wide: true },
        ],
        handlings: [
            { name: 'road_segment_id', label: 'Ruas jalan', type: 'select', required: true, value: value('road_segment_id') || value('road_segment')?.id, options: refs.roads || [] },
            { name: 'damage_report_id', label: 'Laporan terverifikasi (opsional)', type: 'select', value: value('damage_report_id') || '', options: refs.verifiedReports || [] },
            { name: 'assigned_to', label: 'Petugas (opsional)', type: 'select', value: value('assigned_to') || '', options: refs.petugas || [] },
            { name: 'handling_type', label: 'Jenis tindakan', type: 'text', required: true, value: value('handling_type') },
            { name: 'target_completion_on', label: 'Target selesai', type: 'date', value: toDateInput(value('target_completion_on')) },
            { name: 'description', label: 'Deskripsi pekerjaan', type: 'textarea', required: true, value: value('description'), wide: true },
            ...(record ? [
                { name: 'status', label: 'Status', type: 'select', required: true, value: value('status'), options: handlingStatuses },
                { name: 'progress_percent', label: 'Progres (%)', type: 'number', required: true, min: 0, max: 100, value: value('progress_percent', 0) },
                { name: 'started_on', label: 'Tanggal mulai', type: 'date', value: toDateInput(value('started_on')) },
            ] : []),
        ],
    };
    return fields[moduleName] || [];
}

async function openForm(record = null) {
    showMessage(document.getElementById('module-form-error'), '', false);
    document.getElementById('module-form-title').textContent = record ? `Edit ${document.title.split('|')[0].trim()}` : `Tambah ${document.title.split('|')[0].trim()}`;
    const fields = document.getElementById('module-form-fields');
    const submit = document.getElementById('module-form-submit');
    fields.innerHTML = '<p class="text-sm text-slate-500 sm:col-span-2">Memuat referensi…</p>';
    submit.disabled = true;
    openDialog(formDialog);
    try {
        const refs = ['reports', 'assignments', 'handlings'].includes(moduleName) ? await loadReferences() : {};
        fields.innerHTML = schemaFor(record, refs).map(fieldMarkup).join('');
        submit.disabled = false;
    } catch (error) {
        fields.innerHTML = '<p class="text-sm text-slate-600 sm:col-span-2">Referensi gagal dimuat. Tutup form lalu coba lagi.</p>';
        showMessage(document.getElementById('module-form-error'), error.message);
    }
}

function detailPairs(record) {
    const pairs = [];
    const add = (label, value) => pairs.push(`<div class="grid grid-cols-[150px_1fr] gap-3 border-b border-slate-100 pb-2"><dt class="text-slate-500">${escapeHtml(label)}</dt><dd class="break-words font-medium text-slate-800">${escapeHtml(value ?? '—')}</dd></div>`);

    if (moduleName === 'petugas') {
        add('Nama', record.nama);
        add('Username', record.username);
        add('Email', record.email);
        add('Telepon', record.notlp);
        add('Alamat', record.alamat);
        add('Status akun', record.is_active ? 'Aktif' : 'Nonaktif');
        add('Total penugasan', record.assigned_tasks_count);
        add('Penugasan aktif', record.active_assignments_count);
        add('Laporan kerusakan', record.damage_reports_count);
        add('Hasil survei', record.field_surveys_count);
    } else if (moduleName === 'reports' || moduleName === 'verifications') {
        add('Jenis kerusakan', record.damage_type);
        add('Severity', record.severity);
        add('Pelapor', record.reporter?.nama);
        add('Status laporan', record.status);
        add('Status verifikasi', record.verification_status);
        add('Catatan verifikasi', record.verification_note);
        add('Waktu laporan', formatDate(record.created_at, { dateStyle: 'medium', timeStyle: 'short' }));
        add('Koordinat', `${record.latitude ?? '—'}, ${record.longitude ?? '—'}`);
        add('Ruas terhubung', record.road_segment?.road_name || record.road_segment?.road_number);
        add('Deskripsi', record.description);
    } else if (moduleName === 'assignments') {
        add('Petugas', record.petugas?.nama);
        add('Diberikan oleh', record.assigner?.nama);
        add('Ruas', record.road_segment?.road_name || record.road_segment?.road_number);
        add('Laporan', record.damage_report?.damage_type);
        add('Instruksi', record.instruction);
        add('Tenggat waktu', record.due_at ? formatDate(record.due_at, { dateStyle: 'medium', timeStyle: 'short' }) : '—');
        add('Status', record.status);
    } else if (moduleName === 'surveys') {
        add('Surveyor', record.surveyor?.nama);
        add('Ruas', record.road_segment?.road_name || record.road_segment?.road_number);
        add('Kondisi jalan', record.condition);
        add('Jenis kerusakan', record.damage_type);
        add('Severity', record.severity);
        add('Waktu survei', record.surveyed_at ? formatDate(record.surveyed_at, { dateStyle: 'medium', timeStyle: 'short' }) : '—');
        add('Status verifikasi', record.verification_status);
        add('Catatan verifikasi', record.verification_note);
        add('Koordinat', `${record.latitude ?? '—'}, ${record.longitude ?? '—'}`);
        add('Deskripsi', record.description);
    } else if (moduleName === 'handlings') {
        add('Ruas', record.road_segment?.road_name || record.road_segment?.road_number);
        add('Jenis tindakan', record.handling_type);
        add('Petugas', record.assignee?.nama);
        add('Status', record.status);
        add('Progres', `${record.progress_percent ?? 0}%`);
        add('Tanggal mulai', record.started_on);
        add('Target selesai', record.target_completion_on);
        add('Deskripsi', record.description);
        add('Dokumentasi', String(record.documents?.length ?? record.documents_count ?? 0));
    }
    return pairs;
}

function detailPhoto(record) {
    if (!record.image_path || !['reports', 'verifications', 'surveys'].includes(moduleName)) return '';
    const path = moduleName === 'surveys' ? `/field-surveys/${record.id}/photo` : `/reports/${record.id}/photo`;
    return `<a href="${apiUrl(path)}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-sm font-medium text-blue-800 underline">Buka foto dokumentasi</a>`;
}

async function showDetail(id) {
    const endpoints = {
        petugas: `/petugas/${id}`,
        reports: `/reports/${id}`,
        verifications: `/reports/${id}`,
        assignments: `/assignments/${id}`,
        surveys: `/field-surveys/${id}`,
        handlings: `/road-handlings/${id}`,
    };
    try {
        const response = await apiRequest(apiUrl(endpoints[moduleName]));
        const record = response.data;
        dataState.activeRecord = record;
        document.getElementById('module-detail-content').innerHTML =
            `<dl class="space-y-3">${detailPairs(record).join('')}</dl>${detailPhoto(record)}`;
        const actions = document.getElementById('module-detail-actions');
        actions.innerHTML = '';
        if (moduleName === 'petugas') {
            actions.innerHTML = `<a href="/admin/petugas/${escapeHtml(record.id)}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Riwayat lengkap</a>`;
        }
        if (['verifications', 'surveys'].includes(moduleName) && record.verification_status === 'pending') {
            actions.innerHTML = `<button type="button" data-verification="verified" data-id="${record.id}" class="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-800">Setujui</button>
                <button type="button" data-verification="rejected" data-id="${record.id}" class="rounded-lg bg-red-700 px-3 py-2 text-sm font-medium text-white hover:bg-red-800">Tolak</button>`;
        }
        openDialog(detailDialog);
    } catch (error) {
        showMessage(errorElement, error.message);
    }
}

async function saveRecord(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const formError = document.getElementById('module-form-error');
    showMessage(formError, '', false);
    const formData = new FormData(form);
    const payload = {};
    for (const [key, rawValue] of formData.entries()) {
        const value = typeof rawValue === 'string' ? rawValue.trim() : rawValue;
        if (['latitude', 'longitude', 'progress_percent', 'user_id', 'petugas_id', 'damage_report_id', 'road_segment_id', 'assigned_to'].includes(key)) {
            payload[key] = value === '' ? null : Number(value);
        } else if (key === 'is_active') {
            payload[key] = value === 'true';
        } else {
            payload[key] = value === '' ? null : value;
        }
    }

    const record = dataState.activeRecord;
    const updatePaths = {
        petugas: (id) => `/petugas/${id}`,
        reports: (id) => `/reports/${id}`,
        assignments: (id) => `/assignments/${id}`,
        handlings: (id) => `/road-handlings/${id}`,
    };
    const endpoint = record ? apiUrl(updatePaths[moduleName](record.id)) : apiUrl(modulePaths[moduleName]);
    try {
        await apiRequest(endpoint, {
            method: record ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
        });
        formDialog.close();
        dataState.activeRecord = null;
        await loadRecords();
    } catch (error) {
        showMessage(formError, error.message);
    }
}

async function editRecord(id) {
    const record = dataState.records.find((row) => String(row.id) === String(id));
    if (!record) return;
    dataState.activeRecord = record;
    if (moduleName === 'reports') {
        try {
            dataState.activeRecord = (await apiRequest(apiUrl(`/reports/${id}`))).data;
        } catch (error) {
            showMessage(errorElement, error.message);
            return;
        }
    } else if (moduleName === 'assignments' || moduleName === 'handlings') {
        try {
            const route = moduleName === 'assignments' ? `/assignments/${id}` : `/road-handlings/${id}`;
            dataState.activeRecord = (await apiRequest(apiUrl(route))).data;
        } catch (error) {
            showMessage(errorElement, error.message);
            return;
        }
    }
    await openForm(dataState.activeRecord);
}

async function deleteRecord(id) {
    if (!await confirmAction({
        title: moduleName === 'petugas' ? 'Hapus akun Petugas' : 'Hapus data',
        message: moduleName === 'petugas'
            ? 'Akun hanya dapat dihapus jika belum memiliki laporan, survei, atau penugasan. Akun dengan riwayat harus dinonaktifkan.'
            : 'Data akan dihapus jika tidak memiliki riwayat operasional terkait. Tindakan ini tidak dapat dibatalkan.',
        acceptLabel: 'Hapus',
    })) return;
    const endpoint = moduleName === 'petugas' ? `/petugas/${id}`
        : moduleName === 'reports' ? `/reports/${id}`
            : moduleName === 'assignments' ? `/assignments/${id}` : `/road-handlings/${id}`;
    try {
        await apiRequest(apiUrl(endpoint), { method: 'DELETE' });
        await loadRecords();
    } catch (error) {
        showMessage(errorElement, error.message);
    }
}

async function togglePetugasStatus(id) {
    const record = dataState.records.find((row) => String(row.id) === String(id));
    if (!record) return;
    const nextIsActive = !record.is_active;
    if (!await confirmAction({
        title: nextIsActive ? 'Aktifkan akun Petugas' : 'Nonaktifkan akun Petugas',
        message: nextIsActive
            ? 'Petugas dapat login kembali dan menerima penugasan baru.'
            : 'Petugas akan langsung kehilangan akses API dan sesi Mobile yang aktif akan dicabut. Riwayat dan penugasan tetap disimpan.',
        acceptLabel: nextIsActive ? 'Aktifkan' : 'Nonaktifkan',
    })) return;
    try {
        await apiRequest(apiUrl(`/petugas/${id}`), {
            method: 'PATCH',
            body: JSON.stringify({ is_active: nextIsActive }),
        });
        await loadRecords();
    } catch (error) {
        showMessage(errorElement, error.message);
    }
}

async function cancelAssignment(id) {
    if (!await confirmAction({
        title: 'Batalkan penugasan',
        message: 'Riwayat penugasan akan dipertahankan dan statusnya menjadi dibatalkan.',
        acceptLabel: 'Batalkan',
    })) return;
    try {
        await apiRequest(apiUrl(`/assignments/${id}/cancel`), { method: 'PATCH' });
        await loadRecords();
    } catch (error) {
        showMessage(errorElement, error.message);
    }
}

function openPetugasPassword(id) {
    petugasPasswordId = id;
    const form = document.getElementById('petugas-password-form');
    form?.reset();
    showMessage(document.getElementById('petugas-password-error'), '', false);
    openDialog(document.getElementById('petugas-password-dialog'));
}

async function savePetugasPassword(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const error = document.getElementById('petugas-password-error');
    showMessage(error, '', false);
    const values = new FormData(form);
    try {
        await apiRequest(apiUrl(`/petugas/${petugasPasswordId}/password`), {
            method: 'PATCH',
            body: JSON.stringify({
                password: values.get('password'),
                password_confirmation: values.get('password_confirmation'),
            }),
        });
        document.getElementById('petugas-password-dialog').close();
        await loadRecords();
    } catch (requestError) {
        showMessage(error, requestError.message);
    }
}

async function decideVerification(id, verificationStatus) {
    const note = await requestNote({
        title: verificationStatus === 'verified' ? 'Catatan verifikasi' : 'Catatan penolakan',
        message: verificationStatus === 'verified'
            ? 'Tambahkan catatan opsional untuk keputusan verifikasi.'
            : 'Berikan alasan penolakan. Catatan wajib diisi.',
        required: verificationStatus === 'rejected',
    });
    if (note === null) return;
    const confirmed = await confirmAction({
        title: verificationStatus === 'verified' ? 'Setujui hasil' : 'Tolak hasil',
        message: verificationStatus === 'verified'
            ? 'Laporan atau survei ini akan ditandai terverifikasi.'
            : 'Pastikan catatan penolakan sudah benar sebelum melanjutkan.',
        acceptLabel: verificationStatus === 'verified' ? 'Setujui' : 'Tolak',
    });
    if (!confirmed) return;

    const endpoint = moduleName === 'surveys' ? `/field-surveys/${id}/verification` : `/reports/${id}/verification`;
    try {
        await apiRequest(apiUrl(endpoint), {
            method: 'PATCH',
            body: JSON.stringify({ verification_status: verificationStatus, verification_note: note || null }),
        });
        detailDialog.close();
        await loadRecords();
    } catch (error) {
        showMessage(errorElement, error.message);
    }
}

function loadFilterValues() {
    if (moduleName === 'reports') {
        const types = [...new Set(dataState.records.map((record) => record.damage_type).filter(Boolean))].sort();
        const severities = [...new Set(dataState.records.map((record) => record.severity).filter(Boolean))].sort();
        populateSelect(document.getElementById('module-damage-type-filter'), types.map((item) => [item, item]), 'Semua jenis');
        populateSelect(document.getElementById('module-severity-filter'), severities.map((item) => [item, item]), 'Semua severity');
    }
    if (moduleName === 'surveys') {
        const people = [...new Map(dataState.records
            .filter((record) => record.surveyor?.id)
            .map((record) => [record.surveyor.id, record.surveyor.nama])).entries()];
        populateSelect(document.getElementById('module-surveyor-filter'), people, 'Semua petugas');
    }
}

function bindTableEvents() {
    document.getElementById('module-table-body').addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const { action, id } = button.dataset;
        if (action === 'detail') showDetail(id);
        if (action === 'edit') editRecord(id);
        if (action === 'delete') deleteRecord(id);
        if (action === 'toggle-status') togglePetugasStatus(id);
        if (action === 'password') openPetugasPassword(id);
        if (action === 'cancel-assignment') cancelAssignment(id);
    });
    document.getElementById('module-detail-actions').addEventListener('click', (event) => {
        const button = event.target.closest('[data-verification]');
        if (button) decideVerification(button.dataset.id, button.dataset.verification);
    });
}

async function loadDocuments() {
    const error = document.getElementById('module-error');
    const select = document.getElementById('document-handling-select');
    const gallery = document.getElementById('document-gallery');
    const uploadButton = document.getElementById('document-upload-open');
    let handlings = [];
    try {
        handlings = await fetchAllPages(apiUrl('/road-handlings'), { per_page: '100' });
    } catch (requestError) {
        showMessage(error, requestError.message);
        select.innerHTML = '<option value="">Daftar pekerjaan tidak tersedia</option>';
        return;
    }

    select.innerHTML = `<option value="">Pilih pekerjaan…</option>${handlings.map((handling) =>
        `<option value="${handling.id}">${escapeHtml(handling.road_segment?.road_name || handling.road_segment?.road_number || `Penanganan #${handling.id}`)} · ${escapeHtml(handling.handling_type || '')}</option>`
    ).join('')}`;

    const renderSelected = async () => {
        const id = select.value;
        uploadButton.disabled = !id;
        if (!id) {
            gallery.innerHTML = '<div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-500">Pilih pekerjaan untuk melihat dokumentasinya.</div>';
            document.getElementById('document-count').textContent = '';
            return;
        }
        try {
            const response = await apiRequest(apiUrl(`/road-handlings/${id}`));
            const handling = response.data;
            const documents = handling.documents || [];
            document.getElementById('document-count').textContent = `${numberFormat.format(documents.length)} file`;
            if (!documents.length) {
                gallery.innerHTML = '<div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-500">Belum ada dokumentasi untuk pekerjaan ini.</div>';
                return;
            }
            gallery.innerHTML = documents.map((document) => {
                const imageUrl = apiUrl(`/handling-documents/${document.id}`);
                const category = { before: 'Sebelum', progress: 'Progres', result: 'Hasil' }[document.category] || document.category;
                return `<article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <a href="${imageUrl}" target="_blank" rel="noopener" class="block aspect-[4/3] bg-slate-100">
                        <img src="${imageUrl}" alt="${escapeHtml(document.caption || category)}" loading="lazy" class="h-full w-full object-cover">
                    </a>
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-2"><span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-900">${escapeHtml(category)}</span><button type="button" data-delete-document="${document.id}" class="rounded-md px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50">Hapus</button></div>
                        <p class="mt-3 text-sm font-medium text-slate-900">${escapeHtml(document.caption || document.original_name || 'Dokumentasi pekerjaan')}</p>
                        <p class="mt-1 text-xs text-slate-500">Diunggah oleh ${escapeHtml(document.uploader?.nama || 'Pengguna')} · ${escapeHtml(formatDate(document.created_at))}</p>
                    </div>
                </article>`;
            }).join('');
        } catch (requestError) {
            showMessage(error, requestError.message);
        }
    };

    select.addEventListener('change', renderSelected);
    uploadButton.addEventListener('click', () => openDialog(document.getElementById('document-upload-dialog')));
    document.getElementById('document-gallery').addEventListener('click', async (event) => {
        const button = event.target.closest('[data-delete-document]');
        if (!button || !await confirmAction({
            title: 'Hapus dokumentasi',
            message: 'Foto dokumentasi ini akan dihapus dan tidak dapat dipulihkan.',
            acceptLabel: 'Hapus',
        })) return;
        try {
            await apiRequest(apiUrl(`/handling-documents/${button.dataset.deleteDocument}`), { method: 'DELETE' });
            await renderSelected();
        } catch (requestError) {
            showMessage(error, requestError.message);
        }
    });

    document.getElementById('document-upload-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const uploadError = document.getElementById('document-upload-error');
        showMessage(uploadError, '', false);
        try {
            await apiRequest(apiUrl(`/road-handlings/${select.value}/documents`), {
                method: 'POST',
                body: new FormData(event.currentTarget),
            });
            event.currentTarget.reset();
            document.getElementById('document-upload-dialog').close();
            await renderSelected();
        } catch (requestError) {
            showMessage(uploadError, requestError.message);
        }
    });
}

if (moduleName === 'documents') {
    loadDocuments();
} else {
    setFilters();
    bindTableEvents();
    document.getElementById('module-create')?.addEventListener('click', () => {
        dataState.activeRecord = null;
        openForm();
    });
    document.getElementById('module-form')?.addEventListener('submit', saveRecord);
    document.getElementById('petugas-password-form')?.addEventListener('submit', savePetugasPassword);
    document.getElementById('module-previous').addEventListener('click', () => {
        dataState.currentPage = Math.max(1, dataState.currentPage - 1);
        loadRecords();
    });
    document.getElementById('module-next').addEventListener('click', () => {
        dataState.currentPage = Math.min(dataState.lastPage, dataState.currentPage + 1);
        loadRecords();
    });

    for (const id of ['module-search', 'module-status-filter', 'module-verification-filter', 'module-condition-filter', 'module-surveyor-filter', 'module-damage-type-filter', 'module-severity-filter', 'module-date-from', 'module-date-to']) {
        const element = document.getElementById(id);
        if (!element) continue;
        element.addEventListener(element.type === 'search' ? 'input' : 'change', () => {
            if (moduleName === 'petugas' && id === 'module-search') {
                window.clearTimeout(petugasSearchTimer);
                petugasSearchTimer = window.setTimeout(() => {
                    dataState.currentPage = 1;
                    loadRecords();
                }, 250);
            } else if ((moduleName === 'petugas' && id === 'module-status-filter')
                || (id === 'module-status-filter' && ['assignments', 'handlings'].includes(moduleName))
                || (['module-verification-filter', 'module-date-from', 'module-date-to'].includes(id)
                    && ['reports', 'surveys', 'handlings'].includes(moduleName))) {
                dataState.currentPage = 1;
                loadRecords();
            } else {
                renderRows();
            }
        });
    }

    loadRecords().then(loadFilterValues);
}
