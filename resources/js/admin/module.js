import {
    apiRequest,
    apiUrl,
    confirmAction,
    escapeHtml,
    fetchAllPages,
    formatDate,
    openDialog,
    showMessage,
    showToast,
    statusBadge,
} from './api.js';

const moduleName = document.body.dataset.adminModule;
const errorElement = document.getElementById('module-error');
const numberFormat = new Intl.NumberFormat('id-ID');
const formDialog = document.getElementById('module-form-dialog');
const detailDialog = document.getElementById('module-detail-dialog');
const dataState = { records: [], currentPage: 1, lastPage: 1, total: 0, refs: null, activeRecord: null, roadPickerMap: null };
const assignmentStatuses = [['assigned', 'Ditugaskan'], ['in_progress', 'Berjalan'], ['completed', 'Selesai'], ['cancelled', 'Dibatalkan']];
let petugasSearchTimer;
let petugasPasswordId = null;

const modulePaths = {
    petugas: '/petugas',
    assignments: '/assignments',
    surveys: '/field-surveys',
};

function moduleLabel() {
    return {
        petugas: 'Petugas',
        assignments: 'Penugasan',
        surveys: 'Laporan survei',
    }[moduleName] || 'Data';
}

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
    };

    show('status-filter-wrap', Boolean(statusOptions[moduleName]));
    show('condition-filter-wrap', moduleName === 'surveys');
    show('surveyor-filter-wrap', moduleName === 'surveys');
    show('date-filter-wrap', moduleName === 'surveys');

    if (statusOptions[moduleName]) {
        populateSelect(document.getElementById('module-status-filter'), statusOptions[moduleName], 'Semua status');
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
            ${actionButton('detail', record.id, 'Detail', 'text-blue-800 hover:bg-blue-50')}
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
        case 'assignments':
            return [
                `<span class="font-medium text-slate-900">${escapeHtml(record.petugas?.nama || '—')}</span><span class="mt-0.5 block text-xs text-slate-500">${escapeHtml(record.petugas?.username || '')}</span>`,
                escapeHtml(record.road_segment?.road_name || 'Belum dipilih'),
                numberFormat.format(record.surveys_count || 0),
                escapeHtml(record.due_at ? formatDate(record.due_at) : '—'),
                statusBadge(record.status),
                actionsFor(record),
            ];
        case 'surveys':
            return [
                `<span class="font-medium text-slate-900">${escapeHtml(record.surveyor?.nama || '—')}</span><span class="mt-0.5 block text-xs text-slate-500">${escapeHtml(record.road_segment?.road_name || '')}</span>`,
                statusBadge(record.condition),
                escapeHtml(record.damage_type || '—'),
                escapeHtml(record.assignment_id ? `#${record.assignment_id}` : '—'),
                escapeHtml(formatDate(record.surveyed_at)),
                actionsFor(record),
            ];
        default:
            return [];
    }
}

