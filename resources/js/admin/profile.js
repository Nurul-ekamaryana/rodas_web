import { apiRequest, escapeHtml, showMessage } from './api.js';

async function loadProfile() {
    try {
        const response = await apiRequest(document.body.dataset.profileApi);
        const user = response.user || {};
        const fields = [
            ['Nama', user.nama],
            ['Username', user.username],
            ['Email', user.email],
            ['Nomor telepon', user.notlp],
            ['Alamat', user.alamat],
            ['Role', user.role?.nama_jabatan || 'Admin'],
        ];
        document.getElementById('profile-content').innerHTML = fields.map(([label, value]) => `
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">${escapeHtml(label)}</p>
                <p class="mt-1.5 break-words text-sm font-medium text-slate-900">${escapeHtml(value || 'Belum diisi')}</p>
            </div>`).join('');
    } catch (error) {
        showMessage(document.getElementById('profile-error'), error.message);
        document.getElementById('profile-content').innerHTML = '';
        console.error(error);
    }
}

loadProfile();
