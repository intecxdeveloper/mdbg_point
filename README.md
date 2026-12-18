# MDBG Point

Phone-first field pointing **PWA** for **Taksiran** and **Lesen**, sibling to SmartCity New.

- Same login DB as SmartCity New (`administrator.admin_user` / `staff.authority_user`)
- Same MDBGIS Pro logo / brand navy
- Satellite basemap by default (switch: Satelit / Jalan / Terrain)
- Lot NDCDB overlay (`MDBG:LOT_NDCDB_MDBG`) via GeoServer WMS — same helper as smartcity_new
- Writes points into `assessment.penilaian_shp` and `lesen.pelesenan_shp` (PostGIS)
- Looks up account details from ePBT (`get_penilaian_epbt.php` / `get_pelesenan_epbt.php`)
- Offline packs by kawasan/kampung + sync queue
- Photos saved under `/smartx_mdbg_img/sma` and `/sml` for SmartCity display
- Installable PWA (`manifest.webmanifest` + `sw.js`)

## Test URL

- Local: http://localhost/mdbg_point/app
- Server: http://175.139.242.50/mdbg_point/app

## Flow

1. Log in with SmartCity credentials  
2. Choose **Taksiran** or **Lesen**  
3. **Titik baru** → GPS / map tap → drag marker → OK  
4. Search ePBT account (already-pointed accounts are greyed out)  
5. Optional photo → Save (appears in SmartCity GIS)  
6. **Edit** to move an existing point  
7. **Offline** → download kawasan (e.g. KAMPUNG SERI MARIAH) before site visit  

Does **not** modify code inside `smartcity_new` or `epbtMDBG`.
