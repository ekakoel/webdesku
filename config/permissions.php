<?php

/*
|--------------------------------------------------------------------------
| Peta Hak Akses Panel Admin
|--------------------------------------------------------------------------
|
| Satu-satunya sumber kebenaran hak akses per role untuk area /admin.
|
| - Kunci "resources" adalah segmen pertama nama route setelah "admin."
|   (contoh: route "admin.news.edit" -> resource "news").
| - Route admin yang resource-nya TIDAK terdaftar di sini otomatis ditolak
|   (fail-closed) oleh middleware EnsureAdminPermission.
| - super_admin (developer) selalu diizinkan dan tidak perlu dicantumkan.
| - Role pada "delete" adalah role yang boleh menjalankan aksi hapus
|   (route "*.destroy") pada resource yang memang bisa ia akses.
|
*/

$all = ['admin', 'operator', 'aparat'];
$operator = ['admin', 'operator'];
$admin = ['admin'];

return [

    'roles' => [
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'operator' => 'Operator',
        'aparat' => 'Aparat',
        'public' => 'Publik',
    ],

    // Role yang boleh masuk panel admin (selain super_admin).
    'panel_roles' => $all,

    'delete' => $operator,

    'resources' => [
        'dashboard' => $all,

        // Konten Website
        'news' => $all,
        'agendas' => $all,
        'announcements' => $all,
        'galleries' => $all,
        'regulations' => $operator,
        'sliders' => $operator,
        'related-links' => $operator,

        // Layanan Desa
        'service-requests' => $all,
        'complaints' => $all,
        'services' => $operator,

        // Data Desa
        'village-populations' => $operator,
        'village-population-stats' => $operator,
        'village-population-demographics' => $operator,
        'village-hamlets' => $operator,
        'village-household-welfares' => $operator,
        'village-infographic-items' => $operator,
        'village-assets' => $operator,
        'village-land-use-areas' => $operator,
        'village-sdgs-scores' => $operator,
        'village-apbdes-items' => $operator,
        'village-apbdes-documents' => $operator,
        'village-transparency-items' => $operator,
        'village-transparency-documents' => $operator,
        'officials' => $admin,
        'village-map' => $admin,

        // Profil Desa
        'village-settings' => $admin,
        'head-messages' => $admin,
        'profile-pages' => $admin,

        // Tata Kelola
        'data-lineage' => $admin,
        'users' => $admin,
    ],

];