function columnsForModule() {
    const columns = {
        petugas: ['Petugas', 'Email', 'Telepon', 'Status akun', 'Penugasan aktif / total', 'Bergabung', 'Aksi'],
        assignments: ['Surveyor', 'Ruas survei', 'Laporan masuk', 'Tenggat waktu', 'Status tugas', 'Aksi'],
        surveys: ['Surveyor / ruas', 'Kondisi jalan', 'Jenis temuan', 'Penugasan', 'Waktu laporan', 'Aksi'],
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
    if (moduleName === 'surveys') params.set('per_page', '100');
    if (moduleName === 'petugas') {
        const search = document.getElementById('module-search').value.trim();
        const status = document.getElementById('module-status-filter').value;
        if (search) params.set('search', search);
        if (status) params.set('status', status);
    }

    const status = document.getElementById('module-status-filter')?.value;
    if (moduleName === 'assignments' && status) params.set('status', status);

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
    const exampleMarkup = field.example
        ? `<span class="mt-1 block text-xs font-normal text-slate-500">${escapeHtml(field.example)}</span>`
        : '';
    let control = '';

    if (field.type === 'road-picker') {
        const options = field.options || [];
        const selectedOption = options.find(([optionValue]) => String(optionValue) === String(value));
        const optionMarkup = options.length
            ? options.map(([optionValue, optionLabel]) => `
                <button type="button" role="option" aria-selected="${String(optionValue) === String(value)}" data-road-option="${escapeHtml(optionValue)}" data-road-label="${escapeHtml(optionLabel)}" class="block w-full rounded-md px-3 py-2 text-left text-xs text-slate-700 hover:bg-blue-50 aria-selected:bg-blue-100 aria-selected:font-semibold">
                    ${escapeHtml(optionLabel)}
                </button>`).join('')
            : '<p class="px-3 py-4 text-xs text-slate-500">Belum ada data ruas jalan.</p>';

        return `<div class="sm:col-span-2">
            <span class="${labelClass}">${escapeHtml(field.label)}</span>
            <p class="mt-1 text-xs font-normal text-slate-500">Cari nama/nomor ruas atau klik ruas pada peta untuk memilih lokasi penugasan.</p>
            <div data-road-picker class="mt-2">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input type="search" data-road-search aria-label="Cari ruas jalan" placeholder="Contoh: ketik nama atau nomor ruas" class="${inputClass} sm:flex-1">
                    <p data-road-selected class="text-xs text-slate-600 sm:min-w-48">${escapeHtml(selectedOption?.[1] || 'Belum ada ruas dipilih')}</p>
                    <button type="button" data-road-clear class="rounded-md border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50" ${value ? '' : 'disabled'}>Hapus pilihan</button>
                </div>
                <div class="mt-3 grid gap-3 md:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
                    <div data-road-options role="listbox" aria-label="Daftar ruas jalan" class="max-h-64 overflow-y-auto rounded-lg border border-slate-200 bg-white p-1">${optionMarkup}</div>
                    <div data-road-picker-map class="h-64 rounded-lg border border-slate-200 bg-slate-100" aria-label="Peta pemilihan ruas jalan"></div>
                </div>
                <input type="hidden" name="${escapeHtml(field.name)}" value="${escapeHtml(value)}">
            </div>
            ${exampleMarkup}
        </div>`;
    } else if (field.type === 'select') {
        control = `<select name="${field.name}" ${required} class="${inputClass}"><option value="">Pilih ${escapeHtml(field.label.toLocaleLowerCase('id-ID'))}</option>${field.options.map((option) => {
            const optionValue = Array.isArray(option) ? option[0] : option.value;
            const optionLabel = Array.isArray(option) ? option[1] : option.label;
            return `<option value="${escapeHtml(optionValue)}" ${String(value) === String(optionValue) ? 'selected' : ''}>${escapeHtml(optionLabel)}</option>`;
        }).join('')}</select>`;
    } else if (field.type === 'textarea') {
        control = `<textarea name="${field.name}" rows="${field.rows || 3}" ${required} maxlength="${field.maxlength || 10000}" placeholder="${escapeHtml(field.placeholder || '')}" class="${inputClass}">${escapeHtml(value)}</textarea>`;
    } else {
        control = `<input name="${field.name}" type="${field.type || 'text'}" value="${escapeHtml(value)}" placeholder="${escapeHtml(field.placeholder || '')}" ${required} ${field.min !== undefined ? `min="${field.min}"` : ''} ${field.max !== undefined ? `max="${field.max}"` : ''} ${field.step ? `step="${field.step}"` : ''} ${field.accept ? `accept="${field.accept}"` : ''} class="${inputClass}">`;
    }
    return `<label class="${labelClass} ${field.wide ? 'sm:col-span-2' : ''}">${escapeHtml(field.label)}${control}${exampleMarkup}</label>`;
}

function toLocalDateTime(value) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return String(value).slice(0, 16);
    const local = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
    return local.toISOString().slice(0, 16);
}

async function loadReferences() {
    if (dataState.refs) return dataState.refs;
    const needsRoadReferences = moduleName === 'assignments';
    const [petugas, roadsResponse] = await Promise.all([
        fetchAllPages(apiUrl('/petugas'), { per_page: '100', status: 'active' }),
        needsRoadReferences ? apiRequest(apiUrl('/gis/roads')) : Promise.resolve({ features: [] }),
    ]);
    dataState.refs = {
        petugas: petugas.map((person) => [person.id, person.nama]),
        roads: (roadsResponse.features || []).map((road) => [
            road.properties?.road_segment_id,
            `${road.properties?.NO_RUAS_1 || road.id} · ${road.properties?.NM_RUAS_1 || ''}`,
        ]),
        roadFeatures: roadsResponse.features || [],
    };
    return dataState.refs;
}

