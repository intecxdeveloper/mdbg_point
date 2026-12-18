<?php
/**
 * MDBG Point — field pointing PWA for SmartCity assessment & license.
 * Sibling app: does not modify smartcity_new or epbtMDBG.
 */

declare(strict_types=1);

if (!function_exists('mdbg_point_is_https')) {
    function mdbg_point_is_https(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        if ((string)($_SERVER['SERVER_PORT'] ?? '') === '443') {
            return true;
        }
        return strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }
}

return [
    'app_name' => 'MDBG Point',
    'brand' => 'MDBGIS Pro',
    'base_path' => '/mdbg_point',

    // Same Postgres DB as smartcity_new (read/write penilaian_shp & pelesenan_shp)
    'db' => [
        'host' => '127.0.0.1',
        'port' => '5432',
        'name' => 'mdbg',
        'user' => 'postgres',
        'pass' => 'postgres',
    ],

    // ePBT account detail APIs (read-only HTTP — no code changes there)
    'epbt_base' => 'http://localhost/epbtMDBG',
    'epbt_penilaian' => 'http://localhost/epbtMDBG/get_penilaian_epbt.php',
    'epbt_pelesenan' => 'http://localhost/epbtMDBG/get_pelesenan_epbt.php',
    'epbt_cache_dir' => '/var/www/html/epbtMDBG/cached_data',

    // GeoServer WMS — same as smartcity_new (Lot NDCDB overlay)
    'geoserver_wms' => 'http://175.139.242.50/geoserver/MDBG/wms',
    'wms_layers' => [
        'lot_ndcdb' => 'MDBG:LOT_NDCDB_MDBG',
    ],

    // Image paths used by smartcity_new display pattern
    'image_url' => 'http://localhost/smartx_mdbg_img',
    'image_dirs' => [
        'taksiran' => [
            'public' => '/var/www/html/smartx_mdbg_img/sma',
            'prefix' => 'penilaian', // smartcity shows sma/penilaian{gambar_1}
            'store_prefix' => '',     // DB stores filename like T0000xxx.jpg
        ],
        'license' => [
            'public' => '/var/www/html/smartx_mdbg_img/sml',
            'prefix' => '',
            'store_prefix' => '',
        ],
    ],

    'session_name' => 'mdbg_point_session',
    'session_lifetime' => 60 * 60 * 12,
];
