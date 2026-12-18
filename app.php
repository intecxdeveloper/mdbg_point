<?php
$config = require __DIR__ . '/config.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($config['session_name']);
    session_set_cookie_params(['lifetime' => $config['session_lifetime'], 'path' => $config['base_path'], 'httponly' => true, 'samesite' => 'Lax', 'secure' => mdbg_point_is_https()]);
    session_start();
}
if (empty($_SESSION['user'])) {
    header('Location: ' . $config['base_path'] . '/index');
    exit;
}
$user = $_SESSION['user'];
$wmsUrl = '/geoserver/MDBG/wms';
$lotNdcdb = $config['wms_layers']['lot_ndcdb'] ?? 'MDBG:LOT_NDCDB_MDBG';
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <meta name="theme-color" content="#0F4C81">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="mobile-web-app-capable" content="yes">
  <link rel="manifest" href="/mdbg_point/manifest.webmanifest">
  <link rel="apple-touch-icon" href="/mdbg_point/assets/icons/icon-192.png">
  <link rel="icon" type="image/png" sizes="192x192" href="/mdbg_point/assets/icons/icon-192.png">
  <link rel="icon" type="image/png" sizes="512x512" href="/mdbg_point/assets/icons/icon-512.png">
  <title>MDBG Point</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
  <div class="app" id="app"
       data-user="<?= htmlspecialchars($user['name'] ?? $user['email'], ENT_QUOTES) ?>"
       data-email="<?= htmlspecialchars($user['email'], ENT_QUOTES) ?>"
       data-wms="<?= htmlspecialchars($wmsUrl, ENT_QUOTES) ?>"
       data-lot-ndcdb="<?= htmlspecialchars($lotNdcdb, ENT_QUOTES) ?>">

    <div class="map-wrap">
      <div id="map"></div>

      <div class="app-top">
        <div class="top-card">
          <div class="who">
            <img src="assets/icons/logo.png" alt="">
            <div>
              <strong>MDBG Point</strong>
              <span id="userLabel"><?= htmlspecialchars($user['name'] ?? $user['email']) ?></span>
            </div>
          </div>
          <div class="module-seg" role="group" aria-label="Modul">
            <button type="button" class="active" id="moduleTaksiran" data-i18n="taksiran">Taksiran</button>
            <button type="button" id="moduleLicense" data-i18n="license">Lesen</button>
          </div>
        </div>

        <div class="tool-row">
          <span class="status-pill" id="netChip"><span class="status-dot on" id="netDot"></span><span id="netText">Online</span></span>
          <div class="fab-cluster" id="fabCluster">
            <button type="button" class="fab-search" id="btnMapSearch" title="Cari" data-tip="Cari" data-i18n-tip="mapSearch">
              <span class="fab-ico search" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.2"/><path d="M16.2 16.2L21 21"/></svg>
              </span>
            </button>
            <button type="button" class="fab-toggle" id="btnFabToggle" aria-expanded="false" title="Alat" data-i18n-tip="tools">
              <svg viewBox="0 0 24 24"><path d="M8 5h8M8 12h8M8 19h8"/></svg>
            </button>
            <div class="fab-menu">
              <button type="button" class="fab-item" id="btnLayers">
                <span class="fab-ico layers" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M12 3.2l8.5 4.6-8.5 4.6L3.5 7.8 12 3.2z"/><path d="M5 12.2l7 3.8 7-3.8"/><path d="M5 16.4l7 3.8 7-3.8"/></svg>
                </span>
                <span class="fab-label" data-i18n="layers">Peta &amp; layer</span>
              </button>
              <button type="button" class="fab-item" id="btnLocate">
                <span class="fab-ico locate" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M12 2.6l8 18.2-1.5.6-6.5-3.1-6.5 3.1-1.5-.6 8-18.2z"/></svg>
                </span>
                <span class="fab-label" data-i18n="locate">Arah saya</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <nav class="bottom-nav" aria-label="Navigasi">
      <button type="button" class="active" data-nav="map" data-tip="Peta" data-i18n-tip="navMap" title="Peta">
        <span class="dock-ico map">
          <svg viewBox="0 0 24 24"><path d="M4.2 6.4l5.3-2.2 5.4 2.2 4.9-1.8v13.2l-4.9 2.2-5.4-2.2-5.3 2.2V6.4z"/><path d="M9.5 4.2v13.2M14.9 6.4v13.2"/></svg>
        </span>
      </button>
      <button type="button" data-nav="edit" data-tip="Edit" data-i18n-tip="navEdit" title="Edit">
        <span class="dock-ico edit">
          <svg viewBox="0 0 24 24"><path d="M4.4 19.6h3.8L19 8.8a2 2 0 00-2.8-2.8L5.4 16.8v2.8z"/><path d="M13.4 6.8l3.1 3.1"/></svg>
        </span>
      </button>
      <button type="button" class="nav-plus" data-nav="add" data-tip="Titik di sini" data-i18n-tip="drop" title="Titik di sini">
        <span class="dock-ico plus">
          <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
        </span>
      </button>
      <button type="button" data-nav="offline" data-tip="Offline" data-i18n-tip="navOffline" title="Offline">
        <span class="dock-ico off">
          <svg viewBox="0 0 24 24"><path d="M12 4.2v10.6"/><path d="M8.4 11.2L12 14.8l3.6-3.6"/><path d="M5.2 19h13.6"/></svg>
        </span>
      </button>
      <button type="button" data-nav="settings" data-tip="Tetapan" data-i18n-tip="settings" title="Tetapan">
        <span class="dock-ico settings">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 13a7.4 7.4 0 000-2l1.8-1.4-1.7-2.8-2.1.8a7.6 7.6 0 00-1.8-1.1L15.2 4h-3.2l-.4 2.5c-.7.3-1.3.6-1.8 1.1l-2.1-.8-1.7 2.8L7.8 11a7.4 7.4 0 000 2l-1.8 1.4 1.7 2.8 2.1-.8c.5.5 1.1.8 1.8 1.1l.4 2.5h3.2l.4-2.5c.7-.3 1.3-.6 1.8-1.1l2.1.8 1.7-2.8L19.4 13z"/></svg>
        </span>
      </button>
    </nav>
  </div>

  <div class="sheet-backdrop" id="sheetBackdrop"></div>

  <div class="sheet" id="sheetMapSearch">
    <div class="sheet-handle"></div>
    <span class="step-chip" data-i18n="mapSearch">Cari</span>
    <h2 data-i18n="mapSearchTitle">Cari lokasi</h2>
    <p class="muted" data-i18n="mapSearchLead">Taman, nombor akaun, jalan atau tempat — peta akan zum ke situ.</p>
    <label class="field">
      <span data-i18n="mapSearchLabel">Cari taman / akaun / tempat</span>
      <input id="mapSearchQuery" type="search" placeholder="Contoh: Taman Seri Mariah atau 34468" autocomplete="off" inputmode="search" data-i18n-placeholder="mapSearchPh">
    </label>
    <div id="mapSearchResults" class="result-list"></div>
    <div class="sheet-actions">
      <button class="btn btn-ghost" type="button" data-close="sheetMapSearch" data-i18n="close">Tutup</button>
    </div>
  </div>

  <div class="sheet" id="sheetLayers">
    <div class="sheet-handle"></div>
    <span class="step-chip" data-i18n="mapChip">Peta</span>
    <h2 data-i18n="layersTitle">Basemap &amp; layer</h2>
    <p class="muted" data-i18n="layersLead">Tukar peta asas atau hidupkan lot NDCDB.</p>
    <div class="basemap-bar" role="group" aria-label="Basemap">
      <button type="button" data-basemap="satellite" class="active" data-i18n="sat">Satelit</button>
      <button type="button" data-basemap="streets" data-i18n="streets">Jalan</button>
      <button type="button" data-basemap="terrain" data-i18n="terrain">Terrain</button>
    </div>
    <div class="option-row">
      <div>
        <strong data-i18n="lotNdcdb">Lot NDCDB</strong>
        <small data-i18n="ndcdbHelp">Sempadan lot kadaster</small>
      </div>
      <label class="layer-toggle" style="box-shadow:none;padding:6px 10px">
        <input type="checkbox" id="layerNdcdb">
        <span class="swatch" aria-hidden="true"></span>
      </label>
    </div>
    <div class="sheet-actions">
      <button class="btn btn-primary" type="button" data-close="sheetLayers" data-i18n="done">Selesai</button>
    </div>
  </div>

  <div class="sheet" id="sheetSettings">
    <div class="sheet-handle"></div>
    <span class="step-chip" data-i18n="settings">Tetapan</span>
    <h2 data-i18n="settingsTitle">Profil &amp; tetapan</h2>
    <div class="profile-card">
      <img src="assets/icons/logo.png" alt="">
      <div>
        <strong id="profileName"><?= htmlspecialchars($user['name'] ?? $user['email']) ?></strong>
        <small id="profileEmail"><?= htmlspecialchars($user['email']) ?></small>
      </div>
    </div>
    <div class="option-row">
      <div>
        <strong data-i18n="language">Bahasa</strong>
        <small data-i18n="languageHelp">Antara muka BM / English</small>
      </div>
      <div class="lang-seg" role="group">
        <button type="button" data-lang="ms" class="active">BM</button>
        <button type="button" data-lang="en">EN</button>
      </div>
    </div>
    <div class="option-row">
      <div>
        <strong data-i18n="keepAwake">Kekalkan skrin hidup</strong>
        <small data-i18n="keepAwakeHelp">Elak skrin padam semasa lapangan</small>
      </div>
      <label class="switch"><input type="checkbox" id="optKeepAwake"><span></span></label>
    </div>
    <div class="option-row">
      <div>
        <strong data-i18n="nearbyOpt">Titik bersebelahan</strong>
        <small data-i18n="nearbyHelp">Tunjuk titik dalam 500 m</small>
      </div>
      <label class="switch"><input type="checkbox" id="optNearby" checked><span></span></label>
    </div>
    <div class="option-row">
      <div>
        <strong data-i18n="gpsOpt">GPS ketepatan tinggi</strong>
        <small data-i18n="gpsHelp">Lebih tepat, guna lebih bateri</small>
      </div>
      <label class="switch"><input type="checkbox" id="optGps" checked><span></span></label>
    </div>
    <div class="option-row">
      <div>
        <strong data-i18n="autosync">Segerak auto</strong>
        <small data-i18n="autosyncHelp">Hantar giliran offline bila online</small>
      </div>
      <label class="switch"><input type="checkbox" id="optAutosync" checked><span></span></label>
    </div>
    <div class="option-row">
      <div>
        <strong data-i18n="installApp">Tambah ke skrin utama</strong>
        <small data-i18n="installHelp">Pasang seperti aplikasi telefon</small>
      </div>
      <button type="button" class="btn btn-ghost" id="btnInstallApp" data-i18n="installNow" style="flex:0;min-width:auto;padding:8px 12px">Pasang</button>
    </div>
    <div class="sheet-actions">
      <button class="btn btn-ghost" type="button" data-close="sheetSettings" data-i18n="close">Tutup</button>
      <button class="btn btn-danger" type="button" id="btnLogout" data-i18n="logout">Log keluar</button>
    </div>
  </div>

  <div class="sheet" id="sheetPlace">
    <div class="sheet-handle"></div>
    <span class="step-chip" data-i18n="step1">Langkah 1</span>
    <h2 data-i18n="placeTitle">Sahkan lokasi</h2>
    <p class="muted" data-i18n="placeLead">Seret penanda ke kedudukan tepat, kemudian teruskan.</p>
    <div id="coordLabel" class="coord-mono"></div>
    <div class="sheet-actions">
      <button class="btn btn-ghost" type="button" data-close="sheetPlace" data-i18n="cancel">Batal</button>
      <button class="btn btn-primary" type="button" id="btnPlaceOk" data-i18n="pickAccount">Pilih akaun</button>
    </div>
  </div>

  <div class="sheet" id="sheetAccount">
    <div class="sheet-handle"></div>
    <span class="step-chip" data-i18n="step2">Langkah 2</span>
    <h2 id="accountSheetTitle" data-i18n="accountTitle">Pilih akaun ePBT</h2>
    <p class="muted" data-i18n="accountLead">Cari semua akaun ePBT (bukan hanya yang sudah dalam GIS). Akaun yang sudah dipoint dikelabukan.</p>
    <label class="field">
      <span data-i18n="searchAccount">Cari akaun / nama / alamat</span>
      <input id="accountQuery" type="search" placeholder="Contoh: 34468 atau nama pemilik" autocomplete="off" inputmode="search" data-i18n-placeholder="searchPh">
    </label>
    <div id="accountResults" class="result-list"></div>
    <div class="sheet-actions">
      <button class="btn btn-ghost" type="button" data-close="sheetAccount" data-i18n="back">Kembali</button>
    </div>
  </div>

  <div class="sheet" id="sheetConfirm">
    <div class="sheet-handle"></div>
    <span class="step-chip" data-i18n="step3">Langkah 3</span>
    <h2 data-i18n="saveTitle">Simpan titik</h2>
    <p class="muted" id="confirmSummary"></p>
    <div class="photo-box">
      <p class="muted" style="margin:0 0 10px" data-i18n="photoHelp">Gambar lokasi (pilihan) — akan dipaparkan dalam popup SmartCity</p>
      <input type="file" id="photoInput" accept="image/*" capture="environment">
      <button type="button" class="photo-capture" id="btnCapture" data-i18n="capture">Ambil / pilih gambar</button>
      <img id="photoPreview" alt="" hidden>
    </div>
    <div class="sheet-actions">
      <button class="btn btn-ghost" type="button" data-close="sheetConfirm" data-i18n="cancel">Batal</button>
      <button class="btn btn-primary" type="button" id="btnSavePoint" data-i18n="saveSmart">Simpan ke SmartCity</button>
    </div>
  </div>

  <div class="sheet" id="sheetEdit">
    <div class="sheet-handle"></div>
    <h2 data-i18n="editTitle">Edit titik GIS</h2>
    <p class="muted" data-i18n="editLead">Cari akaun. Peta akan zum ke titik — ketik penanda untuk buka borang edit.</p>
    <label class="field">
      <span data-i18n="searchAkaun">Cari akaun</span>
      <input id="editQuery" type="search" placeholder="Nombor akaun" autocomplete="off" data-i18n-placeholder="akaunPh">
    </label>
    <div id="editResults" class="result-list"></div>
    <div class="sheet-actions">
      <button class="btn btn-ghost" type="button" data-close="sheetEdit" data-i18n="close">Tutup</button>
    </div>
  </div>

  <div class="sheet sheet-tall" id="sheetEditForm">
    <div class="sheet-handle"></div>
    <span class="step-chip" data-i18n="navEdit">Edit</span>
    <h2 id="editFormTitle">Data titik GIS</h2>
    <p class="muted" data-i18n="editFormLead">Semua medan dari pangkalan GIS. Seret penanda pada peta untuk tukar lokasi.</p>
    <div id="editCoord" class="coord-mono"></div>
    <div id="editFields" class="edit-form"></div>
    <div class="edit-sec" data-i18n="photos">Gambar lokasi</div>
    <div class="photo-slots">
      <div class="photo-slot" data-slot="gambar_1">
        <strong data-i18n="photo1">Gambar 1</strong>
        <img id="imgGambar1" alt="">
        <p class="muted photo-empty" id="emptyGambar1" data-i18n="noPhoto">Tiada gambar</p>
        <div class="photo-slot-actions">
          <button type="button" class="btn btn-ghost" id="btnAddGambar1" data-i18n="addPhoto">Tambah / ganti</button>
          <button type="button" class="btn btn-danger" id="btnDelGambar1" data-i18n="delPhoto">Padam</button>
        </div>
      </div>
      <div class="photo-slot" data-slot="gambar_2">
        <strong data-i18n="photo2">Gambar 2</strong>
        <img id="imgGambar2" alt="">
        <p class="muted photo-empty" id="emptyGambar2" data-i18n="noPhoto">Tiada gambar</p>
        <div class="photo-slot-actions">
          <button type="button" class="btn btn-ghost" id="btnAddGambar2" data-i18n="addPhoto">Tambah / ganti</button>
          <button type="button" class="btn btn-danger" id="btnDelGambar2" data-i18n="delPhoto">Padam</button>
        </div>
      </div>
    </div>
    <input type="file" id="editPhotoInput" accept="image/*" capture="environment">
    <div class="sheet-actions">
      <button class="btn btn-ghost" type="button" data-close="sheetEditForm" data-i18n="cancel">Batal</button>
      <button class="btn btn-primary" type="button" id="btnSaveEdit" data-i18n="saveGis">Simpan GIS</button>
    </div>
  </div>

  <div class="sheet" id="sheetOffline">
    <div class="sheet-handle"></div>
    <h2 data-i18n="offlineTitle">Mod offline</h2>
    <p class="muted" data-i18n="offlineLead">Muat turun akaun, peta satelit dan lot NDCDB sebelum ke lapangan.</p>
    <label class="field">
      <span data-i18n="searchArea">Cari kawasan / kampung</span>
      <input id="areaQuery" type="search" placeholder="KAMPUNG SERI MARIAH" autocomplete="off">
    </label>
    <div id="areaResults" class="result-list"></div>
    <div id="offlineStatus" class="muted" style="margin-top:10px"></div>
    <div class="sheet-actions">
      <button class="btn btn-primary" type="button" id="btnDownloadView" data-i18n="dlMapView">Muat peta skrin ini</button>
      <button class="btn btn-ghost" type="button" id="btnSyncQueue" data-i18n="sync">Segerakkan</button>
      <button class="btn btn-ghost" type="button" data-close="sheetOffline" data-i18n="close">Tutup</button>
    </div>
  </div>

  <div class="toast" id="toast"></div>

  <script src="assets/vendor/leaflet/leaflet.js"></script>
  <script src="assets/js/leaflet-wms.js"></script>
  <script src="assets/js/offline.js"></script>
  <script src="assets/js/pwa-install.js"></script>
  <script src="assets/js/app.js"></script>
  <script>
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('/mdbg_point/sw.js', { scope: '/mdbg_point/' }).catch(() => {});
    }
  </script>
</body>
</html>