function schemaFor(record = null, refs = {}) {
    const value = (name, fallback = '') => record?.[name] ?? fallback;
    const fields = {
        petugas: [
            { name: 'nama', label: 'Nama lengkap', type: 'text', required: true, value: value('nama'), placeholder: 'Contoh: Budi Santoso', example: 'Masukkan nama lengkap surveyor.' },
            { name: 'username', label: 'Username', type: 'text', required: true, value: value('username'), placeholder: 'Contoh: budi.santoso', example: 'Minimal 3 karakter dan harus unik.' },
            { name: 'email', label: 'Email', type: 'email', required: true, value: value('email'), placeholder: 'Contoh: budi.santoso@contoh.id', example: 'Gunakan alamat email yang dapat dihubungi.' },
            ...(!record ? [
                { name: 'password', label: 'Password awal', type: 'password', required: true, placeholder: 'Contoh format: SurveyorJalan2026', example: 'Minimal 8 karakter, huruf besar-kecil dan angka. Gunakan password sendiri.' },
                { name: 'password_confirmation', label: 'Konfirmasi password', type: 'password', required: true, placeholder: 'Ulangi password awal', example: 'Masukkan password yang sama persis.' },
            ] : [
                { name: 'is_active', label: 'Status akun', type: 'select', required: true, value: String(Boolean(value('is_active', true))), options: [['true', 'Aktif'], ['false', 'Nonaktif']], example: 'Pilih Aktif agar surveyor dapat login dan menerima tugas.' },
            ]),
            { name: 'notlp', label: 'Nomor telepon', type: 'tel', value: value('notlp'), placeholder: 'Contoh: 081234567890', example: 'Nomor telepon aktif (opsional).' },
            { name: 'alamat', label: 'Alamat', type: 'textarea', value: value('alamat'), placeholder: 'Contoh: Jl. Raya Subang No. 10, Kecamatan Subang', example: 'Isi alamat domisili surveyor (opsional).', wide: true },
        ],
        assignments: [
            ...(!record?.started_at ? [
                { name: 'petugas_id', label: 'Petugas surveyor', type: 'select', required: true, value: value('petugas_id'), options: refs.petugas || [], example: 'Pilih Petugas aktif yang akan melakukan survei.' },
                { name: 'road_segment_id', label: 'Daerah / ruas survei', type: 'road-picker', required: true, value: value('road_segment_id'), options: refs.roads || [], example: 'Pilih ruas pada daftar atau klik garis jalan di peta.' },
            ] : []),
            { name: 'due_at', label: 'Tenggat waktu', type: 'datetime-local', value: toLocalDateTime(value('due_at')), example: 'Contoh: tentukan batas penyelesaian survei yang realistis.' },
            { name: 'instruction', label: 'Instruksi', type: 'textarea', required: true, value: value('instruction'), placeholder: 'Contoh: Survei kondisi ruas, ambil foto kerusakan, dan catat koordinat lokasi.', example: 'Tuliskan kegiatan, bukti foto, dan informasi yang harus dicatat.', wide: true },
        ],
    };
    return fields[moduleName] || [];
}

