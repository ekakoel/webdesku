<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Registrasi Akun Publik
    |--------------------------------------------------------------------------
    |
    | Akun panel admin dibuat oleh Admin melalui Manajemen User, sehingga
    | halaman /register ditutup secara default. Ubah per deployment melalui
    | WEBDESKU_REGISTRATION_ENABLED bila memang dibutuhkan.
    |
    */

    'registration_enabled' => (bool) env('WEBDESKU_REGISTRATION_ENABLED', false),

];
