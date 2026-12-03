const mapElement = document.getElementById('landing-road-map');
const mapError = document.getElementById('landing-map-error');

async function loadRoadMap() {
    if (!mapElement || !window.L) {
        if (mapError) {
            mapError.textContent = 'Peta tidak dapat dimuat saat ini.';
            mapError.classList.remove('hidden');
        }
        return;
    }

    const map = window.L.map(mapElement, {
        scrollWheelZoom: false,
        zoomControl: true,
    });

    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    try {
        const response = await fetch(mapElement.dataset.geojsonUrl, {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Data jaringan jalan tidak dapat diakses.');

        const geojson = await response.json();
        const features = Array.isArray(geojson.features) ? geojson.features : [];
        const roads = window.L.geoJSON(geojson, {
            style: {
                color: '#1d4ed8',
                opacity: 0.78,
                weight: 2,
            },
            onEachFeature: (feature, layer) => {
                const properties = feature.properties || {};
                const roadNumber = properties.NO_RUAS_1 || feature.id;
                const roadName = properties.NM_RUAS_1 || '';
                const label = [roadNumber, roadName].filter(Boolean).join(' · ');
                if (label) {
                    const tooltip = document.createElement('span');
                    tooltip.textContent = label;
                    layer.bindTooltip(tooltip);
                }
            },
        }).addTo(map);

        const bounds = roads.getBounds();
        if (bounds.isValid()) {
            map.fitBounds(bounds, { padding: [20, 20], maxZoom: 12 });
        } else {
            map.setView([-6.5, 107.75], 9);
        }

        const count = document.getElementById('landing-geojson-count');
        if (count) count.textContent = new Intl.NumberFormat('id-ID').format(features.length);
        window.setTimeout(() => map.invalidateSize(), 100);
    } catch (error) {
        if (mapError) {
            mapError.textContent = error.message || 'Peta tidak dapat dimuat saat ini.';
            mapError.classList.remove('hidden');
        }
    }
}

loadRoadMap();