function initializeRoadPicker() {
    const picker = document.querySelector('[data-road-picker]');
    if (!picker) return;

    const search = picker.querySelector('[data-road-search]');
    const options = picker.querySelector('[data-road-options]');
    const mapElement = picker.querySelector('[data-road-picker-map]');
    const selectedLabel = picker.querySelector('[data-road-selected]');
    const clearButton = picker.querySelector('[data-road-clear]');
    const roadInput = picker.querySelector('[name="road_segment_id"]');
    const optionButtons = [...picker.querySelectorAll('[data-road-option]')];
    const features = (dataState.refs?.roadFeatures || []).filter((feature) =>
        feature.geometry && feature.properties?.road_segment_id,
    );
    let selectedRoadId = roadInput.value;
    let map;
    let roadLayer;
    const layers = [];

    const styleForRoad = (feature) => {
        const selected = String(feature.properties?.road_segment_id) === String(selectedRoadId);
        return {
            color: selected ? '#dc2626' : '#1d4ed8',
            weight: selected ? 6 : 3,
            opacity: selected ? 1 : 0.75,
        };
    };

    const applySearch = () => {
        const query = search.value.trim().toLocaleLowerCase('id-ID');
        optionButtons.forEach((button) => {
            button.hidden = query !== '' && !button.dataset.roadLabel.toLocaleLowerCase('id-ID').includes(query);
        });
        layers.forEach(({ layer, text }) => {
            const visible = query === '' || text.toLocaleLowerCase('id-ID').includes(query);
            if (visible && !map.hasLayer(layer)) layer.addTo(map);
            if (!visible && map.hasLayer(layer)) map.removeLayer(layer);
        });
    };

    const selectRoad = (roadId) => {
        const selectedOption = optionButtons.find((button) => button.dataset.roadOption === String(roadId));
        if (!selectedOption) return;

        selectedRoadId = selectedOption.dataset.roadOption;
        roadInput.value = selectedRoadId;
        selectedLabel.textContent = selectedOption.dataset.roadLabel;
        clearButton.disabled = false;
        optionButtons.forEach((button) => {
            button.setAttribute('aria-selected', String(button === selectedOption));
        });
        roadLayer?.setStyle(styleForRoad);
    };

    options.addEventListener('click', (event) => {
        const button = event.target.closest('[data-road-option]');
        if (button) selectRoad(button.dataset.roadOption);
    });
    search.addEventListener('input', applySearch);
    clearButton.addEventListener('click', () => {
        selectedRoadId = '';
        roadInput.value = '';
        selectedLabel.textContent = 'Belum ada ruas dipilih';
        clearButton.disabled = true;
        optionButtons.forEach((button) => button.setAttribute('aria-selected', 'false'));
        roadLayer?.setStyle(styleForRoad);
    });

    if (typeof L === 'undefined') {
        mapElement.textContent = 'Peta tidak dapat dimuat. Pilih ruas melalui daftar.';
        return;
    }

    if (!features.length) {
        mapElement.textContent = 'Data geometri ruas belum tersedia. Pilih ruas melalui daftar.';
        return;
    }

    map = L.map(mapElement, { scrollWheelZoom: false }).setView([-6.55, 107.75], 9);
    dataState.roadPickerMap = map;
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    roadLayer = L.geoJSON({ type: 'FeatureCollection', features }, {
        style: styleForRoad,
        onEachFeature: (feature, layer) => {
            const properties = feature.properties || {};
            const roadId = properties.road_segment_id;
            const label = `${properties.NO_RUAS_1 || feature.id || ''} · ${properties.NM_RUAS_1 || ''}`.trim();
            layers.push({
                layer,
                text: `${label} ${properties.Status_1 || ''}`,
            });
            layer.bindPopup(`<p class="text-sm font-medium">${escapeHtml(label)}</p><p class="text-xs text-slate-500">Klik ruas ini untuk memilih.</p>`);
            layer.on('click', () => selectRoad(roadId));
        },
    }).addTo(map);

    const bounds = roadLayer.getBounds();
    if (bounds.isValid()) map.fitBounds(bounds, { padding: [12, 12] });
    applySearch();
    if (selectedRoadId) selectRoad(selectedRoadId);
    window.setTimeout(() => map.invalidateSize(), 100);
}

async function openForm(record = null) {
    showMessage(document.getElementById('module-form-error'), '', false);
    document.getElementById('module-form-title').textContent = record ? `Edit ${document.title.split('|')[0].trim()}` : `Tambah ${document.title.split('|')[0].trim()}`;
    const fields = document.getElementById('module-form-fields');
    const submit = document.getElementById('module-form-submit');
    dataState.roadPickerMap?.remove();
    dataState.roadPickerMap = null;
    fields.innerHTML = '<p class="text-sm text-slate-500 sm:col-span-2">Memuat referensi…</p>';
    submit.disabled = true;
    openDialog(formDialog);
    try {
        const refs = moduleName === 'assignments' ? await loadReferences() : {};
        fields.innerHTML = schemaFor(record, refs).map(fieldMarkup).join('');
        initializeRoadPicker();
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
        add('Hasil laporan', record.field_surveys_count);
    } else if (moduleName === 'assignments') {
        add('Surveyor', record.petugas?.nama);
        add('Diberikan oleh', record.assigner?.nama);
        add('Ruas', record.road_segment?.road_name || record.road_segment?.road_number);
        add('Laporan masuk', record.surveys?.length ?? record.surveys_count ?? 0);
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
        add('Nomor penugasan', record.assignment_id ? `#${record.assignment_id}` : '—');
        add('Koordinat', `${record.latitude ?? '—'}, ${record.longitude ?? '—'}`);
        add('Deskripsi', record.description);
    }
    return pairs;
}

