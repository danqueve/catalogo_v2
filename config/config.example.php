<?php
/**
 * Copiar como config/config.php y completar. config.php no se sube al repo.
 */
return [
    'app' => [
        'nombre'    => 'Imperio Comercial',
        // Carpeta del sitio dentro del dominio, sin barra final.
        // Local en WAMP: '/cat3'  ·  En el dominio: ''  (raíz)
        'base_path' => '/cat3',
        // URL completa (para links compartidos y metadatos). Sin barra final.
        'url'       => 'http://localhost/cat3',
        // true solo en desarrollo: muestra los errores en pantalla.
        'debug'     => true,
        // Píxeles de Google y Meta. Si no se pone, se activan solo con debug = false (producción).
        // 'analytics' => true,
        'zona_horaria' => 'America/Argentina/Tucuman',
    ],
    'db' => [
        'host'    => 'localhost',
        'nombre'  => 'c2881399_cat',
        'usuario' => 'root',
        'clave'   => '',
        'charset' => 'utf8mb4',
    ],
];
