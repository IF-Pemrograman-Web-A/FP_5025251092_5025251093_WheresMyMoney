<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$uri = urldecode($path);

$uploadPrefixes = ['/backend/uploads/', '/api/uploads/', '/uploads/'];
foreach ($uploadPrefixes as $prefix) {
    if (strpos($uri, $prefix) === 0) {
        $uploadsDir = realpath(__DIR__ . '/backend/uploads');
        $relativePath = substr($uri, strlen($prefix));
        $uploadFile = $uploadsDir !== false ? realpath($uploadsDir . '/' . $relativePath) : false;

        $imageMime = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
            'svg'  => 'image/svg+xml',
        ];
        $ext = $uploadFile !== false ? strtolower(pathinfo($uploadFile, PATHINFO_EXTENSION)) : '';

        if (
            $uploadsDir !== false &&
            $uploadFile !== false &&
            isset($imageMime[$ext]) &&
            strpos($uploadFile, $uploadsDir . DIRECTORY_SEPARATOR) === 0 &&
            is_file($uploadFile)
        ) {
            header('Content-Type: ' . $imageMime[$ext]);
            header('Content-Length: ' . filesize($uploadFile));
            readfile($uploadFile);
            return true;
        }

        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'File struk tidak ditemukan';
        return true;
    }
}

// 1. Arahkan request /api/... ke backend/api/...
if (strpos($uri, '/api/') === 0) {
    $apiDir = realpath(__DIR__ . '/backend/api');
    $apiFile = realpath(__DIR__ . '/backend' . $uri);

    if (
        $apiDir !== false &&
        $apiFile !== false &&
        strpos($apiFile, $apiDir . DIRECTORY_SEPARATOR) === 0 &&
        is_file($apiFile) &&
        strtolower(pathinfo($apiFile, PATHINFO_EXTENSION)) === 'php'
    ) {
        chdir(dirname($apiFile));
        require $apiFile;
        return true;
    }

    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'API endpoint not found']);
    return true;
}

// 2. Layani file statis dari frontend/dist/
$distDir = realpath(__DIR__ . '/frontend/dist');

if ($distDir === false) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Folder frontend/dist belum ada. Jalankan 'cd frontend && npm run build' dulu.";
    return true;
}

if ($uri !== '/') {
    $staticFile = realpath($distDir . $uri);

    if (
        $staticFile !== false &&
        strpos($staticFile, $distDir . DIRECTORY_SEPARATOR) === 0 &&
        is_file($staticFile)
    ) {
        $ext = strtolower(pathinfo($staticFile, PATHINFO_EXTENSION));
        $mimeTypes = [
            'html'  => 'text/html; charset=utf-8',
            'css'   => 'text/css; charset=utf-8',
            'js'    => 'application/javascript; charset=utf-8',
            'mjs'   => 'application/javascript; charset=utf-8',
            'json'  => 'application/json; charset=utf-8',
            'png'   => 'image/png',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'gif'   => 'image/gif',
            'svg'   => 'image/svg+xml',
            'ico'   => 'image/x-icon',
            'webp'  => 'image/webp',
            'woff'  => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf'   => 'font/ttf',
            'map'   => 'application/json; charset=utf-8',
            'txt'   => 'text/plain; charset=utf-8',
            'xml'   => 'application/xml; charset=utf-8',
        ];

        $contentType = isset($mimeTypes[$ext])
            ? $mimeTypes[$ext]
            : (mime_content_type($staticFile) ?: 'application/octet-stream');

        header('Content-Type: ' . $contentType);
        header('Content-Length: ' . filesize($staticFile));
        if (basename($staticFile) === 'sw.js') {
            header('Cache-Control: no-cache');
        }
        readfile($staticFile);
        return true;
    }
}

// 3. Fallback SPA React (/login, /register, /dashboard, /wallets, /categories, dll.)
$indexFile = $distDir . DIRECTORY_SEPARATOR . 'index.html';
if (is_file($indexFile)) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($indexFile);
    return true;
}

http_response_code(500);
header('Content-Type: text/plain; charset=utf-8');
echo "frontend/dist/index.html tidak ditemukan. Jalankan 'cd frontend && npm run build' dulu.";
return true;
