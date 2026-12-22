/**
 * Editor Peta Spasial Admin (Leaflet 1.9.4 + Leaflet-Geoman Free + GeoJSON CRUD)
 * TPScoredinates - Banjarmasin, Kalimantan Selatan
 */

document.addEventListener('DOMContentLoaded', () => {
  const mapEl = document.getElementById('mapAdmin');
  if (!mapEl) return;

  const utils = window.TPScoredinatesMap;
  if (!utils) return;

  const csrfToken = mapEl.dataset.csrf || '';
  const isReadOnly = mapEl.dataset.readonly === '1';

  const map = L.map('mapAdmin', {
    center: utils.BANJARMASIN_CENTER,
    zoom: utils.BANJARMASIN_ZOOM,
    zoomControl: true
  });

  utils.createOsmBasemap().addTo(map);

  const editableGroup = L.featureGroup().addTo(map);
  const layerById = new Map();
  let allObjects = [];
  let pendingNewLayer = null;
  let suppressRemoveConfirm = false;

  // Konfigurasi Leaflet-Geoman Free Toolbar (nonaktif pada mode Read-Only)
  if (!isReadOnly && map.pm) {
    map.pm.setLang('id');
    map.pm.addControls({
      position: 'topleft',
      drawMarker: true,
      drawCircle: true,
      drawPolygon: true,
      drawPolyline: false,
      drawRectangle: false,
      drawCircleMarker: false,
      drawText: false,
      editMode: true,
      dragMode: true,
      cutPolygon: true,
      removalMode: true,
      rotateMode: false
    });

    map.pm.setGlobalOptions({
      snappable: true,
      snapDistance: 15,
      allowSelfIntersection: false
    });
  }

  // Elemen DOM Modal & Form
  const modalEl = document.getElementById('objekModal');
  const objekModal = new bootstrap.Modal(modalEl);
  const objekForm = document.getElementById('objekForm');
  const modalTitle = document.getElementById('objekModalLabel');
  const modalGeometriBadge = document.getElementById('modalGeometriBadge');
  const btnSaveObjek = document.getElementById('btnSaveObjek');

  const inputId = document.getElementById('objek_id');
  const inputTipe = document.getElementById('objek_tipe_geometri');
  const inputNama = document.getElementById('objek_nama');
  const inputKategori = document.getElementById('objek_kategori');
  const inputKecamatan = document.getElementById('objek_kecamatan');
  const inputAlamat = document.getElementById('objek_alamat');
  const inputLat = document.getElementById('objek_lat');
  const inputLng = document.getElementById('objek_lng');
  const inputRadius = document.getElementById('objek_radius');
  const inputPolyJson = document.getElementById('objek_koordinat_json');
  const inputKeterangan = document.getElementById('objek_keterangan');

  const groupLat = document.getElementById('groupLatLngLat');
  const groupLng = document.getElementById('groupLatLngLng');
  const groupRadius = document.getElementById('groupRadius');
  const groupPoly = document.getElementById('groupPolygonJson');

  const listContainer = document.getElementById('adminObjectList');
  const countBadge = document.getElementById('adminMapCount');
  const searchInput = document.getElementById('adminMapSearch');

  function toggleGeometryInputs(tipe) {
    inputTipe.value = tipe;
    modalGeometriBadge.textContent = tipe.toUpperCase();

    if (tipe === 'marker') {
      groupLat.classList.remove('d-none');
      groupLng.classList.remove('d-none');
      groupRadius.classList.add('d-none');
      groupPoly.classList.add('d-none');
      inputLat.required = true;
      inputLng.required = true;
      inputRadius.required = false;
      inputPolyJson.required = false;
    } else if (tipe === 'circle') {
      groupLat.classList.remove('d-none');
      groupLng.classList.remove('d-none');
      groupRadius.classList.remove('d-none');
      groupPoly.classList.add('d-none');
      inputLat.required = true;
      inputLng.required = true;
      inputRadius.required = true;
      inputPolyJson.required = false;
    } else if (tipe === 'polygon') {
      groupLat.classList.add('d-none');
      groupLng.classList.add('d-none');
      groupRadius.classList.add('d-none');
      groupPoly.classList.remove('d-none');
      inputLat.required = false;
      inputLng.required = false;
      inputRadius.required = false;
      inputPolyJson.required = true;
    }
  }

  function preselectCategoryByType(tipe) {
    const options = Array.from(inputKategori.options);
    const match = options.find(opt => opt.dataset.defaultType === tipe);
    if (match) {
      inputKategori.value = match.value;
    }
  }

  function openCreateModal(tipe, geoPayload) {
    objekForm.reset();
    inputId.value = '';
    modalTitle.textContent = 'Tambah Lokasi';
    toggleGeometryInputs(tipe);
    preselectCategoryByType(tipe);

    if (tipe === 'marker') {
      inputLat.value = geoPayload.latitude;
      inputLng.value = geoPayload.longitude;
    } else if (tipe === 'circle') {
      inputLat.value = geoPayload.latitude;
      inputLng.value = geoPayload.longitude;
      inputRadius.value = Math.max(10, Math.round(geoPayload.radius_meter || 300));
    } else if (tipe === 'polygon') {
      inputPolyJson.value = JSON.stringify(geoPayload.koordinat);
    }

    objekModal.show();
    setTimeout(() => inputNama.focus(), 200);
  }

  function openEditModal(obj) {
    pendingNewLayer = null;
    objekForm.reset();
    inputId.value = obj.id;
    modalTitle.textContent = 'Edit Lokasi #' + obj.id;
    toggleGeometryInputs(obj.tipe_geometri);

    inputNama.value = obj.nama_objek || '';
    inputKategori.value = obj.kategori_id || '';
    if (inputKecamatan) inputKecamatan.value = obj.kecamatan || 'Kota Banjarmasin';
    inputAlamat.value = obj.alamat || '';
    inputKeterangan.value = obj.keterangan || '';

    if (obj.tipe_geometri === 'marker') {
      inputLat.value = obj.latitude !== null ? obj.latitude : '';
      inputLng.value = obj.longitude !== null ? obj.longitude : '';
    } else if (obj.tipe_geometri === 'circle') {
      inputLat.value = obj.latitude !== null ? obj.latitude : '';
      inputLng.value = obj.longitude !== null ? obj.longitude : '';
      inputRadius.value = obj.radius_meter !== null ? Math.round(obj.radius_meter) : 300;
    } else if (obj.tipe_geometri === 'polygon') {
      inputPolyJson.value = obj.koordinat_json || JSON.stringify(obj.koordinat || []);
    }

    objekModal.show();
  }

  modalEl.addEventListener('hidden.bs.modal', () => {
    if (pendingNewLayer) {
      suppressRemoveConfirm = true;
      map.removeLayer(pendingNewLayer);
      suppressRemoveConfirm = false;
      pendingNewLayer = null;
    }
  });

  async function persistGeometryUpdate(layer) {
    const obj = layer.tpsData;
    if (!obj || !obj.id) return;

    const payload = {
      id: obj.id,
      geometry_only: true
    };

    if (obj.tipe_geometri === 'marker') {
      const ll = layer.getLatLng();
      payload.latitude = Number(ll.lat.toFixed(8));
      payload.longitude = Number(ll.lng.toFixed(8));
    } else if (obj.tipe_geometri === 'circle') {
      const ll = layer.getLatLng();
      payload.latitude = Number(ll.lat.toFixed(8));
      payload.longitude = Number(ll.lng.toFixed(8));
      payload.radius_meter = Number(layer.getRadius().toFixed(2));
    } else if (obj.tipe_geometri === 'polygon') {
      const coords = utils.extractPolygonCoordinates(layer);
      if (!coords) {
        utils.showToast('Koordinat Polygon tidak valid.', 'danger');
        return;
      }
      payload.koordinat_json = JSON.stringify(coords);
    }

    try {
      const res = await fetch('../api/objek-update.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify(payload)
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        throw new Error(json.message || 'Gagal menyimpan perubahan geometri.');
      }

      const updated = json.data && json.data.geojson
        ? utils.featureToObject(json.data.geojson)
        : json.data;
      layer.tpsData = updated;
      layer.setPopupContent(utils.buildPopupHtml(updated, { isAdmin: true }));

      const idx = allObjects.findIndex(item => Number(item.id) === Number(updated.id));
      if (idx !== -1) {
        allObjects[idx] = updated;
      }
      renderSidebarList();
      utils.showToast(`Koordinat "${updated.nama_objek}" berhasil diperbarui.`, 'success');
    } catch (err) {
      console.error(err);
      utils.showToast(err.message || 'Gagal memperbarui geometri.', 'danger');
      loadSpatialData();
    }
  }

  async function deleteObjectById(id, fromRemovalMode = false) {
    const obj = allObjects.find(item => Number(item.id) === Number(id));
    const label = obj ? obj.nama_objek : `#${id}`;

    if (!confirm(`Hapus lokasi "${label}" secara permanen?`)) {
      if (fromRemovalMode) {
        loadSpatialData();
      }
      return;
    }

    try {
      const res = await fetch('../api/objek-delete.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({ id: Number(id) })
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        throw new Error(json.message || 'Gagal menghapus lokasi.');
      }

      const existingLayer = layerById.get(Number(id));
      if (existingLayer) {
        suppressRemoveConfirm = true;
        editableGroup.removeLayer(existingLayer);
        map.removeLayer(existingLayer);
        suppressRemoveConfirm = false;
        layerById.delete(Number(id));
      }

      allObjects = allObjects.filter(item => Number(item.id) !== Number(id));
      renderSidebarList();
      utils.showToast(json.message || 'Lokasi berhasil dihapus.', 'success');
    } catch (err) {
      console.error(err);
      utils.showToast(err.message || 'Gagal menghapus lokasi.', 'danger');
      loadSpatialData();
    }
  }

  function attachLayerEvents(layer) {
    let editTimer = null;

    const schedulePersist = () => {
      clearTimeout(editTimer);
      editTimer = setTimeout(() => persistGeometryUpdate(layer), 350);
    };

    layer.on('pm:edit', schedulePersist);
    layer.on('pm:dragend', () => persistGeometryUpdate(layer));

    layer.on('popupopen', (e) => {
      utils.refreshIcons();
      const popupEl = e.popup.getElement();
      if (!popupEl) return;

      const btnEdit = popupEl.querySelector('.js-popup-edit');
      const btnDel = popupEl.querySelector('.js-popup-delete');

      if (btnEdit) {
        btnEdit.addEventListener('click', () => {
          layer.closePopup();
          openEditModal(layer.tpsData);
        });
      }
      if (btnDel) {
        btnDel.addEventListener('click', () => {
          layer.closePopup();
          deleteObjectById(layer.tpsData.id, false);
        });
      }
    });
  }

  function addSavedObjectToMap(obj) {
    const oldLayer = layerById.get(Number(obj.id));
    if (oldLayer) {
      suppressRemoveConfirm = true;
      editableGroup.removeLayer(oldLayer);
      suppressRemoveConfirm = false;
      layerById.delete(Number(obj.id));
    }

    const layer = utils.createLayerFromObject(obj, { isAdmin: !isReadOnly });
    if (!layer) return null;

    if (!isReadOnly) {
      attachLayerEvents(layer);
    }
    editableGroup.addLayer(layer);
    layerById.set(Number(obj.id), layer);
    return layer;
  }

  function focusLayer(id) {
    const layer = layerById.get(Number(id));
    if (!layer) return;

    if (typeof layer.getLatLng === 'function') {
      map.setView(layer.getLatLng(), 16, { animate: true });
      layer.openPopup();
    } else if (typeof layer.getBounds === 'function') {
      map.fitBounds(layer.getBounds(), { padding: [50, 50], maxZoom: 16 });
      layer.openPopup();
    }
  }

  function renderSidebarList() {
    if (!listContainer) return;
    const q = (searchInput ? searchInput.value : '').trim().toLowerCase();

    const filtered = allObjects.filter(obj => {
      if (!q) return true;
      return `${obj.nama_objek || ''} ${obj.alamat || ''} ${obj.kecamatan || ''} ${obj.nama_kategori || ''}`.toLowerCase().includes(q);
    });

    if (countBadge) {
      countBadge.textContent = String(allObjects.length);
    }

    if (filtered.length === 0) {
      listContainer.innerHTML = '<div class="text-center text-tps-muted small py-4">Tidak ada lokasi ditemukan.</div>';
      return;
    }

    listContainer.innerHTML = filtered.map(obj => {
      const iconGeo =
        obj.tipe_geometri === 'circle' ? 'circle-dot' :
        obj.tipe_geometri === 'polygon' ? 'pentagon' : 'map-pin';
      const coordLabel = (obj.latitude !== null && obj.longitude !== null)
        ? `${Number(obj.latitude).toFixed(4)}, ${Number(obj.longitude).toFixed(4)}`
        : '';

      return `
        <div class="tps-inspector-item">
          <div class="d-flex align-items-start justify-content-between gap-2">
            <div class="overflow-hidden">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="color-dot" style="background:${utils.escapeHtml(obj.warna_hex || '#2855D9')};"></span>
                <span class="small fw-semibold text-truncate" title="${utils.escapeHtml(obj.nama_objek)}">${utils.escapeHtml(obj.nama_objek)}</span>
              </div>
              <div class="text-tps-muted d-flex align-items-center gap-1" style="font-size:11.5px;">
                <i data-lucide="${iconGeo}" style="width:12px;height:12px;" aria-hidden="true"></i>
                <span class="text-truncate">${utils.escapeHtml(obj.nama_kategori)}</span>
              </div>
              ${coordLabel ? `<div class="tps-coord mt-1">${utils.escapeHtml(coordLabel)}</div>` : ''}
            </div>
            <div class="d-flex flex-column gap-1 flex-shrink-0">
              <button type="button" class="btn btn-tps-outline btn-tps-icon js-list-focus" style="width:28px;height:28px;" data-id="${obj.id}" title="Fokus di Peta">
                <i data-lucide="crosshair" style="width:13px;height:13px;" aria-hidden="true"></i>
              </button>
              ${isReadOnly ? '' : `
              <button type="button" class="btn btn-tps-info btn-tps-icon js-list-edit" style="width:28px;height:28px;" data-id="${obj.id}" title="Edit">
                <i data-lucide="pencil" style="width:13px;height:13px;" aria-hidden="true"></i>
              </button>
              <button type="button" class="btn btn-tps-danger btn-tps-icon js-list-delete" style="width:28px;height:28px;" data-id="${obj.id}" title="Hapus">
                <i data-lucide="trash-2" style="width:13px;height:13px;" aria-hidden="true"></i>
              </button>
              `}
            </div>
          </div>
        </div>
      `;
    }).join('');

    utils.refreshIcons();

    listContainer.querySelectorAll('.js-list-focus').forEach(btn => {
      btn.addEventListener('click', () => focusLayer(btn.dataset.id));
    });
    listContainer.querySelectorAll('.js-list-edit').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = allObjects.find(item => Number(item.id) === Number(btn.dataset.id));
        if (target) openEditModal(target);
      });
    });
    listContainer.querySelectorAll('.js-list-delete').forEach(btn => {
      btn.addEventListener('click', () => deleteObjectById(btn.dataset.id, false));
    });
  }

  map.on('pm:create', (e) => {
    const shape = e.shape;
    const layer = e.layer;
    pendingNewLayer = layer;

    if (shape === 'Marker') {
      const ll = layer.getLatLng();
      openCreateModal('marker', {
        latitude: Number(ll.lat.toFixed(8)),
        longitude: Number(ll.lng.toFixed(8))
      });
    } else if (shape === 'Circle') {
      const ll = layer.getLatLng();
      const radius = layer.getRadius();
      openCreateModal('circle', {
        latitude: Number(ll.lat.toFixed(8)),
        longitude: Number(ll.lng.toFixed(8)),
        radius_meter: Number(radius.toFixed(2))
      });
    } else if (shape === 'Polygon') {
      const coords = utils.extractPolygonCoordinates(layer);
      if (!coords) {
        utils.showToast('Polygon harus memiliki minimal 3 titik.', 'warning');
        map.removeLayer(layer);
        pendingNewLayer = null;
        return;
      }
      openCreateModal('polygon', { koordinat: coords });
    }
  });

  map.on('pm:remove', (e) => {
    if (suppressRemoveConfirm) return;
    const layer = e.layer;
    if (layer && layer.tpsData && layer.tpsData.id) {
      deleteObjectById(layer.tpsData.id, true);
    }
  });

  map.on('pm:cut', (e) => {
    const orig = e.originalLayer;
    const cutLayer = e.layer;
    if (orig && orig.tpsData && cutLayer) {
      const data = orig.tpsData;
      cutLayer.tpsData = data;
      cutLayer.bindPopup(utils.buildPopupHtml(data, { isAdmin: true }));
      attachLayerEvents(cutLayer);
      editableGroup.addLayer(cutLayer);
      layerById.set(Number(data.id), cutLayer);
      persistGeometryUpdate(cutLayer);
    }
  });

  objekForm.addEventListener('submit', async (e) => {
    e.preventDefault();

    const idVal = inputId.value.trim();
    const isEdit = idVal !== '';
    const tipe = inputTipe.value;

    const payload = {
      nama_objek: inputNama.value.trim(),
      kategori_id: Number(inputKategori.value),
      kecamatan: inputKecamatan ? inputKecamatan.value : 'Kota Banjarmasin',
      alamat: inputAlamat.value.trim(),
      keterangan: inputKeterangan.value.trim(),
      tipe_geometri: tipe
    };

    if (isEdit) {
      payload.id = Number(idVal);
    }

    if (tipe === 'marker') {
      payload.latitude = inputLat.value;
      payload.longitude = inputLng.value;
    } else if (tipe === 'circle') {
      payload.latitude = inputLat.value;
      payload.longitude = inputLng.value;
      payload.radius_meter = inputRadius.value;
    } else if (tipe === 'polygon') {
      payload.koordinat_json = inputPolyJson.value.trim();
    }

    if (!payload.nama_objek || !payload.kategori_id) {
      utils.showToast('Harap lengkapi Nama Lokasi dan Kategori.', 'warning');
      return;
    }

    btnSaveObjek.disabled = true;
    btnSaveObjek.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';

    try {
      const endpoint = isEdit ? '../api/objek-update.php' : '../api/objek-create.php';
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify(payload)
      });
      const json = await res.json();

      if (!res.ok || !json.success) {
        throw new Error(json.message || 'Gagal menyimpan data.');
      }

      const saved = json.data && json.data.geojson
        ? utils.featureToObject(json.data.geojson)
        : json.data;

      if (pendingNewLayer) {
        suppressRemoveConfirm = true;
        map.removeLayer(pendingNewLayer);
        suppressRemoveConfirm = false;
        pendingNewLayer = null;
      }

      if (isEdit) {
        const idx = allObjects.findIndex(item => Number(item.id) === Number(saved.id));
        if (idx !== -1) allObjects[idx] = saved;
      } else {
        allObjects.unshift(saved);
      }

      const newLayer = addSavedObjectToMap(saved);
      renderSidebarList();
      objekModal.hide();

      if (newLayer) {
        newLayer.openPopup();
      }
      utils.showToast(json.message || 'Data berhasil disimpan.', 'success');
    } catch (err) {
      console.error(err);
      utils.showToast(err.message || 'Terjadi kesalahan saat menyimpan data.', 'danger');
    } finally {
      btnSaveObjek.disabled = false;
      btnSaveObjek.innerHTML = '<i data-lucide="check" class="icon-sm" aria-hidden="true"></i><span>Simpan</span>';
      utils.refreshIcons();
    }
  });

  async function loadSpatialData() {
    try {
      const res = await fetch('../api/objek-list.php?format=geojson');
      const geojson = await res.json();
      if (!res.ok || geojson.type !== 'FeatureCollection') {
        throw new Error(geojson.message || 'Gagal memuat data GeoJSON.');
      }

      suppressRemoveConfirm = true;
      editableGroup.clearLayers();
      layerById.clear();
      suppressRemoveConfirm = false;

      const features = Array.isArray(geojson.features) ? geojson.features : [];
      allObjects = features
        .map(f => utils.featureToObject(f))
        .filter(Boolean);

      allObjects.forEach(obj => addSavedObjectToMap(obj));
      renderSidebarList();

      const params = new URLSearchParams(window.location.search);
      const focusId = params.get('focus');
      if (focusId) {
        setTimeout(() => focusLayer(focusId), 250);
      }
    } catch (err) {
      console.error(err);
      utils.showToast(err.message || 'Gagal memuat data peta.', 'danger');
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', renderSidebarList);
  }

  const btnResetView = document.getElementById('btnAdminResetView');
  if (btnResetView) {
    btnResetView.addEventListener('click', () => {
      map.setView(utils.BANJARMASIN_CENTER, utils.BANJARMASIN_ZOOM, { animate: true });
    });
  }

  const btnReload = document.getElementById('btnReloadMapData');
  if (btnReload) {
    btnReload.addEventListener('click', () => {
      loadSpatialData();
      utils.showToast('Data GeoJSON dimuat ulang.', 'info');
    });
  }

  loadSpatialData();
});
