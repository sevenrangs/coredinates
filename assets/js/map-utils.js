/**
 * Utilitas Peta Bersama (Publik & Admin) - TPScoredinates
 * Leaflet.js 1.9.4 + OpenStreetMap + GeoJSON (Marker, Circle, Polygon)
 */

(function (window) {
  'use strict';

  const BANJARMASIN_CENTER = [-3.3194, 114.5908];
  const BANJARMASIN_ZOOM = 13;

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function refreshIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  function showToast(message, type = 'success') {
    const container = document.getElementById('globalToastContainer');
    if (!container || typeof bootstrap === 'undefined') {
      alert(message);
      return;
    }

    const themeMap = {
      success: { style: 'background:#F5D547;color:#171717;', closeClass: '' },
      danger:  { style: 'background:#DC2626;color:#FFFFFF;', closeClass: 'btn-close-white' },
      warning: { style: 'background:#F5D547;color:#171717;', closeClass: '' },
      info:    { style: 'background:#2855D9;color:#FFFFFF;', closeClass: 'btn-close-white' }
    };
    const theme = themeMap[type] || { style: 'background:#171717;color:#FFFFFF;', closeClass: 'btn-close-white' };

    const el = document.createElement('div');
    el.className = 'toast align-items-center tps-toast';
    el.setAttribute('style', theme.style);
    el.setAttribute('role', 'alert');
    el.setAttribute('aria-live', 'assertive');
    el.setAttribute('aria-atomic', 'true');
    el.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${escapeHtml(message)}</div>
        <button type="button" class="btn-close ${theme.closeClass} me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
      </div>
    `;
    container.appendChild(el);
    const toast = new bootstrap.Toast(el, { delay: 3600 });
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  }

  /**
   * Membuat pin SVG neo-brutalist berkontras tinggi sesuai warna kategori.
   */
  function createMarkerIcon(hexColor) {
    const color = /^#[0-9A-Fa-f]{6}$/.test(hexColor || '') ? hexColor : '#F5D547';

    const svg = `
      <svg xmlns="http://www.w3.org/2000/svg" width="32" height="42" viewBox="0 0 32 42">
        <path d="M16 2C8.82 2 3 7.82 3 15c0 9.6 11.75 21.85 12.35 22.48a.9.9 0 0 0 1.3 0C17.25 36.85 29 24.6 29 15 29 7.82 23.18 2 16 2z"
              fill="${color}" stroke="#171717" stroke-width="2.6" stroke-linejoin="miter"/>
        <rect x="11.5" y="10.5" width="9" height="9" fill="#FFFFFF" stroke="#171717" stroke-width="2"/>
        <rect x="14.5" y="13.5" width="3" height="3" fill="#171717"/>
      </svg>
    `;

    return L.divIcon({
      className: 'custom-marker-pin',
      html: svg,
      iconSize: [32, 42],
      iconAnchor: [16, 40],
      popupAnchor: [0, -35]
    });
  }

  /**
   * Menormalisasi GeoJSON Feature menjadi objek properti siap pakai.
   */
  function featureToObject(feature) {
    if (!feature || feature.type !== 'Feature') return null;
    const props = feature.properties || {};
    const geom = feature.geometry || {};
    let lat = props.latitude !== undefined ? props.latitude : null;
    let lng = props.longitude !== undefined ? props.longitude : null;

    if (geom.type === 'Point' && Array.isArray(geom.coordinates) && geom.coordinates.length >= 2) {
      lng = Number(geom.coordinates[0]);
      lat = Number(geom.coordinates[1]);
    }

    return {
      id: Number(props.id || feature.id),
      nama_objek: props.nama_objek || '',
      kategori_id: Number(props.kategori_id || 0),
      nama_kategori: props.nama_kategori || '-',
      warna_hex: props.warna_hex || '#2855D9',
      kecamatan: props.kecamatan || 'Kota Banjarmasin',
      alamat: props.alamat || '',
      keterangan: props.keterangan || '',
      tipe_geometri: props.tipe_geometri || (geom.type === 'Polygon' ? 'polygon' : 'marker'),
      latitude: lat !== null ? Number(lat) : null,
      longitude: lng !== null ? Number(lng) : null,
      radius_meter: props.radius_meter !== null && props.radius_meter !== undefined ? Number(props.radius_meter) : null,
      koordinat_json: props.koordinat_json || null,
      geometry: geom
    };
  }

  /**
   * Membuat HTML popup neo-brutalist untuk Marker, Circle, dan Polygon.
   */
  function buildPopupHtml(obj, options = {}) {
    const color = obj.warna_hex || '#2855D9';
    const tipeLabel =
      obj.tipe_geometri === 'circle' ? 'Circle (Radius)' :
      obj.tipe_geometri === 'polygon' ? 'Polygon (Area)' : 'Marker (Point)';

    let geoInfo = '';
    if (obj.latitude !== null && obj.longitude !== null) {
      geoInfo += `
        <div class="popup-meta">
          <span class="popup-meta-label">Koordinat</span>
          <span class="popup-meta-value font-monospace">${Number(obj.latitude).toFixed(5)}, ${Number(obj.longitude).toFixed(5)}</span>
        </div>
      `;
    }
    if (obj.tipe_geometri === 'circle' && obj.radius_meter) {
      geoInfo += `
        <div class="popup-meta">
          <span class="popup-meta-label">Radius</span>
          <span class="popup-meta-value tabular-nums">${Math.round(Number(obj.radius_meter)).toLocaleString('id-ID')} meter</span>
        </div>
      `;
    }

    let adminActions = '';
    if (options.isAdmin) {
      adminActions = `
        <div class="d-flex gap-2 mt-3 pt-2" style="border-top:2px solid #171717;">
          <button type="button" class="btn btn-sm btn-tps-secondary flex-fill js-popup-edit" data-id="${obj.id}">
            <i data-lucide="pencil" class="icon-sm" aria-hidden="true"></i>
            <span>Edit</span>
          </button>
          <button type="button" class="btn btn-sm btn-tps-danger js-popup-delete" data-id="${obj.id}" title="Hapus Lokasi">
            <i data-lucide="trash-2" class="icon-sm" aria-hidden="true"></i>
          </button>
        </div>
      `;
    }

    return `
      <div>
        <div class="popup-category">
          <span class="color-dot" style="background:${escapeHtml(color)};"></span>
          <span>${escapeHtml(obj.nama_kategori || '-')}</span>
        </div>
        <div class="popup-title">${escapeHtml(obj.nama_objek)}</div>
        <div class="popup-grid">
          <div class="popup-meta">
            <span class="popup-meta-label">Geometri</span>
            <span class="popup-meta-value">${escapeHtml(tipeLabel)}</span>
          </div>
          ${geoInfo}
          <div class="popup-meta">
            <span class="popup-meta-label">Wilayah</span>
            <span class="popup-meta-value">${escapeHtml(obj.kecamatan || 'Kota Banjarmasin')}</span>
          </div>
          <div class="popup-meta">
            <span class="popup-meta-label">Alamat</span>
            <span class="popup-meta-value">${escapeHtml(obj.alamat || '-')}</span>
          </div>
        </div>
        ${obj.keterangan ? `<div class="popup-desc">${escapeHtml(obj.keterangan)}</div>` : ''}
        ${adminActions}
      </div>
    `;
  }

  /**
   * Membangun Leaflet Layer (L.marker / L.circle / L.polygon) dari GeoJSON Feature atau objek API.
   */
  function createLayerFromObject(input, options = {}) {
    const obj = (input && input.type === 'Feature') ? featureToObject(input) : input;
    if (!obj) return null;

    const color = obj.warna_hex || '#2855D9';
    let layer = null;

    if (obj.tipe_geometri === 'marker') {
      if (obj.latitude === null || obj.longitude === null) return null;
      layer = L.marker([Number(obj.latitude), Number(obj.longitude)], {
        icon: createMarkerIcon(color)
      });
    } else if (obj.tipe_geometri === 'circle') {
      if (obj.latitude === null || obj.longitude === null || !obj.radius_meter) return null;
      layer = L.circle([Number(obj.latitude), Number(obj.longitude)], {
        radius: Number(obj.radius_meter),
        color: color,
        fillColor: color,
        fillOpacity: 0.18,
        weight: 2.5,
        dashArray: '6, 4'
      });
    } else if (obj.tipe_geometri === 'polygon') {
      let latlngs = null;

      if (obj.geometry && obj.geometry.type === 'Polygon' && Array.isArray(obj.geometry.coordinates)) {
        latlngs = L.GeoJSON.coordsToLatLngs(obj.geometry.coordinates, 1);
      } else {
        let coords = obj.koordinat;
        if (!coords && obj.koordinat_json) {
          try {
            coords = JSON.parse(obj.koordinat_json);
          } catch (e) {
            coords = null;
          }
        }
        if (Array.isArray(coords) && coords.length > 0) {
          latlngs = coords;
        }
      }

      if (!latlngs || latlngs.length === 0) return null;
      layer = L.polygon(latlngs, {
        color: color,
        fillColor: color,
        fillOpacity: 0.24,
        weight: 2.5
      });
    }

    if (layer) {
      layer.tpsData = obj;
      layer.bindPopup(buildPopupHtml(obj, options));
      layer.on('popupopen', () => refreshIcons());
    }

    return layer;
  }

  /**
   * Mengonversi hasil layer.getLatLngs() milik Leaflet Polygon menjadi array [[lat, lng], ...]
   */
  function extractPolygonCoordinates(layer) {
    const raw = layer.getLatLngs();
    const rings = [];

    function collectRings(arr) {
      if (!Array.isArray(arr) || arr.length === 0) return;
      if (arr[0] && typeof arr[0].lat === 'number' && typeof arr[0].lng === 'number') {
        const ring = arr.map(pt => [Number(pt.lat.toFixed(7)), Number(pt.lng.toFixed(7))]);
        if (ring.length >= 3) {
          rings.push(ring);
        }
      } else {
        arr.forEach(item => collectRings(item));
      }
    }

    collectRings(raw);
    if (rings.length === 0) return null;
    return rings.length === 1 ? rings[0] : rings;
  }

  /**
   * Membuat basemap OpenStreetMap standar tanpa filter warna.
   */
  function createOsmBasemap() {
    return L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
    });
  }

  window.TPScoredinatesMap = {
    BANJARMASIN_CENTER,
    BANJARMASIN_ZOOM,
    escapeHtml,
    refreshIcons,
    showToast,
    createMarkerIcon,
    featureToObject,
    buildPopupHtml,
    createLayerFromObject,
    extractPolygonCoordinates,
    createOsmBasemap
  };
})(window);
