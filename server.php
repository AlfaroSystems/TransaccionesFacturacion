<?php

/**
 * Router para el servidor embebido de PHP (`php -S`).
 *
 * Se usa en lugar de `php artisan serve` porque en Herd + Windows ese comando
 * falla al arrancar el módulo curl en su proceso hijo ("Unable to start curl module").
 * El servidor embebido corre en un solo proceso, así que no dispara ese bug.
 *
 * Uso (desde la raíz del proyecto):
 *   php -S 127.0.0.1:8005 -t public server.php
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

// Archivos estáticos existentes en /public (CSS, JS, imágenes): los sirve php -S tal cual.
if ($uri !== '/' && file_exists(__DIR__.'/public'.$uri)) {
    return false;
}

// Todo lo demás pasa por el front controller de Laravel.
require_once __DIR__.'/public/index.php';
