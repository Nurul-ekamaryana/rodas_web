const openSidebar = () => {
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');

    sidebar?.classList.remove('-translate-x-full');
    backdrop?.classList.remove('hidden');
};

const closeSidebar = () => {
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');

    sidebar?.classList.add('-translate-x-full');
    backdrop?.classList.add('hidden');
};

document.getElementById('sidebar-open')?.addEventListener('click', openSidebar);
document.getElementById('sidebar-close')?.addEventListener('click', closeSidebar);
document.getElementById('sidebar-backdrop')?.addEventListener('click', closeSidebar);
document.getElementById('sidebar-collapse')?.addEventListener('click', () => {
    const sidebar = document.getElementById('admin-sidebar');
    const labels = document.querySelectorAll('.sidebar-label');
    const collapsed = sidebar?.classList.toggle('lg:w-20') ?? false;

    sidebar?.classList.toggle('lg:w-72', !collapsed);
    labels.forEach((label) => label.classList.toggle('hidden', collapsed));
    localStorage.setItem('rodas-sidebar-collapsed', collapsed ? 'true' : 'false');
});

if (localStorage.getItem('rodas-sidebar-collapsed') === 'true' && window.matchMedia('(min-width: 1024px)').matches) {
    document.getElementById('sidebar-collapse')?.click();
}

const adminPage = document.body.dataset.adminPage;
if (adminPage === 'dashboard') import('./admin/dashboard.js');
if (adminPage === 'road-map') import('./admin/road-map.js');
if (adminPage === 'module') import('./admin/module.js');
if (adminPage === 'reports') import('./admin/reports.js');
if (adminPage === 'profile') import('./admin/profile.js');
if (adminPage === 'petugas-monitoring') import('./admin/petugas-monitoring.js');
if (adminPage === 'petugas-detail') import('./admin/petugas-detail.js');
