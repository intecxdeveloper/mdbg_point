/* IndexedDB helpers for offline packs + sync queue */
const MdbgOffline = (() => {
  const DB_NAME = 'mdbg_point_db';
  const DB_VER = 2;

  function openDb() {
    return new Promise((resolve, reject) => {
      const req = indexedDB.open(DB_NAME, DB_VER);
      req.onupgradeneeded = () => {
        const db = req.result;
        if (!db.objectStoreNames.contains('packs')) db.createObjectStore('packs', { keyPath: 'key' });
        if (!db.objectStoreNames.contains('queue')) db.createObjectStore('queue', { keyPath: 'id', autoIncrement: true });
        if (!db.objectStoreNames.contains('epbt')) db.createObjectStore('epbt', { keyPath: 'key' });
        if (!db.objectStoreNames.contains('mapcache')) db.createObjectStore('mapcache', { keyPath: 'key' });
      };
      req.onsuccess = () => resolve(req.result);
      req.onerror = () => reject(req.error);
    });
  }

  async function withStore(store, mode, fn) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
      const tx = db.transaction(store, mode);
      const st = tx.objectStore(store);
      const result = fn(st);
      tx.oncomplete = () => resolve(result);
      tx.onerror = () => reject(tx.error);
    });
  }

  async function savePack(module, area, pack) {
    const key = `${module}::${area.toUpperCase()}`;
    await withStore('packs', 'readwrite', (st) => st.put({ key, module, area, pack, savedAt: Date.now() }));
    return key;
  }

  async function listPacks() {
    const db = await openDb();
    return new Promise((resolve, reject) => {
      const tx = db.transaction('packs', 'readonly');
      const req = tx.objectStore('packs').getAll();
      req.onsuccess = () => resolve(req.result || []);
      req.onerror = () => reject(req.error);
    });
  }

  async function getPack(module, area) {
    const key = `${module}::${area.toUpperCase()}`;
    const db = await openDb();
    return new Promise((resolve, reject) => {
      const tx = db.transaction('packs', 'readonly');
      const req = tx.objectStore('packs').get(key);
      req.onsuccess = () => resolve(req.result || null);
      req.onerror = () => reject(req.error);
    });
  }

  async function searchLocal(module, query) {
    const packs = await listPacks();
    const q = (query || '').toLowerCase();
    const out = [];
    for (const p of packs) {
      if (p.module !== module) continue;
      for (const a of (p.pack?.accounts || [])) {
        const hay = `${a.no_akaun} ${a.nama} ${a.alamat} ${a.kawasan}`.toLowerCase();
        if (!q || hay.includes(q)) out.push({ ...a, offline_pack: p.area });
      }
    }
    return out.slice(0, 40);
  }

  async function saveEpbtCache(module, account) {
    const key = `${module}::${account.digits || account.no_akaun}`;
    await withStore('epbt', 'readwrite', (st) => st.put({ key, module, account, savedAt: Date.now() }));
  }

  async function getEpbtCache(module, noAkaun) {
    const digits = String(noAkaun).replace(/[^0-9]/g, '').replace(/^0+/, '') || '0';
    const key = `${module}::${digits}`;
    const db = await openDb();
    return new Promise((resolve, reject) => {
      const tx = db.transaction('epbt', 'readonly');
      const req = tx.objectStore('epbt').get(key);
      req.onsuccess = () => resolve(req.result?.account || null);
      req.onerror = () => reject(req.error);
    });
  }

  async function enqueue(action) {
    await withStore('queue', 'readwrite', (st) => st.add({ ...action, createdAt: Date.now(), status: 'pending' }));
  }

  async function listQueue() {
    const db = await openDb();
    return new Promise((resolve, reject) => {
      const tx = db.transaction('queue', 'readonly');
      const req = tx.objectStore('queue').getAll();
      req.onsuccess = () => resolve(req.result || []);
      req.onerror = () => reject(req.error);
    });
  }

  async function removeQueueItem(id) {
    await withStore('queue', 'readwrite', (st) => st.delete(id));
  }

  async function saveMapCache(key, payload) {
    await withStore('mapcache', 'readwrite', (st) => st.put({
      key,
      bounds: payload.bounds || null,
      geojson: payload.geojson || null,
      tiles: payload.tiles || 0,
      savedAt: Date.now(),
    }));
  }

  async function listMapCaches() {
    const db = await openDb();
    return new Promise((resolve, reject) => {
      const tx = db.transaction('mapcache', 'readonly');
      const req = tx.objectStore('mapcache').getAll();
      req.onsuccess = () => resolve(req.result || []);
      req.onerror = () => reject(req.error);
    });
  }

  async function mergedNdcdb() {
    const packs = await listMapCaches();
    const features = [];
    for (const p of packs) {
      for (const f of (p.geojson?.features || [])) features.push(f);
    }
    return { type: 'FeatureCollection', features };
  }

  return {
    savePack, listPacks, getPack, searchLocal,
    saveEpbtCache, getEpbtCache, enqueue, listQueue, removeQueueItem,
    saveMapCache, listMapCaches, mergedNdcdb,
  };
})();
