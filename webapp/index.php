<?php

use Illuminate\Http\Request;

$requestUri = $_SERVER['REQUEST_URI'] ?? '/webapp';
$path = parse_url($requestUri, PHP_URL_PATH) ?: '/webapp';
$query = parse_url($requestUri, PHP_URL_QUERY);
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// Preserve the browser-facing URI so Laravel can still infer /webapp base URLs.
$_SERVER['ORIGINAL_REQUEST_URI'] = $requestUri;

// Canonicalize legacy root login URLs to the /webapp namespace.
if ($method === 'GET') {
    if ($path === '/login') {
        header('Location: /webapp/login', true, 302);
        exit;
    }

    if ($path === '/en/login') {
        header('Location: /webapp/login', true, 302);
        exit;
    }

    if ($path === '/driver/login') {
        header('Location: /webapp/driver/login', true, 302);
        exit;
    }

    if ($path === '/en/driver/login') {
        header('Location: /webapp/driver/login', true, 302);
        exit;
    }

    if ($path === '/admin/login') {
        header('Location: /webapp/admin/login', true, 302);
        exit;
    }

    if ($path === '/en/admin/login') {
        header('Location: /webapp/admin/login', true, 302);
        exit;
    }
}

// Serve /webapp static assets directly when running under main-domain bridge.
if ($method === 'GET' && str_starts_with($path, '/webapp/')) {
    $relativePath = substr($path, strlen('/webapp/'));
    $assetRoots = [
        realpath(__DIR__ . '/../webapp-core/public/en/webapp'),
        realpath(__DIR__ . '/../en/webapp'),
        realpath(__DIR__ . '/../private_html/en/webapp'),
    ];

    $assetPath = null;
    foreach ($assetRoots as $assetRoot) {
        if (!is_string($assetRoot) || $assetRoot === '') {
            continue;
        }

        $candidate = realpath($assetRoot . DIRECTORY_SEPARATOR . $relativePath);
        if ($candidate && str_starts_with($candidate, $assetRoot) && is_file($candidate)) {
            $assetPath = $candidate;
            break;
        }
    }

    if ($assetPath && is_file($assetPath)) {
        $ext = strtolower(pathinfo($assetPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'eot' => 'application/vnd.ms-fontobject',
            'txt' => 'text/plain; charset=UTF-8',
            'map' => 'application/json; charset=UTF-8',
            'webmanifest' => 'application/manifest+json; charset=UTF-8',
        ];

        if (isset($mimeMap[$ext])) {
            header('Content-Type: ' . $mimeMap[$ext]);
        }

        readfile($assetPath);
        exit;
    }
}

// Leave $_SERVER['REQUEST_URI'] untouched (still carrying the /webapp prefix) and only
// point SCRIPT_NAME/PHP_SELF at this front controller. Symfony's Request derives the
// base path itself from the SCRIPT_NAME vs REQUEST_URI comparison, which keeps
// Request::fullUrl()/url()->previous() (used by back()/session "previous url") correctly
// prefixed with /webapp. Manually stripping REQUEST_URI here used to desync those from
// the forced config('app.url'), breaking back()-based redirects (e.g. validation-error
// bounces on admin PDF export buttons landed on a /admin/... URL outside the bridge).
if (str_starts_with($path, '/webapp')) {
    $_SERVER['SCRIPT_NAME'] = '/webapp/index.php';
    $_SERVER['PHP_SELF'] = '/webapp/index.php';
}

require __DIR__ . '/../webapp-core/public/index.php';
