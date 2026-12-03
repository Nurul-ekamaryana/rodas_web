const adminApi = document.body.dataset.adminApi;

export function apiUrl(path) {
    return `${adminApi}${path.startsWith('/') ? path : `/${path}`}`;
}

export async function apiRequest(url, options = {}) {
    const headers = new Headers(options.headers || {});
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    if (csrf) headers.set('X-CSRF-TOKEN', csrf);

    const isFormData = options.body instanceof FormData;
    if (options.body && !isFormData && !headers.has('Content-Type')) {
        headers.set('Content-Type', 'application/json');
    }

    const response = await fetch(url, {
        ...options,
        headers,
        credentials: 'same-origin',
    });

    const contentType = response.headers.get('content-type') || '';
    if (!contentType.includes('application/json')) {
        throw new Error(response.status === 401 || response.redirected
            ? 'Sesi Anda berakhir. Silakan masuk kembali.'
            : 'Server mengirim respons yang tidak dapat dibaca.');
    }

    const body = await response.json();
    if (!response.ok) {
        const messages = Object.values(body.errors || {}).flat().filter((message) => typeof message === 'string');
        const candidate = messages[0] || body.message;
        const message = typeof candidate === 'string' && !/sqlstate|sql error|exception|stack trace/i.test(candidate)
            ? candidate
            : 'Permintaan belum dapat diproses. Periksa input atau coba kembali.';
        throw new Error(message);
    }

    return body;
}

export async function fetchAllPages(url, params = {}) {
    const results = [];
    let page = 1;
    let lastPage = 1;

    do {
        const query = new URLSearchParams({ ...params, page: String(page) });
        const body = await apiRequest(`${url}${url.includes('?') ? '&' : '?'}${query}`);
        const rows = Array.isArray(body.data) ? body.data : [];
        results.push(...rows);
        lastPage = Number(body.last_page || body.meta?.last_page || page);
        page += 1;
    } while (page <= lastPage);

    return results;
}

export function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[character]);
}

export function showMessage(element, message, visible = true) {
    if (!element) return;
    element.textContent = message;
    element.classList.toggle('hidden', !visible);
}

export function formatDate(value, options = {}) {
    if (!value) return '—';
    const parsed = new Date(value);
    if (Number.isNaN(parsed.getTime())) return String(value);
    return new Intl.DateTimeFormat('id-ID', options).format(parsed);
}

const badgeStyles = {
    pending: 'bg-amber-50 text-amber-800 ring-amber-200',
    active: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    inactive: 'bg-slate-100 text-slate-700 ring-slate-200',
    verified: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    rejected: 'bg-red-50 text-red-800 ring-red-200',
    open: 'bg-blue-50 text-blue-800 ring-blue-200',
    resolved: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    assigned: 'bg-sky-50 text-sky-800 ring-sky-200',
    in_progress: 'bg-amber-50 text-amber-800 ring-amber-200',
    completed: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    planned: 'bg-slate-100 text-slate-700 ring-slate-200',
    cancelled: 'bg-red-50 text-red-800 ring-red-200',
    baik: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    sedang: 'bg-yellow-50 text-yellow-800 ring-yellow-200',
    rusak_ringan: 'bg-orange-50 text-orange-800 ring-orange-200',
    rusak_berat: 'bg-red-50 text-red-800 ring-red-200',
};

const badgeLabels = {
    pending: 'Menunggu',
    active: 'Aktif',
    inactive: 'Nonaktif',
    verified: 'Terverifikasi',
    rejected: 'Ditolak',
    open: 'Terbuka',
    resolved: 'Selesai',
    assigned: 'Ditugaskan',
    in_progress: 'Berjalan',
    completed: 'Selesai',
    planned: 'Direncanakan',
    cancelled: 'Dibatalkan',
    baik: 'Baik',
    sedang: 'Sedang',
    rusak_ringan: 'Rusak Ringan',
    rusak_berat: 'Rusak Berat',
};

export function statusBadge(value) {
    const status = String(value || '').toLowerCase();
    const style = badgeStyles[status] || 'bg-slate-100 text-slate-700 ring-slate-200';
    const label = badgeLabels[status] || (status ? status.replaceAll('_', ' ') : '—');
    return `<span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset ${style}">${escapeHtml(label)}</span>`;
}

export function openDialog(dialog) {
    if (dialog && !dialog.open) dialog.showModal();
}

export function confirmAction({ title = 'Konfirmasi tindakan', message, acceptLabel = 'Konfirmasi' }) {
    const dialog = document.getElementById('admin-confirm-dialog');
    if (!dialog) return Promise.resolve(false);

    document.getElementById('admin-confirm-title').textContent = title;
    document.getElementById('admin-confirm-message').textContent = message;
    const acceptButton = dialog.querySelector('[data-confirm-accept]');
    acceptButton.textContent = acceptLabel;
    dialog.returnValue = '';

    return new Promise((resolve) => {
        const handleClose = () => {
            dialog.removeEventListener('close', handleClose);
            resolve(dialog.returnValue === 'accept');
        };
        dialog.addEventListener('close', handleClose);
        dialog.showModal();
    });
}

export function requestNote({ title, message, required = false }) {
    const dialog = document.getElementById('admin-note-dialog');
    if (!dialog) return Promise.resolve(null);
    const textarea = document.getElementById('admin-note-value');
    const error = document.getElementById('admin-note-error');
    document.getElementById('admin-note-title').textContent = title;
    document.getElementById('admin-note-message').textContent = message;
    textarea.value = '';
    error.classList.add('hidden');
    dialog.returnValue = '';

    return new Promise((resolve) => {
        const handleClose = () => {
            dialog.removeEventListener('close', handleClose);
            resolve(dialog.returnValue === 'accept' ? textarea.value.trim() : null);
        };
        dialog.addEventListener('close', handleClose);
        dialog.showModal();
        textarea.focus();
        dialog.dataset.required = required ? 'true' : 'false';
    });
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-close-dialog]');
    if (!button) return;
    document.getElementById(button.dataset.closeDialog)?.close();
});

document.addEventListener('click', (event) => {
    const cancel = event.target.closest('[data-confirm-cancel]');
    const accept = event.target.closest('[data-confirm-accept]');
    if (cancel) document.getElementById('admin-confirm-dialog')?.close('cancel');
    if (accept) document.getElementById('admin-confirm-dialog')?.close('accept');

    const noteCancel = event.target.closest('[data-note-cancel]');
    const noteAccept = event.target.closest('[data-note-accept]');
    const noteDialog = document.getElementById('admin-note-dialog');
    if (noteCancel) noteDialog?.close('cancel');
    if (noteAccept && noteDialog) {
        const textarea = document.getElementById('admin-note-value');
        const error = document.getElementById('admin-note-error');
        if (noteDialog.dataset.required === 'true' && !textarea.value.trim()) {
            error.textContent = 'Catatan wajib diisi untuk penolakan.';
            error.classList.remove('hidden');
            textarea.focus();
            return;
        }
        noteDialog.close('accept');
    }
});