function detailPhoto(record) {
    if (!record.image_path || moduleName !== 'surveys') return '';
    const path = `/field-surveys/${record.id}/photo`;
    return `<a href="${apiUrl(path)}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-sm font-medium text-blue-800 underline">Buka foto dokumentasi</a>`;
}

async function showDetail(id) {
    const endpoints = {
        petugas: `/petugas/${id}`,
        assignments: `/assignments/${id}`,
        surveys: `/field-surveys/${id}`,
    };
    try {
        const response = await apiRequest(apiUrl(endpoints[moduleName]));
        const record = response.data;
        dataState.activeRecord = record;
        document.getElementById('module-detail-content').innerHTML =
            `<dl class="space-y-3">${detailPairs(record).join('')}</dl>${detailPhoto(record)}`;
        const actions = document.getElementById('module-detail-actions');
        actions.innerHTML = '';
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
        if (['petugas_id', 'road_segment_id'].includes(key)) {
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
        assignments: (id) => `/assignments/${id}`,
    };
    const endpoint = record ? apiUrl(updatePaths[moduleName](record.id)) : apiUrl(modulePaths[moduleName]);
    try {
        await apiRequest(endpoint, {
            method: record ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
        });
        formDialog.close();
        dataState.activeRecord = null;
        showToast(`${moduleLabel()} berhasil ${record ? 'diperbarui' : 'ditambahkan'}.`);
        await loadRecords();
    } catch (error) {
        showToast(error.message, 'error');
        showMessage(formError, error.message);
    }
}

async function editRecord(id) {
    const record = dataState.records.find((row) => String(row.id) === String(id));
    if (!record) return;
    dataState.activeRecord = record;
    if (moduleName === 'assignments') {
        try {
            dataState.activeRecord = (await apiRequest(apiUrl(`/assignments/${id}`))).data;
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
    const endpoint = moduleName === 'petugas' ? `/petugas/${id}` : `/assignments/${id}`;
    try {
        await apiRequest(apiUrl(endpoint), { method: 'DELETE' });
        showToast(`${moduleLabel()} berhasil dihapus.`);
        await loadRecords();
    } catch (error) {
        showToast(error.message, 'error');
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
        showToast(`Akun Petugas berhasil ${nextIsActive ? 'diaktifkan' : 'dinonaktifkan'}.`);
        await loadRecords();
    } catch (error) {
        showToast(error.message, 'error');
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
        showToast('Penugasan berhasil dibatalkan.');
        await loadRecords();
    } catch (error) {
        showToast(error.message, 'error');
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
        showToast('Password Petugas berhasil diperbarui.');
        await loadRecords();
    } catch (requestError) {
        showToast(requestError.message, 'error');
        showMessage(error, requestError.message);
    }
}

function loadFilterValues() {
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
}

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

for (const id of ['module-search', 'module-status-filter', 'module-condition-filter', 'module-surveyor-filter', 'module-date-from', 'module-date-to']) {
    const element = document.getElementById(id);
    if (!element) continue;
    element.addEventListener(element.type === 'search' ? 'input' : 'change', () => {
        if (moduleName === 'petugas' && id === 'module-search') {
            window.clearTimeout(petugasSearchTimer);
            petugasSearchTimer = window.setTimeout(() => {
                dataState.currentPage = 1;
                loadRecords();
            }, 250);
        } else if (['module-status-filter', 'module-date-from', 'module-date-to'].includes(id)) {
            dataState.currentPage = 1;
            loadRecords();
        } else {
            renderRows();
        }
    });
}

loadRecords().then(loadFilterValues);
