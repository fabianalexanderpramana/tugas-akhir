<?php

return [
    //konfigurasi database
    "db" => [
        "enabled" => true, //true jika menggunakan database
        "host" => "localhost",
        "username" => "root",
        "password" => "",
        "database" => "tugas-akhir", //nama database
        "charset" => "utf8mb4",
    ],
    "log" => [
        "enabled" => true, //mengaktifkan log
        // default: secure-form/logs/secure-form.log
        "file" => __DIR__ . "/logs/secure-form.log",
    ],
    "csrf" => [
        // diganti secret random
        "secret_key" => "KEY_RANDOM_256BIT",

        // default methods dan samesite jika tidak diatur di secure-form.
        "default_methods" => "syn,sds",
        "default_samesite" => "Strict",

        // pengaturan cookie signed-double-submit
        "cookie" => [
            "name" => "csrf_cookie",
            "expires_seconds" => 3600, //satuan detik
            "path" => "/",
            // pengaturan HTTP atau HTTPS
            // atur: secure=true dan httponly=true untuk HTTPS
            "secure" => false,
            "httponly" => false,
        ],
    ],
];

