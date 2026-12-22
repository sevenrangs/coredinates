/**
 * Peta Interaktif Publik (Read-Only, GeoJSON FeatureCollection)
 * TPScoredinates - Banjarmasin, Kalimantan Selatan
 */

document.addEventListener('DOMContentLoaded', () => {
  const mapEl = document.getElementById('mapPublic');
  if (!mapEl) return;

  const utils = window.TPScoredinatesMap;
  if (!utils) return;

  const map = L.map('mapPublic', {
    center: utils.BANJARMASIN_CENTER,
    zoom: utils.BANJARMASIN_ZOOM,
    zoomControl: true
  });

  const osmLayer = utils.createOsmBasemap().addTo(map);

  const markerGroup = L.layerGroup().addTo(map);
  const circleGroup = L.layerGroup().addTo(map);
  const polygonGroup = L.layerGroup().addTo(map);

  L.control.layers(
    { 'OpenStreetMap': osmLayer },
    {
      'Marker (Point)': markerGroup,
      'Circle (Radius)': circleGroup,
      'Polygon (Area)': polygonGroup
    },
    { collapsed: window.innerWidth < 768 }
  ).addTo(map);

  let allFeatures = [];
  const layerById = new Map();

  const filterKategori = document.getElementById('filterKategori');
  const filterGeometri = document.getElementById('filterGeometri');
  const filterSearch = document.getElementById('filterSearch');
  const btnResetFilter = document.getElementById('btnResetFilter');
  const btnResetView = document.getElementById('btnResetView');
  const mapResultCount = document.getElementById('mapResultCount');

  function renderLayers(features) {
    markerGroup.clearLayers();
    circleGroup.clearLayers();
    polygonGroup.clearLayers();
    layerById.clear();

    features.forEach(feature => {
      const layer = utils.createLayerFromObject(feature, { isAdmin: false });
      if (!layer || !layer.tpsData) return;

      const obj = layer.tpsData;
      if (obj.tipe_geometri === 'marker') {
        markerGroup.addLayer(layer);
      } else if (obj.tipe_geometri === 'circle') {
        circleGroup.addLayer(layer);
      } else if (obj.tipe_geometri === 'polygon') {
        polygonGroup.addLayer(layer);
      }

      layerById.set(Number(obj.id), layer);
    });

    if (mapResultCount) {
      mapResultCount.textContent = `${features.length} lokasi ditampilkan`;
    }
  }

  function applyFilters() {
    const katVal = filterKategori ? filterKategori.value : '';
    const geoVal = filterGeometri ? filterGeometri.value : '';
    const searchVal = filterSearch ? filterSearch.value.trim().toLowerCase() : '';

    const filtered = allFeatures.filter(feature => {
      const props = feature.properties || {};
      if (katVal && String(props.kategori_id) !== String(katVal)) return false;
      if (geoVal && props.tipe_geometri !== geoVal) return false;
      if (searchVal) {
        const hay = `${props.nama_objek || ''} ${props.alamat || ''} ${props.kecamatan || ''} ${props.keterangan || ''} ${props.nama_kategori || ''}`.toLowerCase();
        if (!hay.includes(searchVal)) return false;
      }
      return true;
    });

    renderLayers(filtered);
  }

  function focusObjectById(targetId) {
    const layer = layerById.get(Number(targetId));
    if (!layer) return;

    if (typeof layer.getLatLng === 'function') {
      map.setView(layer.getLatLng(), 16, { animate: true });
      layer.openPopup();
    } else if (typeof layer.getBounds === 'function') {
      map.fitBounds(layer.getBounds(), { padding: [50, 50], maxZoom: 16 });
      layer.openPopup();
    }
  }

  async function loadSpatialData() {
    try {
      const res = await fetch('api/objek-list.php?format=geojson');
      const geojson = await res.json();
      if (!res.ok || geojson.type !== 'FeatureCollection') {
        throw new Error(geojson.message || 'Gagal memuat data GeoJSON.');
      }

      allFeatures = Array.isArray(geojson.features) ? geojson.features : [];
      applyFilters();

      const params = new URLSearchParams(window.location.search);
      const focusId = params.get('focus');
      if (focusId) {
        setTimeout(() => focusObjectById(focusId), 250);
      }
    } catch (err) {
      console.error(err);
      utils.showToast(err.message || 'Gagal memuat lokasi peta dari server.', 'danger');
    }
  }

  if (filterKategori) filterKategori.addEventListener('change', applyFilters);
  if (filterGeometri) filterGeometri.addEventListener('change', applyFilters);
  if (filterSearch) filterSearch.addEventListener('input', applyFilters);

  if (btnResetFilter) {
    btnResetFilter.addEventListener('click', () => {
      if (filterKategori) filterKategori.value = '';
      if (filterGeometri) filterGeometri.value = '';
      if (filterSearch) filterSearch.value = '';
      applyFilters();
    });
  }

  if (btnResetView) {
    btnResetView.addEventListener('click', () => {
      map.setView(utils.BANJARMASIN_CENTER, utils.BANJARMASIN_ZOOM, { animate: true });
    });
  }

  loadSpatialData();
});
