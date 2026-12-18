(() => {
  const state = {
    module: 'taksiran',
    mode: 'map', // map | add | edit
    draft: null,
    marker: null,
    map: null,
    online: navigator.onLine,
    baseMaps: {},
    activeBase: 'satellite',
    ndcdbLayer: null,
    ndcdbGeoLayer: null,
    ndcdbOn: false,
    nearbyLayer: null,
    nearbyCircle: null,
    searchMarker: null,
    searchFlySeq: 0,
    editPhotoSlot: 'gambar_1',
    icons: {},
    lang: localStorage.getItem('mdbg_point_lang') || 'ms',
    settings: {
      keepAwake: false,
      nearby: true,
      gps: true,
      autosync: true,
      ndcdb: false,
    },
    wakeLock: null,
  };

  const I18N = {
    ms: {
      taksiran: 'Taksiran', license: 'Lesen', layers: 'Peta & layer', mapSearch: 'Cari', locate: 'Arah saya',
      drop: 'Titik di sini', settings: 'Tetapan', navMap: 'Peta', navAdd: 'Titik baru',
      navEdit: 'Edit', navOffline: 'Offline', mapChip: 'Peta', layersTitle: 'Basemap & layer',
      layersLead: 'Tukar peta asas atau hidupkan lot NDCDB.', sat: 'Satelit', streets: 'Jalan',
      terrain: 'Terrain', ndcdbHelp: 'Sempadan lot kadaster', done: 'Selesai',
      settingsTitle: 'Profil & tetapan', language: 'Bahasa', languageHelp: 'Antara muka BM / English',
      keepAwake: 'Kekalkan skrin hidup', keepAwakeHelp: 'Elak skrin padam semasa lapangan',
      nearbyOpt: 'Titik bersebelahan', nearbyHelp: 'Tunjuk titik dalam 500 m',
      gpsOpt: 'GPS ketepatan tinggi', gpsHelp: 'Lebih tepat, guna lebih bateri',
      autosync: 'Segerak auto', autosyncHelp: 'Hantar giliran offline bila online',
      installApp: 'Tambah ke skrin utama', installHelp: 'Cipta pintasan — jangan ketik Pasang', installNow: 'Cara pasang',
      close: 'Tutup', logout: 'Log keluar', step1: 'Langkah 1', step2: 'Langkah 2', step3: 'Langkah 3',
      placeTitle: 'Sahkan lokasi', placeLead: 'Seret penanda ke kedudukan tepat, kemudian teruskan.',
      cancel: 'Batal', pickAccount: 'Pilih akaun', saveLoc: 'Simpan lokasi baharu',
      accountTitle: 'Pilih akaun ePBT', accountLead: 'Cari semua akaun ePBT (bukan hanya yang sudah dalam GIS). Akaun yang sudah dipoint dikelabukan.',
      searchAccount: 'Cari akaun / nama / alamat', searchPh: 'Contoh: 34468 atau nama pemilik',
      back: 'Kembali', saveTitle: 'Simpan titik', photoHelp: 'Gambar lokasi (pilihan) — akan dipaparkan dalam popup SmartCity',
      capture: 'Ambil / pilih gambar', saveSmart: 'Simpan ke SmartCity',
      editTitle: 'Edit titik GIS', editLead: 'Cari akaun. Peta akan zum ke titik — ketik penanda untuk buka borang edit.',
      tapPoint: 'Ketik titik pada peta untuk edit',
      editFormTitle: 'Data titik GIS', editFormLead: 'Semua medan dari pangkalan GIS. Seret penanda pada peta untuk tukar lokasi.',
      photos: 'Gambar lokasi', noPhoto: 'Tiada gambar', addPhoto: 'Tambah / ganti', delPhoto: 'Padam',
      saveGis: 'Simpan GIS', photoDeleted: 'Gambar dipadam', gisSaved: 'Data GIS dikemaskini',
      searchAkaun: 'Cari akaun', akaunPh: 'Nombor akaun', offlineTitle: 'Mod offline',
      offlineLead: 'Muat turun akaun, peta satelit dan lot NDCDB sebelum ke lapangan.', searchArea: 'Cari kawasan / kampung',
      sync: 'Segerakkan', online: 'Online', offline: 'Offline',
      modTaksiran: 'Modul Taksiran', modLicense: 'Modul Lesen',
      tapMap: 'Ketik peta atau gunakan lokasi GPS', noGeo: 'Geolocation tidak disokong',
      gpsFail: 'GPS gagal. Ketik peta.', gpsDenied: 'GPS ditolak. Ketik peta.',
      gpsTimeout: 'GPS timeout. Ketik peta.',
      gpsUnavailable: 'GPS gagal. Ketik peta.',
      gpsGetting: 'Mendapatkan GPS…',
      noResult: 'Tiada hasil. Cuba nombor akaun penuh.',
      pointed: 'Sudah dipoint', unpointed: 'Belum dipoint',
      noPoint: 'Akaun ini belum ada titik', already: 'Data sudah dipoint',
      epbtMiss: 'ePBT tidak dijumpai', alreadySc: 'Data sudah dipoint dalam SmartCity',
      epbtOff: 'Akaun ePBT belum dimuat turun untuk offline',
      incomplete: 'Lokasi / akaun tidak lengkap', queued: 'Disimpan dalam giliran offline',
      failUpd: 'Gagal kemaskini', updOk: 'Lokasi dikemaskini di SmartCity',
      queuedNew: 'Titik disimpan dalam giliran offline', failSave: 'Gagal simpan',
      saved: 'Titik baharu disimpan ke SmartCity', photoOff: 'Gambar disimpan sementara (offline)',
      photoFail: 'Gagal muat naik gambar', photoOk: 'Gambar dimuat naik',
      ndcdbOn: 'Lot NDCDB dihidupkan', ndcdbOff: 'Lot NDCDB dimatikan',
      needPoint: 'Sila letak titik dahulu', needOnline: 'Perlu online untuk segerakkan',
      synced: 'giliran disegerakkan', packReady: 'Offline pack siap', downloading: 'Memuat turun pack…',
      failDl: 'Gagal muat turun',
      mapSearchTitle: 'Cari lokasi',
      mapSearchLead: 'Taman, nombor akaun, jalan atau tempat — peta akan zum ke situ.',
      mapSearchLabel: 'Cari taman / akaun / tempat',
      mapSearchPh: 'Contoh: Taman Seri Mariah atau 34468',
      kindTaman: 'Taman', kindJalan: 'Jalan', kindAkaun: 'Akaun', kindPlace: 'Tempat',
      noMapResult: 'Tiada hasil. Cuba nama taman atau nombor akaun.',
      searching: 'Mencari…', flying: 'Pergi ke lokasi…',
      tools: 'Alat', navAria: 'Navigasi', moduleAria: 'Modul', lotNdcdb: 'Lot NDCDB',
      photo1: 'Gambar 1', photo2: 'Gambar 2', moduleLabel: 'Modul',
      noOfflinePack: 'Tiada pack offline', gisTapDl: '{n} rekod GIS · Ketik untuk muat turun',
      downloadedPack: '{n} akaun · dimuat turun', downloadingArea: 'Memuat turun {area}…',
      packReadyCount: 'Sedia: {area} ({n} akaun)',
      offlineStatusLine: '{packs} pack akaun · {maps} peta/lot · {queue} giliran menunggu sync',
      alreadyTitle: 'Data sudah dipoint dalam SmartCity',
      dlMapView: 'Muat peta skrin ini', mapDl: 'Memuat peta…', mapDlProg: 'Peta {done}/{total}',
      ndcdbDl: 'Memuat lot NDCDB…', mapReady: 'Peta & lot sedia offline',
      mapDlFail: 'Gagal muat peta (akaun sudah disimpan)',
    },
    en: {
      taksiran: 'Assessment', license: 'License', layers: 'Map & layers', mapSearch: 'Search', locate: 'My location',
      drop: 'Point here', settings: 'Settings', navMap: 'Map', navAdd: 'New point',
      navEdit: 'Edit', navOffline: 'Offline', mapChip: 'Map', layersTitle: 'Basemap & layers',
      layersLead: 'Switch the base map or turn on NDCDB lots.', sat: 'Satellite', streets: 'Streets',
      terrain: 'Terrain', ndcdbHelp: 'Cadastral lot boundaries', done: 'Done',
      settingsTitle: 'Profile & settings', language: 'Language', languageHelp: 'Interface BM / English',
      keepAwake: 'Keep screen on', keepAwakeHelp: 'Prevent sleep during fieldwork',
      nearbyOpt: 'Nearby points', nearbyHelp: 'Show points within 500 m',
      gpsOpt: 'High-accuracy GPS', gpsHelp: 'More precise, uses more battery',
      autosync: 'Auto sync', autosyncHelp: 'Send the offline queue when online',
      installApp: 'Add to Home Screen', installHelp: 'Create shortcut — do not tap Install', installNow: 'How to add',
      close: 'Close', logout: 'Log out', step1: 'Step 1', step2: 'Step 2', step3: 'Step 3',
      placeTitle: 'Confirm location', placeLead: 'Drag the marker to the exact position, then continue.',
      cancel: 'Cancel', pickAccount: 'Choose account', saveLoc: 'Save new location',
      accountTitle: 'Choose ePBT account', accountLead: 'Search all ePBT accounts (not only those already in GIS). Pointed accounts are greyed out.',
      searchAccount: 'Search account / name / address', searchPh: 'e.g. 34468 or owner name',
      back: 'Back', saveTitle: 'Save point', photoHelp: 'Location photo (optional) — shown in the SmartCity popup',
      capture: 'Take / choose photo', saveSmart: 'Save to SmartCity',
      editTitle: 'Edit GIS point', editLead: 'Search an account. The map flies to the pin — tap it to open the edit form.',
      tapPoint: 'Tap the point on the map to edit',
      editFormTitle: 'GIS point data', editFormLead: 'All fields from the GIS database. Drag the marker to change location.',
      photos: 'Location photos', noPhoto: 'No photo', addPhoto: 'Add / replace', delPhoto: 'Delete',
      saveGis: 'Save GIS', photoDeleted: 'Photo removed', gisSaved: 'GIS record updated',
      searchAkaun: 'Search account', akaunPh: 'Account number', offlineTitle: 'Offline mode',
      offlineLead: 'Download accounts, satellite map and NDCDB lots before going to the field.', searchArea: 'Search area / village',
      sync: 'Sync', online: 'Online', offline: 'Offline',
      modTaksiran: 'Assessment module', modLicense: 'License module',
      tapMap: 'Tap the map or use GPS', noGeo: 'Geolocation is not supported',
      gpsFail: 'GPS failed. Tap the map.', gpsDenied: 'GPS denied. Tap the map.',
      gpsTimeout: 'GPS timed out. Tap the map.',
      gpsUnavailable: 'GPS failed. Tap the map.',
      gpsGetting: 'Getting GPS…',
      noResult: 'No results. Try the full account number.',
      pointed: 'Already pointed', unpointed: 'Not pointed',
      noPoint: 'This account has no point yet', already: 'Already pointed',
      epbtMiss: 'ePBT record not found', alreadySc: 'Already pointed in SmartCity',
      epbtOff: 'ePBT account not downloaded for offline use',
      incomplete: 'Location / account incomplete', queued: 'Saved to the offline queue',
      failUpd: 'Update failed', updOk: 'Location updated in SmartCity',
      queuedNew: 'Point saved to the offline queue', failSave: 'Save failed',
      saved: 'New point saved to SmartCity', photoOff: 'Photo stored temporarily (offline)',
      photoFail: 'Photo upload failed', photoOk: 'Photo uploaded',
      ndcdbOn: 'NDCDB lots on', ndcdbOff: 'NDCDB lots off',
      needPoint: 'Place a point first', needOnline: 'You need to be online to sync',
      synced: 'queue items synced', packReady: 'Offline pack ready', downloading: 'Downloading pack…',
      failDl: 'Download failed',
      mapSearchTitle: 'Search location',
      mapSearchLead: 'Estate, account number, street or place — the map will fly there.',
      mapSearchLabel: 'Search estate / account / place',
      mapSearchPh: 'e.g. Taman Seri Mariah or 34468',
      kindTaman: 'Estate', kindJalan: 'Street', kindAkaun: 'Account', kindPlace: 'Place',
      noMapResult: 'No results. Try an estate name or account number.',
      searching: 'Searching…', flying: 'Flying to location…',
      tools: 'Tools', navAria: 'Navigation', moduleAria: 'Module', lotNdcdb: 'NDCDB lots',
      photo1: 'Photo 1', photo2: 'Photo 2', moduleLabel: 'Module',
      noOfflinePack: 'No offline pack', gisTapDl: '{n} GIS records · Tap to download',
      downloadedPack: '{n} accounts · downloaded', downloadingArea: 'Downloading {area}…',
      packReadyCount: 'Ready: {area} ({n} accounts)',
      offlineStatusLine: '{packs} account packs · {maps} map/lot packs · {queue} items waiting to sync',
      alreadyTitle: 'Already pointed in SmartCity',
      dlMapView: 'Download this map view', mapDl: 'Downloading map…', mapDlProg: 'Map {done}/{total}',
      ndcdbDl: 'Downloading NDCDB lots…', mapReady: 'Map & lots ready offline',
      mapDlFail: 'Map download failed (accounts already saved)',
    },
  };

  const GIS_FORM = {
    taksiran: [
      { type: 'ro', key: 'no_akaun', ms: 'No. akaun', en: 'Account no.' },
      { type: 'sec', ms: 'Harta', en: 'Property' },
      { type: 'in', key: 'nam_pmlk', ms: 'Nama pemilik', en: 'Owner name' },
      { type: 'in', key: 'almt_hrt', ms: 'Alamat harta', en: 'Property address' },
      { type: 'in', key: 'jln_hrt', ms: 'Jalan', en: 'Street' },
      { type: 'in', key: 'kwsn_hrt', ms: 'Taman / kawasan', en: 'Estate / area' },
      { type: 'in', key: 'dae_hrt', ms: 'Daerah', en: 'District' },
      { type: 'in', key: 'pskd_hrt', ms: 'Poskod', en: 'Postcode' },
      { type: 'in', key: 'neg_hrt', ms: 'Negeri', en: 'State' },
      { type: 'in', key: 'no_lot', ms: 'No. lot', en: 'Lot no.' },
      { type: 'in', key: 'no_hkmlk', ms: 'No. hakmilik', en: 'Title no.' },
      { type: 'in', key: 'ruj_fail', ms: 'Rujukan fail', en: 'File ref.' },
      { type: 'sec', ms: 'Taksiran', en: 'Assessment' },
      { type: 'in', key: 'kate_tak', ms: 'Kategori', en: 'Category' },
      { type: 'in', key: 'skate_tak', ms: 'Subkategori', en: 'Subcategory' },
      { type: 'in', key: 'kadar', ms: 'Kadar', en: 'Rate' },
      { type: 'in', key: 'nilai_thn', ms: 'Nilai tahunan', en: 'Annual value' },
      { type: 'in', key: 'cukai_tak', ms: 'Cukai taksiran', en: 'Assessment tax' },
      { type: 'in', key: 'catatan', ms: 'Catatan', en: 'Notes' },
      { type: 'sec', ms: 'Alamat pemilik', en: 'Owner address' },
      { type: 'in', key: 'almt_pmlk', ms: 'Alamat pemilik', en: 'Owner address' },
      { type: 'in', key: 'jln_pmlk', ms: 'Jalan pemilik', en: 'Owner street' },
      { type: 'in', key: 'kwsn_pmlk', ms: 'Kawasan pemilik', en: 'Owner area' },
      { type: 'in', key: 'dae_pmlk', ms: 'Daerah pemilik', en: 'Owner district' },
      { type: 'in', key: 'pskd_pmlk', ms: 'Poskod pemilik', en: 'Owner postcode' },
      { type: 'in', key: 'neg_pmlk', ms: 'Negeri pemilik', en: 'Owner state' },
      { type: 'sec', ms: 'Rekod', en: 'Record' },
      { type: 'ro', key: 'crtd_by', ms: 'Dicipta oleh', en: 'Created by' },
      { type: 'ro', key: 'crtd_date', ms: 'Tarikh cipta', en: 'Created at' },
      { type: 'ro', key: 'updt_by', ms: 'Dikemaskini oleh', en: 'Updated by' },
      { type: 'ro', key: 'updt_date', ms: 'Tarikh kemaskini', en: 'Updated at' },
    ],
    license: [
      { type: 'ro', key: 'no_akaun', ms: 'No. akaun', en: 'Account no.' },
      { type: 'sec', ms: 'Premis', en: 'Premise' },
      { type: 'in', key: 'nam_syrkt', ms: 'Nama syarikat', en: 'Company' },
      { type: 'in', key: 'nam_pmlk', ms: 'Nama pemilik', en: 'Owner name' },
      { type: 'in', key: 'kete_lesen', ms: 'Keterangan lesen', en: 'License type' },
      { type: 'in', key: 'no_daftar', ms: 'No. daftar', en: 'Reg. no.' },
      { type: 'in', key: 'ruj_fail', ms: 'Rujukan fail', en: 'File ref.' },
      { type: 'in', key: 'lok_syrkt', ms: 'Lokasi', en: 'Location' },
      { type: 'in', key: 'almt_syrkt', ms: 'Alamat premis', en: 'Premise address' },
      { type: 'in', key: 'jln_syrkt', ms: 'Jalan', en: 'Street' },
      { type: 'in', key: 'kwsn_syrkt', ms: 'Kawasan', en: 'Area' },
      { type: 'in', key: 'dae_syrkt', ms: 'Daerah', en: 'District' },
      { type: 'in', key: 'pskd_syrkt', ms: 'Poskod', en: 'Postcode' },
      { type: 'in', key: 'neg_syrkt', ms: 'Negeri', en: 'State' },
      { type: 'in', key: 'kate_lsn', ms: 'Kategori', en: 'Category' },
      { type: 'in', key: 'skate_lsn', ms: 'Subkategori', en: 'Subcategory' },
      { type: 'in', key: 'no_tel', ms: 'No. telefon', en: 'Phone' },
      { type: 'in', key: 'no_kp', ms: 'No. KP', en: 'IC no.' },
      { type: 'sec', ms: 'Alamat pemilik', en: 'Owner address' },
      { type: 'in', key: 'almt_pmlk', ms: 'Alamat pemilik', en: 'Owner address' },
      { type: 'in', key: 'jln_pmlk', ms: 'Jalan pemilik', en: 'Owner street' },
      { type: 'in', key: 'kwsn_pmlk', ms: 'Kawasan pemilik', en: 'Owner area' },
      { type: 'in', key: 'dae_pmlk', ms: 'Daerah pemilik', en: 'Owner district' },
      { type: 'in', key: 'pskd_pmlk', ms: 'Poskod pemilik', en: 'Owner postcode' },
      { type: 'in', key: 'neg_pmlk', ms: 'Negeri pemilik', en: 'Owner state' },
      { type: 'sec', ms: 'Rekod', en: 'Record' },
      { type: 'ro', key: 'crtd_by', ms: 'Dicipta oleh', en: 'Created by' },
      { type: 'ro', key: 'crtd_date', ms: 'Tarikh cipta', en: 'Created at' },
      { type: 'ro', key: 'updt_by', ms: 'Dikemaskini oleh', en: 'Updated by' },
      { type: 'ro', key: 'updt_date', ms: 'Tarikh kemaskini', en: 'Updated at' },
    ],
  };

  const $ = (id) => document.getElementById(id);
  const appEl = () => $('app');
  const t = (key) => (I18N[state.lang] || I18N.ms)[key] || I18N.ms[key] || key;
  const tf = (key, vars = {}) => {
    let s = t(key);
    Object.keys(vars).forEach((k) => { s = s.split(`{${k}}`).join(String(vars[k])); });
    return s;
  };

  function applyI18n() {
    document.documentElement.lang = state.lang === 'en' ? 'en' : 'ms';
    document.querySelectorAll('[data-i18n]').forEach((el) => {
      const key = el.dataset.i18n;
      if (key && t(key)) el.innerHTML = t(key);
    });
    document.querySelectorAll('[data-i18n-placeholder]').forEach((el) => {
      const key = el.dataset.i18nPlaceholder;
      if (key && t(key)) el.setAttribute('placeholder', t(key));
    });
    document.querySelectorAll('[data-i18n-tip]').forEach((el) => {
      const key = el.dataset.i18nTip;
      if (key && t(key)) {
        el.setAttribute('data-tip', t(key));
        el.setAttribute('title', t(key));
      }
    });
    document.querySelectorAll('[data-lang]').forEach((b) => {
      b.classList.toggle('active', b.dataset.lang === state.lang);
    });
    const nav = document.querySelector('.bottom-nav');
    if (nav) nav.setAttribute('aria-label', t('navAria'));
    const mods = document.querySelector('.module-seg');
    if (mods) mods.setAttribute('aria-label', t('moduleAria'));
    setOnline(state.online);
    syncEditTooltip();
    if (state.draft?.point && $('sheetEditForm')?.classList.contains('open')) {
      renderEditForm({ ...state.draft.point, ...collectGisFields() });
    }
    fillConfirmSummary();
    if (state.mode === 'edit' && state.draft?.editId) {
      $('btnPlaceOk').textContent = t('saveLoc');
    } else {
      $('btnPlaceOk').textContent = t('pickAccount');
    }
    window.MdbgPwa?.applyLang?.();
  }

  const toast = (msg) => {
    const el = $('toast');
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => el.classList.remove('show'), 2600);
  };

  async function api(path, opts = {}) {
    const res = await fetch(`api/${path}`, {
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', ...(opts.headers || {}) },
      ...opts,
    });
    const data = await res.json().catch(() => ({}));
    if (res.status === 401) {
      location.href = 'index';
      throw new Error('Unauthorized');
    }
    return { res, data };
  }

  function setOnline(on) {
    state.online = on;
    $('netText').textContent = on ? t('online') : t('offline');
    $('netDot').className = 'status-dot ' + (on ? 'on' : 'off');
  }

  function openSheet(id) {
    document.querySelectorAll('.sheet').forEach((s) => s.classList.remove('open'));
    $(id).classList.add('open');
    $('sheetBackdrop').classList.add('open');
  }

  function closeSheets() {
    document.querySelectorAll('.sheet').forEach((s) => s.classList.remove('open'));
    $('sheetBackdrop').classList.remove('open');
    const nav = state.mode === 'add' || state.mode === 'edit' ? state.mode : 'map';
    setNavActive(nav);
    if (state.mode === 'edit' && state.draft?.editId) {
      state.marker?.openTooltip?.();
    }
  }

  function setModule(mod) {
    state.module = mod;
    $('moduleTaksiran').classList.toggle('active', mod === 'taksiran');
    $('moduleLicense').classList.toggle('active', mod === 'license');
    toast(mod === 'taksiran' ? t('modTaksiran') : t('modLicense'));
  }

  function setBasemap(key) {
    if (!state.baseMaps[key] || key === state.activeBase) return;
    state.map.removeLayer(state.baseMaps[state.activeBase]);
    state.baseMaps[key].addTo(state.map);
    state.activeBase = key;
    document.querySelectorAll('[data-basemap]').forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.basemap === key);
    });
  }

  function toggleNdcdb(on) {
    state.ndcdbOn = on;
    state.settings.ndcdb = !!on;
    try { localStorage.setItem('mdbg_point_settings', JSON.stringify(state.settings)); } catch (e) { /* ignore */ }
    applyNdcdbVisibility();
  }

  function applyNdcdbVisibility() {
    const on = !!state.ndcdbOn;
    const useCached = !state.online;
    if (state.ndcdbLayer) {
      if (on && !useCached) {
        if (!state.map.hasLayer(state.ndcdbLayer)) state.ndcdbLayer.addTo(state.map);
      } else if (state.map.hasLayer(state.ndcdbLayer)) {
        state.map.removeLayer(state.ndcdbLayer);
      }
    }
    if (state.ndcdbGeoLayer) {
      if (on && useCached) {
        if (!state.map.hasLayer(state.ndcdbGeoLayer)) state.ndcdbGeoLayer.addTo(state.map);
      } else if (state.map.hasLayer(state.ndcdbGeoLayer)) {
        state.map.removeLayer(state.ndcdbGeoLayer);
      }
    }
  }

  function lon2tile(lon, z) {
    return Math.floor(((lon + 180) / 360) * (2 ** z));
  }
  function lat2tile(lat, z) {
    const rad = lat * Math.PI / 180;
    return Math.floor((1 - Math.log(Math.tan(rad) + 1 / Math.cos(rad)) / Math.PI) / 2 * (2 ** z));
  }

  function satelliteTileUrls(bounds, zMin, zMax, cap) {
    const urls = [];
    const padLat = (bounds.north - bounds.south) * 0.1;
    const padLng = (bounds.east - bounds.west) * 0.1;
    const south = bounds.south - padLat;
    const north = bounds.north + padLat;
    const west = bounds.west - padLng;
    const east = bounds.east + padLng;
    for (let z = zMin; z <= zMax; z++) {
      const x0 = lon2tile(west, z);
      const x1 = lon2tile(east, z);
      const y0 = lat2tile(north, z);
      const y1 = lat2tile(south, z);
      for (let x = x0; x <= x1; x++) {
        for (let y = y0; y <= y1; y++) {
          const s = ['mt0', 'mt1', 'mt2', 'mt3'][(x + y) % 4];
          urls.push(`https://${s}.google.com/vt/lyrs=s&x=${x}&y=${y}&z=${z}`);
          if (urls.length >= cap) return urls;
        }
      }
    }
    return urls;
  }

  async function cacheTileUrls(urls, onProg) {
    let done = 0;
    const q = urls.slice();
    const workers = Array.from({ length: 6 }, async () => {
      while (q.length) {
        const u = q.shift();
        try { await fetch(u, { mode: 'no-cors', credentials: 'omit' }); } catch (e) { /* skip */ }
        done += 1;
        if (onProg && done % 15 === 0) onProg(done, urls.length);
      }
    });
    await Promise.all(workers);
    return done;
  }

  async function rebuildNdcdbGeoLayer() {
    const gj = await MdbgOffline.mergedNdcdb();
    if (state.ndcdbGeoLayer) {
      try { state.map.removeLayer(state.ndcdbGeoLayer); } catch (e) { /* ignore */ }
      state.ndcdbGeoLayer = null;
    }
    if (!gj.features.length || !state.map) return;
    state.ndcdbGeoLayer = L.geoJSON(gj, {
      style: { color: '#00f5ff', weight: 1.8, fill: false, opacity: 0.95 },
      interactive: false,
      className: 'mdbg-ndcdb-wms',
    });
    applyNdcdbVisibility();
  }

  async function cacheMapForBounds(bounds, key) {
    if (!bounds || bounds.south == null) return { tiles: 0, lots: 0 };
    $('offlineStatus').textContent = t('ndcdbDl');
    let lots = 0;
    let geojson = null;
    try {
      const { data } = await api(
        `ndcdb_geojson.php?south=${bounds.south}&west=${bounds.west}&north=${bounds.north}&east=${bounds.east}`
      );
      if (data.ok && data.geojson) {
        lots = data.count || (data.geojson.features || []).length;
        geojson = data.geojson;
      }
    } catch (e) { /* continue tiles */ }

    $('offlineStatus').textContent = t('mapDl');
    const urls = satelliteTileUrls(bounds, 15, 18, 800);
    const tiles = await cacheTileUrls(urls, (done, total) => {
      $('offlineStatus').textContent = tf('mapDlProg', { done, total });
    });
    await MdbgOffline.saveMapCache(key, { bounds, geojson, tiles });
    if (geojson) await rebuildNdcdbGeoLayer();
    return { tiles, lots };
  }

  function initMap() {
    const maxZoom = window.MdbgLeafletWms?.DEFAULT_MAX_ZOOM || 24;
    state.map = L.map('map', { zoomControl: false, attributionControl: false, maxZoom }).setView([4.472, 101.041], 14);
    window.MdbgLeafletWms?.applyMapMaxZoom(state.map);

    state.baseMaps = {
      satellite: L.tileLayer('https://{s}.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
        maxZoom,
        maxNativeZoom: 20,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
        attribution: '&copy; Google',
      }),
      streets: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom,
        maxNativeZoom: 19,
        attribution: '&copy; OpenStreetMap',
      }),
      terrain: L.tileLayer('https://{s}.google.com/vt/lyrs=p&x={x}&y={y}&z={z}', {
        maxZoom,
        maxNativeZoom: 20,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
        attribution: '&copy; Google',
      }),
    };

    state.activeBase = 'satellite';
    state.baseMaps.satellite.addTo(state.map);

    state.icons = {
      taksiran: L.icon({
        iconUrl: 'assets/icons/penilaian.png',
        iconSize: [24, 30],
        iconAnchor: [12, 30],
        popupAnchor: [0, -28],
      }),
      license: L.icon({
        iconUrl: 'assets/icons/pelesenan.png',
        iconSize: [24, 30],
        iconAnchor: [12, 30],
        popupAnchor: [0, -28],
      }),
    };
    state.nearbyLayer = L.layerGroup().addTo(state.map);

    const wmsUrl = appEl().dataset.wms;
    const lotName = appEl().dataset.lotNdcdb || 'MDBG:LOT_NDCDB_MDBG';
    if (window.MdbgLeafletWms && wmsUrl) {
      state.ndcdbLayer = window.MdbgLeafletWms.createNdcdbLayer(state.map, wmsUrl, {
        layers: lotName,
        styles: '',
        opacity: 0.9,
      });
    }

    state.map.on('click', (e) => {
      if (state.mode === 'add') {
        placeMarker(e.latlng.lat, e.latlng.lng);
        openSheet('sheetPlace');
      } else if (state.mode === 'edit' && state.draft?.editId && $('sheetEditForm')?.classList.contains('open')) {
        placeMarker(e.latlng.lat, e.latlng.lng, { skipView: true });
        syncEditCoords();
      }
    });

    setTimeout(() => state.map.invalidateSize(), 80);
    rebuildNdcdbGeoLayer().catch(() => {});
  }

  function moduleIcon() {
    return state.icons[state.module] || state.icons.taksiran;
  }

  function clearNearby() {
    state.nearbyLayer?.clearLayers();
    if (state.nearbyCircle) {
      state.map.removeLayer(state.nearbyCircle);
      state.nearbyCircle = null;
    }
  }

  async function loadNearby(lat, lng) {
    clearNearby();
    if (!state.map || !state.settings.nearby) return;
    state.nearbyCircle = L.circle([lat, lng], {
      radius: 500,
      color: '#0F4C81',
      weight: 1,
      fillColor: '#0F4C81',
      fillOpacity: 0.06,
      dashArray: '4 6',
      interactive: false,
    }).addTo(state.map);

    try {
      const exclude = state.draft?.account?.no_akaun || state.draft?.editId || '';
      const { data } = await api(
        `nearby_points.php?module=${state.module}&lat=${lat}&lng=${lng}&radius=500&exclude=${encodeURIComponent(exclude)}`
      );
      for (const p of data.points || []) {
        L.circleMarker([p.lat, p.lng], {
          radius: 5,
          color: '#ffffff',
          weight: 1.5,
          fillColor: '#f4b942',
          fillOpacity: 0.95,
        })
          .bindTooltip(`${p.no_akaun}<br>${p.nama}<br>${p.meters} m`, { sticky: true })
          .addTo(state.nearbyLayer);
      }
    } catch (e) { /* ignore nearby errors */ }
  }

  function editTooltipText() {
    const akaun = state.draft?.editId || state.draft?.account?.no_akaun || '';
    return akaun ? `${akaun} — ${t('tapPoint')}` : t('tapPoint');
  }

  function syncEditTooltip() {
    if (!state.marker || !state.draft?.editId) return;
    const text = editTooltipText();
    const tip = state.marker.getTooltip();
    if (tip) state.marker.setTooltipContent(text);
    else {
      state.marker.bindTooltip(text, {
        permanent: true,
        direction: 'top',
        offset: [0, -28],
        opacity: 0.95,
      });
    }
    if (!$('sheetEditForm')?.classList.contains('open')) state.marker.openTooltip();
  }

  function fillConfirmSummary() {
    const el = $('confirmSummary');
    const a = state.draft?.account;
    if (!el || !a) return;
    const mod = state.module === 'license' ? t('license') : t('taksiran');
    const lat = state.draft.lat != null ? Number(state.draft.lat).toFixed(6) : '-';
    const lng = state.draft.lng != null ? Number(state.draft.lng).toFixed(6) : '-';
    el.innerHTML = `<strong>${a.no_akaun}</strong><br>${a.nama || ''}<br>${a.alamat || ''}<br><br>${t('moduleLabel')}: <b>${mod}</b><br>Lat/Lng: ${lat}, ${lng}`;
  }

  function openEditForm() {
    if (state.mode !== 'edit' || !state.draft?.point) return;
    if (state.marker?.dragging && !state.marker.dragging.enabled()) {
      state.marker.dragging.enable();
    }
    state.marker?.closeTooltip?.();
    renderEditForm(state.draft.point);
    syncEditCoords();
    openSheet('sheetEditForm');
  }

  function flyToLatLng(lat, lng, zoom = 18, onDone) {
    const seq = ++state.searchFlySeq;
    toast(t('flying'));
    state.map.stop();
    const outZoom = Math.max(10, Math.min(12, state.map.getZoom() - 3));
    state.map.flyTo([lat, lng], outZoom, { duration: 0.75, easeLinearity: 0.2 });
    window.setTimeout(() => {
      if (seq !== state.searchFlySeq) return;
      state.map.flyTo([lat, lng], zoom, { duration: 1.15, easeLinearity: 0.2 });
      if (typeof onDone === 'function') {
        window.setTimeout(() => { if (seq === state.searchFlySeq) onDone(); }, 1180);
      }
    }, 780);
    return seq;
  }

  function placeMarker(lat, lng, opts = {}) {
    if (state.marker) state.map.removeLayer(state.marker);
    const draggable = opts.draggable !== false;
    state.marker = L.marker([lat, lng], { draggable, icon: moduleIcon() }).addTo(state.map);
    state.marker.on('dragend', () => {
      const p = state.marker.getLatLng();
      state.draft = { ...(state.draft || {}), lat: p.lat, lng: p.lng };
      $('coordLabel').textContent = `${p.lat.toFixed(6)}, ${p.lng.toFixed(6)}`;
      syncEditCoords();
      loadNearby(p.lat, p.lng);
    });
    state.marker.on('click', (e) => {
      L.DomEvent.stopPropagation(e);
      if (state.mode === 'edit' && state.draft?.editId) openEditForm();
    });
    state.draft = { ...(state.draft || {}), lat, lng };
    $('coordLabel').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
    syncEditCoords();
    if (opts.fly) {
      flyToLatLng(lat, lng, opts.zoom || 18, opts.onFlyDone);
    } else if (!opts.skipView) {
      state.map.setView([lat, lng], Math.max(state.map.getZoom(), 17));
    }
    loadNearby(lat, lng);
  }

  function syncEditCoords() {
    const el = $('editCoord');
    if (!el || state.draft?.lat == null) return;
    el.textContent = `${Number(state.draft.lat).toFixed(6)}, ${Number(state.draft.lng).toFixed(6)}`;
  }

  function gisVal(v) {
    if (v == null) return '';
    const s = String(v).trim();
    return (!s || s.toUpperCase() === 'NULL') ? '' : s;
  }

  function renderEditForm(point) {
    const box = $('editFields');
    if (!box) return;
    const schema = GIS_FORM[state.module] || GIS_FORM.taksiran;
    const lang = state.lang === 'en' ? 'en' : 'ms';
    box.innerHTML = '';
    schema.forEach((row) => {
      if (row.type === 'sec') {
        const h = document.createElement('div');
        h.className = 'edit-sec';
        h.textContent = row[lang];
        box.appendChild(h);
        return;
      }
      const label = document.createElement('label');
      label.className = 'field';
      const span = document.createElement('span');
      span.textContent = row[lang];
      const input = document.createElement('input');
      input.type = 'text';
      input.value = gisVal(point?.[row.key]);
      if (row.type === 'ro') {
        input.readOnly = true;
      } else {
        input.dataset.gis = row.key;
      }
      label.appendChild(span);
      label.appendChild(input);
      box.appendChild(label);
    });
    $('editFormTitle').textContent = `${t('editFormTitle')} · ${gisVal(point?.no_akaun) || ''}`.trim();
    syncEditCoords();
    renderPhotoSlots();
  }

  function renderPhotoSlots() {
    const photos = state.draft?.photos || {};
    [['gambar_1', 'imgGambar1', 'emptyGambar1'], ['gambar_2', 'imgGambar2', 'emptyGambar2']].forEach(([slot, imgId, emptyId]) => {
      const img = $(imgId);
      const empty = $(emptyId);
      const data = photos[slot];
      if (data?.url) {
        img.src = data.url;
        img.classList.add('show');
        img.onerror = () => {
          img.classList.remove('show');
          empty.hidden = false;
          empty.textContent = data.filename || t('noPhoto');
        };
        empty.hidden = true;
      } else {
        img.removeAttribute('src');
        img.classList.remove('show');
        empty.hidden = false;
        empty.textContent = t('noPhoto');
      }
    });
  }

  function collectGisFields() {
    const fields = {};
    document.querySelectorAll('[data-gis]').forEach((el) => {
      fields[el.dataset.gis] = el.value.trim();
    });
    if (state.draft?.photosDirty) {
      if (state.draft.photosLoaded) {
        fields.gambar_1 = state.draft?.photos?.gambar_1?.filename || '';
        fields.gambar_2 = state.draft?.photos?.gambar_2?.filename || '';
      } else {
        ['gambar_1', 'gambar_2'].forEach((slot) => {
          if (state.draft.photosDirtySlots?.[slot]) {
            fields[slot] = state.draft?.photos?.[slot]?.filename || '';
          }
        });
      }
    }
    return fields;
  }

  function setNavActive(nav) {
    document.querySelectorAll('.bottom-nav button').forEach((b) => {
      b.classList.toggle('active', b.dataset.nav === nav);
    });
  }

  function dropHere() {
    const c = state.map.getCenter();
    state.mode = 'add';
    setNavActive('add');
    placeMarker(c.lat, c.lng);
    openSheet('sheetPlace');
  }

  function startAdd() {
    state.mode = 'add';
    state.draft = null;
    if (state.marker) { state.map.removeLayer(state.marker); state.marker = null; }
    clearNearby();
    setNavActive('add');
    toast(t('tapMap'));
    locate(true);
  }

  function startEdit() {
    state.mode = 'edit';
    state.draft = null;
    if (state.marker) { state.map.removeLayer(state.marker); state.marker = null; }
    clearNearby();
    setNavActive('edit');
    openSheet('sheetEdit');
    $('editQuery').focus();
  }

  function startOffline() {
    setNavActive('offline');
    openSheet('sheetOffline');
    refreshOfflineStatus();
  }

  function kindLabel(kind) {
    if (kind === 'taman') return t('kindTaman');
    if (kind === 'jalan') return t('kindJalan');
    if (kind === 'akaun') return t('kindAkaun');
    return t('kindPlace');
  }

  function dropSearchPin(lat, lng, title) {
    if (state.searchMarker) state.map.removeLayer(state.searchMarker);
    state.searchMarker = L.circleMarker([lat, lng], {
      radius: 9,
      color: '#ffffff',
      weight: 2.2,
      fillColor: '#047857',
      fillOpacity: 1,
    }).addTo(state.map);
    if (title) state.searchMarker.bindTooltip(title, { permanent: false, direction: 'top', offset: [0, -10] });
  }

  function flyToPlace(item) {
    if (!state.map || item?.lat == null || item?.lng == null) return;
    const lat = Number(item.lat);
    const lng = Number(item.lng);
    const zoom = Number(item.zoom) || (item.kind === 'akaun' ? 18 : 16);
    dropSearchPin(lat, lng, item.title);
    const b = item.bounds;
    const hasBounds = b && Number.isFinite(b.south) && Number.isFinite(b.north)
      && Number.isFinite(b.west) && Number.isFinite(b.east)
      && Math.abs(b.north - b.south) > 0.0004
      && Math.abs(b.east - b.west) > 0.0004;
    if (hasBounds) {
      const seq = ++state.searchFlySeq;
      toast(t('flying'));
      state.map.stop();
      const outZoom = Math.max(10, Math.min(12, state.map.getZoom() - 3));
      state.map.flyTo([lat, lng], outZoom, { duration: 0.75, easeLinearity: 0.2 });
      window.setTimeout(() => {
        if (seq !== state.searchFlySeq) return;
        state.map.flyToBounds(
          [[b.south, b.west], [b.north, b.east]],
          { padding: [56, 56], maxZoom: zoom, duration: 1.15 }
        );
      }, 780);
      return;
    }
    flyToLatLng(lat, lng, zoom, () => {
      if (item.kind === 'akaun') loadNearby(lat, lng);
    });
  }

  async function searchMap(query) {
    const box = $('mapSearchResults');
    const q = query.trim();
    if (q.length < 2) {
      box.innerHTML = '';
      return;
    }
    box.innerHTML = `<p class="muted">${t('searching')}</p>`;
    let results = [];
    try {
      const { data } = await api(`search_map.php?module=${state.module}&q=${encodeURIComponent(q)}`);
      results = data.results || [];
    } catch (e) {
      results = [];
    }
    box.innerHTML = '';
    if (!results.length) {
      box.innerHTML = `<p class="muted">${t('noMapResult')}</p>`;
      return;
    }
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => (
      { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));
    results.forEach((item) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'result-item';
      btn.innerHTML = `<strong>${esc(item.title)}</strong>
        <small>${esc(item.subtitle || '')}</small>
        <span class="badge badge-kind ${esc(item.kind || 'tempat')}">${kindLabel(item.kind)}</span>`;
      btn.addEventListener('click', () => {
        closeSheets();
        $('fabCluster').classList.remove('open');
        $('btnFabToggle').setAttribute('aria-expanded', 'false');
        flyToPlace(item);
      });
      box.appendChild(btn);
    });
  }

  function openMapSearch() {
    $('fabCluster').classList.remove('open');
    $('btnFabToggle').setAttribute('aria-expanded', 'false');
    openSheet('sheetMapSearch');
    const input = $('mapSearchQuery');
    window.setTimeout(() => input?.focus(), 80);
  }

  function gpsErrorMessage(err) {
    const code = err && err.code;
    if (code === 1) return t('gpsDenied');
    if (code === 2) return t('gpsUnavailable');
    if (code === 3) return t('gpsTimeout');
    return t('gpsFail');
  }

  function applyGpsFix(pos, autoDrop) {
    const { latitude: lat, longitude: lng } = pos.coords;
    state.map.setView([lat, lng], 18);
    if (autoDrop || state.mode === 'add') {
      placeMarker(lat, lng);
      openSheet('sheetPlace');
    }
  }

  function locate(autoDrop) {
    if (!navigator.geolocation) {
      toast(t('noGeo'));
      return;
    }
    toast(t('gpsGetting'));
    const request = (highAccuracy, timeout, isRetry) => {
      navigator.geolocation.getCurrentPosition(
        (pos) => applyGpsFix(pos, autoDrop),
        (err) => {
          if (!isRetry && (err?.code === 2 || err?.code === 3)) {
            request(false, 25000, true);
            return;
          }
          toast(gpsErrorMessage(err));
        },
        {
          enableHighAccuracy: highAccuracy,
          timeout,
          maximumAge: highAccuracy ? 8000 : 30000,
        }
      );
    };
    request(!!state.settings.gps, 20000, false);
  }

  function renderResults(container, items, onPick) {
    container.innerHTML = '';
    if (!items.length) {
      container.innerHTML = `<p class="muted">${t('noResult')}</p>`;
      return;
    }
    for (const item of items) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'result-item' + (item.already_pointed && state.mode === 'add' ? ' disabled' : '');
      btn.innerHTML = `<strong>${item.no_akaun}</strong>
        <small>${item.nama || '-'}<br>${item.alamat || '-'}</small>
        <span class="badge ${item.already_pointed ? 'badge-warn' : 'badge-ok'}">
          ${item.already_pointed ? t('pointed') : t('unpointed')}
        </span>`;
      if (item.already_pointed && state.mode === 'add') {
        btn.disabled = true;
        btn.title = t('alreadyTitle');
      } else {
        btn.addEventListener('click', () => onPick(item));
      }
      container.appendChild(btn);
    }
  }

  let searchTimer = null;
  async function searchAccounts(query, targetEl) {
    const q = query.trim();
    if (q.length < 2) {
      targetEl.innerHTML = '';
      return;
    }

    let results = [];
    if (state.online) {
      try {
        const path = state.mode === 'edit'
          ? `search_accounts.php?module=${state.module}&q=${encodeURIComponent(q)}`
          : `search_epbt.php?module=${state.module}&q=${encodeURIComponent(q)}`;
        const { data } = await api(path);
        results = data.results || [];
      } catch (e) {
        results = await MdbgOffline.searchLocal(state.module, q);
      }
    } else {
      results = await MdbgOffline.searchLocal(state.module, q);
      const cached = await MdbgOffline.getEpbtCache(state.module, q);
      if (cached) results.unshift(cached);
    }
    renderResults(targetEl, results, (item) => pickAccount(item));
  }

  async function pickAccount(item) {
    if (state.mode === 'edit') {
      if (!item.already_pointed && item.lat == null) {
        toast(t('noPoint'));
        return;
      }
      const akaun = item.gis_no_akaun || item.no_akaun;
      let point = null;
      let photos = {
        gambar_1: item.gambar_1 ? { filename: item.gambar_1, url: null } : null,
        gambar_2: null,
      };
      let photosLoaded = false;
      if (state.online) {
        try {
          const { data } = await api(`point_get.php?module=${state.module}&noakaun=${encodeURIComponent(akaun)}`);
          if (data.ok && data.point) {
            point = data.point;
            photos = data.photos || photos;
            photosLoaded = true;
          }
        } catch (e) { /* use search row */ }
      }
      if (!point) {
        point = {
          no_akaun: akaun,
          nam_pmlk: item.nama,
          nam_syrkt: item.nama,
          almt_hrt: item.alamat,
          almt_syrkt: item.alamat,
          kwsn_hrt: item.kawasan,
          lat: item.lat,
          long: item.long ?? item.lng,
          gambar_1: item.gambar_1 || '',
        };
      }
      const lat = Number(point.lat ?? item.lat);
      const lng = Number(point.long ?? point.lng ?? item.long ?? item.lng);
      state.draft = {
        editId: akaun,
        account: { ...item, no_akaun: akaun },
        point,
        photos,
        photosLoaded,
        lat, lng,
      };
      closeSheets();
      setNavActive('edit');
      placeMarker(lat, lng, {
        fly: true,
        zoom: 18,
        draggable: false,
        onFlyDone: () => toast(t('tapPoint')),
      });
      syncEditTooltip();
      return;
    }

    if (item.already_pointed) {
      toast(t('already'));
      return;
    }

    let account = item;
    if (!item.epbt && state.online) {
      const { data } = await api(`lookup_epbt.php?module=${state.module}&noakaun=${encodeURIComponent(item.no_akaun)}`);
      if (!data.ok) {
        toast(data.error || t('epbtMiss'));
        return;
      }
      if (data.already_pointed) {
        toast(t('alreadySc'));
        return;
      }
      account = {
        no_akaun: data.epbt.no_akaun,
        nama: data.epbt.nama_pemilik || data.epbt.nama_syarikat,
        alamat: data.epbt.alamat_harta || data.epbt.alamat_premis,
        already_pointed: false,
        epbt: data.epbt,
        source: 'epbt',
      };
      await MdbgOffline.saveEpbtCache(state.module, {
        ...account,
        digits: String(account.no_akaun).replace(/[^0-9]/g, '').replace(/^0+/, '') || '0',
      });
    } else if (!item.epbt && !state.online) {
      const cached = await MdbgOffline.getEpbtCache(state.module, item.no_akaun);
      if (!cached?.epbt) {
        toast(t('epbtOff'));
        return;
      }
      account = cached;
    }

    state.draft = { ...(state.draft || {}), account, photoName: null };
    fillConfirmSummary();
    $('photoPreview').hidden = true;
    $('photoInput').value = '';
    openSheet('sheetConfirm');
  }

  async function savePoint() {
    const d = state.draft;
    if (!d?.account || d.lat == null) {
      toast(t('incomplete'));
      return;
    }

    const payload = {
      module: state.module,
      no_akaun: d.account.no_akaun,
      lat: d.lat,
      lng: d.lng,
      gambar_1: d.photoName || '',
      epbt: d.account.epbt || null,
      area: d.account.kawasan || null,
    };

    if (state.mode === 'edit' || d.editId) {
      return saveEdit();
    }

    if (!state.online) {
      await MdbgOffline.enqueue({ type: 'create', payload });
      toast(t('queuedNew'));
      closeSheets();
      return;
    }

    const { res, data } = await api('point_create.php', { method: 'POST', body: JSON.stringify(payload) });
    if (!res.ok || !data.ok) {
      toast(data.error || t('failSave'));
      return;
    }
      toast(t('saved'));
    closeSheets();
    state.mode = 'map';
    setNavActive('map');
    clearNearby();
  }

  async function saveEdit() {
    const d = state.draft;
    if (!d?.editId || d.lat == null) {
      toast(t('incomplete'));
      return;
    }
    const payload = {
      module: state.module,
      no_akaun: d.editId,
      lat: d.lat,
      lng: d.lng,
      fields: collectGisFields(),
    };
    if (!state.online) {
      await MdbgOffline.enqueue({ type: 'update', payload });
      toast(t('queued'));
      closeSheets();
      return;
    }
    const { res, data } = await api('point_update.php', { method: 'POST', body: JSON.stringify(payload) });
    if (!res.ok || !data.ok) {
      toast(data.error || t('failUpd'));
      return;
    }
    toast(t('gisSaved'));
    closeSheets();
    state.mode = 'map';
    setNavActive('map');
    clearNearby();
  }

  async function uploadEditPhoto(file) {
    if (!file || !state.draft) return;
    const slot = state.editPhotoSlot === 'gambar_2' ? 'gambar_2' : 'gambar_1';
    if (!state.online) {
      const reader = new FileReader();
      reader.onload = () => {
        state.draft.photos = state.draft.photos || {};
        state.draft.photos[slot] = { filename: file.name, url: reader.result };
        state.draft.photosDirty = true;
        state.draft.photosDirtySlots = { ...(state.draft.photosDirtySlots || {}), [slot]: true };
        state.draft.photoDataUrl = reader.result;
        renderPhotoSlots();
        toast(t('photoOff'));
      };
      reader.readAsDataURL(file);
      return;
    }
    const fd = new FormData();
    fd.append('photo', file);
    fd.append('module', state.module);
    fd.append('no_akaun', state.draft.editId || state.draft.account?.no_akaun || 'point');
    fd.append('slot', slot);
    const res = await fetch('api/upload_photo.php', { method: 'POST', body: fd, credentials: 'same-origin' });
    const data = await res.json();
    if (!data.ok) {
      toast(data.error || t('photoFail'));
      return;
    }
    state.draft.photos = state.draft.photos || {};
    state.draft.photos[slot] = {
      filename: data.filename,
      url: data.url || URL.createObjectURL(file),
    };
    state.draft.photosDirty = true;
    state.draft.photosDirtySlots = { ...(state.draft.photosDirtySlots || {}), [slot]: true };
    renderPhotoSlots();
    toast(t('photoOk'));
  }

  function clearEditPhoto(slot) {
    if (!state.draft) return;
    state.draft.photos = state.draft.photos || {};
    state.draft.photos[slot] = null;
    state.draft.photosDirty = true;
    state.draft.photosDirtySlots = { ...(state.draft.photosDirtySlots || {}), [slot]: true };
    renderPhotoSlots();
    toast(t('photoDeleted'));
  }

  async function uploadPhoto(file) {
    if (!file) return;
    if (!state.online) {
      const reader = new FileReader();
      reader.onload = () => {
        state.draft = { ...(state.draft || {}), photoDataUrl: reader.result, photoName: file.name };
        const img = $('photoPreview');
        img.src = reader.result;
        img.hidden = false;
        toast(t('photoOff'));
      };
      reader.readAsDataURL(file);
      return;
    }
    const fd = new FormData();
    fd.append('photo', file);
    fd.append('module', state.module);
    fd.append('no_akaun', state.draft?.account?.no_akaun || 'point');
    const res = await fetch('api/upload_photo.php', { method: 'POST', body: fd, credentials: 'same-origin' });
    const data = await res.json();
    if (!data.ok) {
      toast(data.error || t('photoFail'));
      return;
    }
    state.draft.photoName = data.filename;
    const img = $('photoPreview');
    img.src = URL.createObjectURL(file);
    img.hidden = false;
    toast(t('photoOk'));
  }

  async function searchAreas(q) {
    const box = $('areaResults');
    if (!state.online) {
      const packs = await MdbgOffline.listPacks();
      box.innerHTML = packs.filter((p) => p.module === state.module).map((p) =>
        `<div class="result-item"><strong>${p.area}</strong><small>${tf('downloadedPack', { n: p.pack?.count || 0 })}</small></div>`
      ).join('') || `<p class="muted">${t('noOfflinePack')}</p>`;
      return;
    }
    const { data } = await api(`areas.php?module=${state.module}&q=${encodeURIComponent(q)}`);
    const areas = data.areas || [];
    box.innerHTML = '';
    areas.forEach((a) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'result-item';
      btn.innerHTML = `<strong>${a.area_name}</strong><small>${tf('gisTapDl', { n: a.total })}</small>`;
      btn.addEventListener('click', () => downloadPack(a.area_name));
      box.appendChild(btn);
    });
  }

  async function downloadPack(area) {
    $('offlineStatus').textContent = tf('downloadingArea', { area });
    toast(t('downloading'));
    const { res, data } = await api(`offline_pack.php?module=${state.module}&area=${encodeURIComponent(area)}`);
    if (!res.ok || !data.ok) {
      toast(data.error || t('failDl'));
      return;
    }
    await MdbgOffline.savePack(state.module, area, data.pack);
    if (data.pack.bounds) {
      try {
        await cacheMapForBounds(data.pack.bounds, `${state.module}::${area.toUpperCase()}`);
      } catch (e) {
        toast(t('mapDlFail'));
      }
    }
    const digits = (data.pack.accounts || []).slice(0, 40).map((a) => a.digits).filter(Boolean);
    if (digits.length) {
      const pref = await api('prefetch_epbt.php', {
        method: 'POST',
        body: JSON.stringify({ module: state.module, accounts: digits }),
      });
      for (const acc of (pref.data.accounts || [])) {
        await MdbgOffline.saveEpbtCache(state.module, acc);
      }
    }
    if (data.pack.bounds) {
      state.map.fitBounds([
        [data.pack.bounds.south, data.pack.bounds.west],
        [data.pack.bounds.north, data.pack.bounds.east],
      ]);
    }
    $('offlineStatus').textContent = tf('packReadyCount', { area, n: data.pack.count });
    toast(`${t('packReady')}: ${area}. ${t('mapReady')}`);
    refreshOfflineStatus();
  }

  async function refreshOfflineStatus() {
    const packs = await MdbgOffline.listPacks();
    const queue = await MdbgOffline.listQueue();
    const maps = await MdbgOffline.listMapCaches();
    $('offlineStatus').textContent = tf('offlineStatusLine', {
      packs: packs.length, maps: maps.length, queue: queue.length,
    });
  }

  async function syncQueue() {
    if (!state.online) {
      toast(t('needOnline'));
      return;
    }
    const queue = await MdbgOffline.listQueue();
    let ok = 0;
    for (const item of queue) {
      try {
        if (item.payload?.photoDataUrl && !item.payload.gambar_1) {
          const up = await api('upload_photo.php', {
            method: 'POST',
            body: JSON.stringify({
              module: item.payload.module,
              no_akaun: item.payload.no_akaun,
              photo: item.payload.photoDataUrl,
            }),
          });
          if (up.data.ok) item.payload.gambar_1 = up.data.filename;
        }
        const path = item.type === 'update' ? 'point_update.php' : 'point_create.php';
        const { res, data } = await api(path, { method: 'POST', body: JSON.stringify(item.payload) });
        if (res.ok && data.ok) {
          await MdbgOffline.removeQueueItem(item.id);
          ok++;
        }
      } catch (e) { /* keep in queue */ }
    }
    toast(`${ok} ${t('synced')}`);
    refreshOfflineStatus();
  }

  function wireUi() {
    $('moduleTaksiran').addEventListener('click', () => setModule('taksiran'));
    $('moduleLicense').addEventListener('click', () => setModule('license'));
    $('moduleTaksiran').classList.add('active');
    $('moduleLicense').classList.remove('active');
    state.module = 'taksiran';

    document.querySelectorAll('[data-basemap]').forEach((btn) => {
      btn.addEventListener('click', () => setBasemap(btn.dataset.basemap));
    });

    $('btnFabToggle').addEventListener('click', () => {
      const box = $('fabCluster');
      const open = box.classList.toggle('open');
      $('btnFabToggle').setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    $('btnMapSearch').addEventListener('click', openMapSearch);
    $('btnLayers').addEventListener('click', () => openSheet('sheetLayers'));

    $('layerNdcdb').addEventListener('change', (e) => {
      toggleNdcdb(e.target.checked);
      toast(e.target.checked ? t('ndcdbOn') : t('ndcdbOff'));
    });

    $('btnCapture').addEventListener('click', () => $('photoInput').click());

    document.querySelectorAll('.bottom-nav button').forEach((btn) => {
      btn.addEventListener('click', () => {
        const nav = btn.dataset.nav;
        if (nav === 'map') { state.mode = 'map'; closeSheets(); clearNearby(); setNavActive('map'); }
        if (nav === 'add') dropHere();
        if (nav === 'edit') startEdit();
        if (nav === 'offline') startOffline();
        if (nav === 'settings') { setNavActive('settings'); openSheet('sheetSettings'); }
      });
    });

    $('btnLocate').addEventListener('click', () => locate(state.mode === 'add'));

    $('sheetBackdrop').addEventListener('click', closeSheets);

    document.querySelectorAll('[data-close]').forEach((b) => {
      b.addEventListener('click', () => {
        $(b.dataset.close).classList.remove('open');
        if (!document.querySelector('.sheet.open')) {
          $('sheetBackdrop').classList.remove('open');
          if (state.mode === 'edit' && state.draft?.editId) state.marker?.openTooltip?.();
        }
      });
    });

    $('btnPlaceOk').addEventListener('click', () => {
      if (!state.draft?.lat) return toast(t('needPoint'));
      if (state.mode === 'edit' && state.draft.editId) {
        if (state.draft.point) renderEditForm(state.draft.point);
        openSheet('sheetEditForm');
        return;
      }
      $('btnPlaceOk').textContent = t('pickAccount');
      openSheet('sheetAccount');
      $('accountQuery').value = '';
      $('accountResults').innerHTML = '';
      $('accountQuery').focus();
    });

    $('mapSearchQuery').addEventListener('input', (e) => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => searchMap(e.target.value), 280);
    });
    $('mapSearchQuery').addEventListener('keydown', (e) => {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      $('mapSearchResults')?.querySelector('.result-item')?.click();
    });
    $('accountQuery').addEventListener('input', (e) => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => searchAccounts(e.target.value, $('accountResults')), 280);
    });
    $('editQuery').addEventListener('input', (e) => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(async () => {
        const q = e.target.value.trim();
        if (q.length < 2) return;
        let results = [];
        if (state.online) {
          const { data } = await api(`search_accounts.php?module=${state.module}&q=${encodeURIComponent(q)}`);
          results = (data.results || []).filter((r) => r.already_pointed && r.lat != null);
        } else {
          results = (await MdbgOffline.searchLocal(state.module, q)).filter((r) => r.lat != null);
        }
        renderResults($('editResults'), results, (item) => pickAccount(item));
      }, 280);
    });

    $('btnSavePoint').addEventListener('click', savePoint);
    $('btnSaveEdit').addEventListener('click', saveEdit);
    $('photoInput').addEventListener('change', (e) => uploadPhoto(e.target.files?.[0]));
    $('btnAddGambar1').addEventListener('click', () => {
      state.editPhotoSlot = 'gambar_1';
      $('editPhotoInput').value = '';
      $('editPhotoInput').click();
    });
    $('btnAddGambar2').addEventListener('click', () => {
      state.editPhotoSlot = 'gambar_2';
      $('editPhotoInput').value = '';
      $('editPhotoInput').click();
    });
    $('btnDelGambar1').addEventListener('click', () => clearEditPhoto('gambar_1'));
    $('btnDelGambar2').addEventListener('click', () => clearEditPhoto('gambar_2'));
    $('editPhotoInput').addEventListener('change', (e) => uploadEditPhoto(e.target.files?.[0]));

    $('areaQuery').addEventListener('input', (e) => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => searchAreas(e.target.value), 280);
    });
    $('btnDownloadView').addEventListener('click', async () => {
      if (!state.online) return toast(t('needOnline'));
      const b = state.map.getBounds();
      const bounds = {
        south: b.getSouth(), west: b.getWest(),
        north: b.getNorth(), east: b.getEast(),
      };
      toast(t('mapDl'));
      try {
        const r = await cacheMapForBounds(bounds, `view::${Date.now()}`);
        toast(`${t('mapReady')} (${r.lots} lot)`);
      } catch (e) {
        toast(t('mapDlFail'));
      }
      refreshOfflineStatus();
    });
    $('btnSyncQueue').addEventListener('click', syncQueue);
    $('btnLogout').addEventListener('click', async () => {
      await api('logout.php', { method: 'POST', body: '{}' });
      location.href = 'index';
    });

    document.querySelectorAll('[data-lang]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.lang = btn.dataset.lang;
        localStorage.setItem('mdbg_point_lang', state.lang);
        applyI18n();
      });
    });

    const persistSettings = () => {
      localStorage.setItem('mdbg_point_settings', JSON.stringify(state.settings));
    };
    const applyWakeLock = async (on) => {
      try {
        if (on && navigator.wakeLock) {
          state.wakeLock = await navigator.wakeLock.request('screen');
        } else {
          await state.wakeLock?.release?.();
          state.wakeLock = null;
        }
      } catch (e) { /* ignore */ }
    };
    try {
      const saved = JSON.parse(localStorage.getItem('mdbg_point_settings') || 'null');
      if (saved && typeof saved === 'object') state.settings = { ...state.settings, ...saved };
    } catch (e) { /* ignore */ }
    $('optKeepAwake').checked = !!state.settings.keepAwake;
    $('optNearby').checked = state.settings.nearby !== false;
    $('optGps').checked = state.settings.gps !== false;
    $('optAutosync').checked = state.settings.autosync !== false;
    state.ndcdbOn = !!state.settings.ndcdb;
    $('layerNdcdb').checked = state.ndcdbOn;
    applyNdcdbVisibility();
    if (state.settings.keepAwake) applyWakeLock(true);

    $('optKeepAwake').addEventListener('change', (e) => {
      state.settings.keepAwake = e.target.checked;
      persistSettings();
      applyWakeLock(e.target.checked);
    });
    $('optNearby').addEventListener('change', (e) => {
      state.settings.nearby = e.target.checked;
      persistSettings();
      if (!e.target.checked) clearNearby();
      else if (state.draft?.lat) loadNearby(state.draft.lat, state.draft.lng);
    });
    $('optGps').addEventListener('change', (e) => {
      state.settings.gps = e.target.checked;
      persistSettings();
    });
    $('optAutosync').addEventListener('change', (e) => {
      state.settings.autosync = e.target.checked;
      persistSettings();
    });
    $('btnInstallApp')?.addEventListener('click', () => window.MdbgPwa?.show());

    window.addEventListener('online', () => {
      setOnline(true);
      applyNdcdbVisibility();
      if (state.settings.autosync) syncQueue();
    });
    window.addEventListener('offline', () => {
      setOnline(false);
      applyNdcdbVisibility();
    });
    setOnline(navigator.onLine);
    applyI18n();
  }

  document.addEventListener('DOMContentLoaded', () => {
    initMap();
    wireUi();
  });
})();
