/**
 * Lot NDCDB / WMS helpers — adapted from smartcity_new leaflet-wms-helpers.
 * Viewport GetMap keeps MDBG:LOT_NDCDB_MDBG visible at high zoom.
 */
window.MdbgLeafletWms = (function () {
  const DEFAULT_MAX_ZOOM = 24;
  const NDCDB_NATIVE_ZOOM = 20;
  const NDCDB_MAX_ZOOM = 28;

  function baseTileWmsOptions(extra) {
    return Object.assign({
      format: 'image/png',
      transparent: true,
      version: '1.1.1',
      tiled: true,
      uppercase: true,
      maxZoom: DEFAULT_MAX_ZOOM,
      maxNativeZoom: DEFAULT_MAX_ZOOM,
      minZoom: 0,
      updateWhenIdle: false,
      updateWhenZooming: true,
      keepBuffer: 6,
    }, extra || {});
  }

  function createTileWms(url, layerName, styles, extra) {
    return L.tileLayer.wms(url, Object.assign(baseTileWmsOptions(extra), {
      layers: layerName,
      styles: styles || '',
    }));
  }

  function createViewportWmsLayer(map, url, layerName, styles, options) {
    const opts = options || {};
    const group = L.layerGroup();
    let overlay = null;
    let requestId = 0;
    let debounceTimer = null;
    let attached = false;
    const opacity = opts.opacity == null ? 0.95 : opts.opacity;

    function projectedBbox(bounds) {
      const crs = map.options.crs || L.CRS.EPSG3857;
      const sw = crs.project(bounds.getSouthWest());
      const ne = crs.project(bounds.getNorthEast());
      return [
        Math.min(sw.x, ne.x),
        Math.min(sw.y, ne.y),
        Math.max(sw.x, ne.x),
        Math.max(sw.y, ne.y),
      ].join(',');
    }

    function refresh() {
      if (!attached || !map) return;
      const size = map.getSize();
      const bounds = map.getBounds();
      if (!size.x || !size.y || !bounds.isValid()) return;

      const id = ++requestId;
      const width = Math.min(2048, Math.max(512, Math.round(size.x)));
      const height = Math.min(2048, Math.max(512, Math.round(size.y)));
      const params = new URLSearchParams({
        SERVICE: 'WMS',
        VERSION: '1.1.1',
        REQUEST: 'GetMap',
        FORMAT: 'image/png',
        TRANSPARENT: 'TRUE',
        LAYERS: layerName,
        STYLES: styles || '',
        SRS: 'EPSG:3857',
        WIDTH: String(width),
        HEIGHT: String(height),
        BBOX: projectedBbox(bounds),
      });

      if (opts.params) {
        Object.keys(opts.params).forEach((key) => {
          params.set(key, String(opts.params[key]));
        });
      }

      const separator = String(url).includes('?') ? '&' : '?';
      const imageUrl = `${url}${separator}${params.toString()}&_=${Date.now()}`;
      const next = L.imageOverlay(imageUrl, bounds, {
        opacity,
        interactive: false,
        className: opts.className || 'mdbg-viewport-wms',
        pane: opts.pane || 'overlayPane',
        zIndex: opts.zIndex || 450,
      });

      const settle = function () {
        if (id !== requestId || !attached) {
          try { group.removeLayer(next); } catch (e) { /* ignore */ }
          return;
        }
        if (overlay && overlay !== next) {
          try { group.removeLayer(overlay); } catch (e) { /* ignore */ }
        }
        overlay = next;
      };

      next.once('load', settle);
      next.once('error', () => {
        try { group.removeLayer(next); } catch (e) { /* ignore */ }
      });
      group.addLayer(next);
      window.setTimeout(settle, 3000);
    }

    function scheduleRefresh() {
      window.clearTimeout(debounceTimer);
      debounceTimer = window.setTimeout(refresh, opts.debounceMs || 80);
    }

    group.on('add', () => {
      attached = true;
      map.on('moveend', scheduleRefresh);
      map.on('zoomend', scheduleRefresh);
      map.on('resize', scheduleRefresh);
      refresh();
    });

    group.on('remove', () => {
      attached = false;
      map.off('moveend', scheduleRefresh);
      map.off('zoomend', scheduleRefresh);
      map.off('resize', scheduleRefresh);
      window.clearTimeout(debounceTimer);
      overlay = null;
      requestId += 1;
    });

    group.redraw = refresh;
    return group;
  }

  function createNdcdbLayer(map, url, options) {
    const opts = options || {};
    const layerName = opts.layers || 'MDBG:LOT_NDCDB_MDBG';
    const styles = opts.styles || '';
    opts.className = opts.className || 'mdbg-ndcdb-wms';

    if (opts.useViewport !== false) {
      return createViewportWmsLayer(map, url, layerName, styles, opts);
    }

    return L.tileLayer.wms(url, baseTileWmsOptions(Object.assign({
      layers: layerName,
      styles,
      opacity: opts.opacity == null ? 0.95 : opts.opacity,
      tiled: false,
      maxZoom: NDCDB_MAX_ZOOM,
      maxNativeZoom: opts.maxNativeZoom != null ? opts.maxNativeZoom : NDCDB_NATIVE_ZOOM,
      className: opts.className || 'mdbg-ndcdb-wms',
      zIndex: opts.zIndex || 450,
      errorTileUrl: opts.errorTileUrl || undefined,
    }, opts.params || {})));
  }

  function applyMapMaxZoom(map, maxZoom) {
    const zoom = maxZoom || DEFAULT_MAX_ZOOM;
    if (map && map.setMaxZoom) map.setMaxZoom(zoom);
    if (map && map.options) map.options.maxZoom = zoom;
    return zoom;
  }

  return {
    DEFAULT_MAX_ZOOM,
    NDCDB_MAX_ZOOM,
    NDCDB_NATIVE_ZOOM,
    LAYER_LOT_NDCDB: 'MDBG:LOT_NDCDB_MDBG',
    baseTileWmsOptions,
    createTileWms,
    createViewportWmsLayer,
    createNdcdbLayer,
    applyMapMaxZoom,
  };
})();
