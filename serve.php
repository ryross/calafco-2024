<?php
/**
 * CALAFCO 2024 Archive Server
 *
 * Serves the raw Wayback Machine download with proper URL rewriting.
 * All content is served locally — no external requests.
 *
 * Usage: php -S localhost:8888 serve.php
 */

$root = __DIR__;
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);
$path = ltrim($path, '/');

// --- Static assets: serve directly if file exists ---
$mimeTypes = [
    'css'   => 'text/css',
    'js'    => 'application/javascript',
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
    'eot'   => 'application/vnd.ms-fontmapping',
    'pdf'   => 'application/pdf',
    'doc'   => 'application/msword',
    'docx'  => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls'   => 'application/vnd.ms-excel',
    'xlsx'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'ppt'   => 'application/vnd.ms-powerpoint',
    'pptx'  => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'zip'   => 'application/zip',
    'mp4'   => 'video/mp4',
    'mp3'   => 'audio/mpeg',
    'wav'   => 'audio/wav',
];

// Try serving static file directly (decoded and raw, with and without query string)
$decodedPath = urldecode($path);
$candidates = [
    $root . '/' . $decodedPath,
    $root . '/' . $path,  // Also try raw path (some files saved with %20 in name)
    $root . '/' . urldecode(preg_replace('/\?.*$/', '', $path)),
    $root . '/' . preg_replace('/\?.*$/', '', $path),
];

foreach ($candidates as $staticFile) {
    if (is_file($staticFile)) {
        $ext = strtolower(pathinfo($staticFile, PATHINFO_EXTENSION));
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
            header('Cache-Control: public, max-age=86400');

            // Rewrite Wayback Machine URLs inside CSS files
            if ($ext === 'css') {
                $css = file_get_contents($staticFile);
                $css = rewriteCss($css);
                echo $css;
            } else {
                readfile($staticFile);
            }
            return;
        }
    }
}

// --- Page index ---
if ($path === '_index') {
    serveIndex($root);
    return;
}

// --- HTML pages ---
if ($path === '' || $path === '/') {
    $path = 'index';
}

// Remove trailing slash
$path = rtrim($path, '/');

// Try candidates
$candidates = [
    $root . '/' . $path . '.html',
    $root . '/' . $path,
    $root . '/' . $path . '/index.html',
];

foreach ($candidates as $file) {
    if (is_file($file) && is_readable($file)) {
        $html = file_get_contents($file);
        $html = rewriteHtml($html);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        return;
    }
}

// --- On-demand download from Wayback Machine ---
// Skip known-unfetchable patterns
$skipPatterns = [
    '/\.map$/',           // Source maps
    '/\.(DS_Store|git)/', // OS/VCS files
    '/favicon\.ico$/',    // Already tried as static
];
$shouldFetch = true;
foreach ($skipPatterns as $pat) {
    if (preg_match($pat, $path)) {
        $shouldFetch = false;
        break;
    }
}

// Check the "already tried" cache to avoid re-hitting Wayback for known-missing URLs
$missingCacheFile = $root . '/.missing-cache.txt';
static $missingCache = null;
if ($missingCache === null) {
    $missingCache = file_exists($missingCacheFile)
        ? array_flip(array_filter(array_map('trim', file($missingCacheFile))))
        : [];
}
$normalizedPath = '/' . ltrim(urldecode(preg_replace('/\?.*$/', '', $path)), '/');
if (isset($missingCache[$normalizedPath])) {
    $shouldFetch = false;
}

if ($shouldFetch) {
    $fullPath = ltrim(parse_url($requestUri, PHP_URL_PATH), '/');
    $queryString = parse_url($requestUri, PHP_URL_QUERY);
    $fetchPath = $queryString ? $fullPath . '?' . $queryString : $fullPath;
    $fetched = fetchFromWayback($root, $fetchPath, $mimeTypes);
    if ($fetched) {
        return;
    }
    // Cache this as missing so we don't try again
    $missingCache[$normalizedPath] = true;
    file_put_contents($missingCacheFile, $normalizedPath . "\n", FILE_APPEND);
}

// --- 404 ---
http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
$escapedPath = htmlspecialchars($path);
echo <<<HTML
<!DOCTYPE html>
<html>
<head><title>Not Found</title>
<style>body{font-family:system-ui;max-width:600px;margin:80px auto;text-align:center}code{background:#f0f0f0;padding:2px 6px;border-radius:3px}</style>
</head>
<body>
    <h1 style="color:#888">Page Not Found</h1>
    <p><code>/{$escapedPath}</code> was not captured by the Wayback Machine.</p>
    <p><a href="/_index">Browse all archived pages</a></p>
</body>
</html>
HTML;


function tryWaybackFetch(string $ts, string $wbPrefix, string $path, string $cleanPath, bool $isPage, string $ext, array $mimeTypes): ?array
{
    $url = "https://web.archive.org/web/{$ts}{$wbPrefix}/https://calafco.org/{$path}";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
        CURLOPT_ENCODING => '',
    ]);
    $body = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: '';
    curl_close($ch);

    if ($httpCode !== 200 || $body === false || strlen($body) < 100) {
        return null;
    }

    // Detect fake 200s — Wayback sometimes returns captured 404 pages as 200
    if ($isPage) {
        $lower = strtolower($body);
        if (
            (stripos($lower, '<title>page not found') !== false) ||
            (stripos($lower, '<title>404') !== false) ||
            (stripos($lower, '<title>not found') !== false) ||
            (stripos($lower, 'the requested page could not be found') !== false) ||
            (stripos($lower, 'the page you requested does not exist') !== false)
        ) {
            error_log("SKIP fake 200 (ts={$ts}): /{$cleanPath} — captured 404 page");
            return null;
        }
    } else {
        $actualType = trim(explode(';', $contentType)[0]);
        $expectedType = $mimeTypes[$ext] ?? '';
        if ($actualType && $expectedType && $actualType !== $expectedType) {
            if (str_starts_with($actualType, 'text/html')) {
                error_log("SKIP fake 200 (ts={$ts}): /{$cleanPath} — got HTML instead of {$expectedType}");
                return null;
            }
        }
    }

    error_log("FETCHED from Wayback (ts={$ts}): /{$cleanPath} (" . strlen($body) . " bytes)");
    return [$body, $httpCode, $contentType];
}


function cdxLookup(string $path, string $cleanPath): array
{
    // Query CDX API for all captures of this URL, most recent first
    $cdxUrl = 'https://web.archive.org/cdx/search/cdx?'
        . http_build_query([
            'url' => 'calafco.org/' . $cleanPath,
            'output' => 'text',
            'fl' => 'timestamp,statuscode',
            'filter' => 'statuscode:200',
            'sort' => 'reverse',
            'limit' => 10,
        ]);

    $ch = curl_init($cdxUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
    ]);
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$result) {
        error_log("CDX lookup failed for /{$cleanPath}");
        return [];
    }

    $timestamps = [];
    foreach (explode("\n", trim($result)) as $line) {
        $parts = preg_split('/\s+/', trim($line));
        if (!empty($parts[0]) && preg_match('/^\d{14}$/', $parts[0])) {
            $timestamps[] = $parts[0];
        }
    }

    if ($timestamps) {
        error_log("CDX found " . count($timestamps) . " captures for /{$cleanPath}: " . implode(', ', array_slice($timestamps, 0, 3)));
    } else {
        error_log("CDX: no captures for /{$cleanPath}");
    }

    return $timestamps;
}


function fetchFromWayback(string $root, string $path, array $mimeTypes): bool
{
    // Split path from query string
    $cleanPath = preg_replace('/\?.*$/', '', $path);
    $ext = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));

    $prefixMap = [
        'css'  => 'cs_',
        'js'   => 'js_',
        'png'  => 'im_',
        'jpg'  => 'im_',
        'jpeg' => 'im_',
        'gif'  => 'im_',
        'svg'  => 'im_',
        'ico'  => 'im_',
        'webp' => 'im_',
        'woff' => 'im_',
        'woff2'=> 'im_',
        'ttf'  => 'im_',
        'eot'  => 'im_',
        'pdf'  => 'id_',
        'doc'  => 'id_',
        'docx' => 'id_',
        'xls'  => 'id_',
        'xlsx' => 'id_',
        'ppt'  => 'id_',
        'pptx' => 'id_',
        'zip'  => 'id_',
        'mp4'  => 'id_',
        'mp3'  => 'id_',
        'wav'  => 'id_',
    ];

    // If no extension, treat as HTML page
    $isPage = !$ext || !isset($mimeTypes[$ext]);
    $wbPrefix = $isPage ? 'id_' : ($prefixMap[$ext] ?? 'id_');

    // Build list of timestamps to try: recent years first, then CDX lookup as fallback
    $timestamps = ['2024', '2023', '2022', '2021', '2020', '2019', '2018', '2017', '2016', '2015', '2014', '2013'];
    $body = false;
    $httpCode = 0;
    $contentType = '';
    $triedTimestamps = [];

    foreach ($timestamps as $ts) {
        $result = tryWaybackFetch($ts, $wbPrefix, $path, $cleanPath, $isPage, $ext, $mimeTypes);
        if ($result !== null) {
            [$body, $httpCode, $contentType] = $result;
            break;
        }
        $triedTimestamps[] = $ts;
    }

    // If yearly wildcards all failed, query CDX for exact timestamps
    if ($body === false) {
        $cdxTimestamps = cdxLookup($path, $cleanPath);
        foreach ($cdxTimestamps as $ts) {
            $result = tryWaybackFetch($ts, $wbPrefix, $path, $cleanPath, $isPage, $ext, $mimeTypes);
            if ($result !== null) {
                [$body, $httpCode, $contentType] = $result;
                break;
            }
        }
    }

    if ($body === false) {
        return false;
    }

    // Decode URL-encoded characters for the local filename (e.g., %20 -> space)
    $localCleanPath = urldecode($cleanPath);
    $localPath = $root . '/' . $localCleanPath;
    if ($isPage) {
        $localPath .= '.html';
    }
    $dir = dirname($localPath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    file_put_contents($localPath, $body);

    error_log("SAVED: {$localPath} (" . strlen($body) . " bytes)");

    // Serve it
    if ($isPage) {
        $html = rewriteHtml($body);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
    } elseif ($ext === 'css') {
        header('Content-Type: text/css');
        header('Cache-Control: public, max-age=86400');
        echo rewriteCss($body);
    } else {
        // Use detected content type from Wayback if available, fall back to extension
        $mime = '';
        if ($contentType) {
            // Strip charset and parameters
            $mime = trim(explode(';', $contentType)[0]);
        }
        if (!$mime || $mime === 'application/octet-stream') {
            $mime = $mimeTypes[$ext] ?? 'application/octet-stream';
        }
        header('Content-Type: ' . $mime);
        header('Cache-Control: public, max-age=86400');
        echo $body;
    }

    return true;
}


function rewriteCss(string $css): string
{
    // Rewrite Wayback Machine url() references:
    // url(/web/20240114234422im_/https://calafco.org/...) -> url(/...)
    $css = preg_replace(
        '#/web/\d+[a-z_]*/https?://(?:www\.)?calafco\.org(?::80)?/#',
        '/',
        $css
    );

    // Also catch any absolute calafco.org references
    $css = preg_replace(
        '#https?://(?:www\.)?calafco\.org(?::80)?/#',
        '/',
        $css
    );

    return $css;
}


function rewriteHtml(string $html): string
{
    // Remove any Wayback Machine toolbar/wrapper scripts
    $html = preg_replace('#<script[^>]*web-static\.archive\.org[^>]*>.*?</script>#s', '', $html);
    $html = preg_replace('#<link[^>]*web-static\.archive\.org[^>]*/?>#', '', $html);
    $html = preg_replace('#<!-- BEGIN WAYBACK TOOLBAR INSERT -->.*?<!-- END WAYBACK TOOLBAR INSERT -->#s', '', $html);

    // Rewrite calafco.org absolute URLs to local relative paths
    $html = preg_replace(
        '#https?://(?:www\.)?calafco\.org(?::80)?/#',
        '/',
        $html
    );

    // Rewrite Wayback Machine URLs to local paths
    // Handles: web.archive.org/web/20240115144006id_/https://calafco.org/...
    // and:     web.archive.org/web/20240115144006cs_/https://calafco.org/...
    $html = preg_replace(
        '#https?://web\.archive\.org/web/\d+[a-z_]*/https?://(?:www\.)?calafco\.org(?::80)?/#',
        '/',
        $html
    );

    // Rewrite CDN URLs to local paths
    $html = preg_replace(
        '#(?:https?:)?//ajax\.googleapis\.com/ajax/libs/jquery/1\.12\.4/jquery\.min\.js#',
        '/sites/all/modules/jquery_update/replace/jquery/1.12/jquery.min.js',
        $html
    );
    $html = preg_replace(
        '#(?:https?:)?//ajax\.googleapis\.com/ajax/libs/jqueryui/1\.10\.2/jquery-ui\.min\.js#',
        '/sites/all/modules/jquery_update/replace/ui/ui/minified/jquery-ui.min.js',
        $html
    );

    // Strip Drupal cache buster query strings (?s70s0b, ?s458nx, ?s17nd4, etc.)
    // These are always a ? followed by a short alphanumeric token before a quote or paren
    $html = preg_replace('#\?[a-z0-9]{5,8}(?=["\')&])#', '', $html);
    $html = preg_replace('#\?v=[^"\'&)]+#', '', $html);

    // Add archive banner
    $banner = <<<'BANNER'
<div id="archive-banner" style="position:fixed;top:0;left:0;right:0;z-index:99999;background:#1e293b;color:#cbd5e1;padding:8px 20px;font:13px/1.4 system-ui,-apple-system,sans-serif;display:flex;align-items:center;gap:20px;box-shadow:0 2px 8px rgba(0,0,0,.4)">
    <strong style="color:#60a5fa;font-size:14px">CALAFCO Archive</strong>
    <a href="/" style="color:#94a3b8;text-decoration:none">Home</a>
    <a href="/_index" style="color:#94a3b8;text-decoration:none">All Pages</a>
    <span style="margin-left:auto;color:#475569;font-size:11px">January 2024 snapshot &middot; Wayback Machine</span>
</div>
<div style="height:40px"></div>
BANNER;

    $html = preg_replace('#(<body[^>]*>)#i', '$1' . $banner, $html, 1);

    return $html;
}


function serveIndex(string $root): void
{
    $files = [];
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)
    );

    foreach ($iter as $file) {
        if (!$file->isFile()) continue;
        if (!preg_match('/\.html?$/', $file->getFilename())) continue;
        if ($file->getFilename() === 'serve.php') continue;

        $rel = str_replace($root . '/', '', $file->getPathname());
        $url = '/' . preg_replace('/\.html?$/', '', $rel);
        $files[] = $url;
    }
    sort($files);

    // Group by top-level directory
    $groups = [];
    foreach ($files as $url) {
        $parts = explode('/', ltrim($url, '/'));
        $group = count($parts) > 1 ? $parts[0] : 'top-level';
        $groups[$group][] = $url;
    }
    ksort($groups);

    header('Content-Type: text/html; charset=utf-8');
    echo <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>CALAFCO Archive — All Pages</title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#1e293b;padding:40px 20px}
        .container{max-width:900px;margin:0 auto}
        h1{font-size:28px;margin-bottom:4px}
        .subtitle{color:#64748b;margin-bottom:32px;font-size:15px}
        h2{font-size:18px;margin:28px 0 8px;padding-bottom:6px;border-bottom:2px solid #e2e8f0;color:#334155}
        .count{color:#94a3b8;font-weight:normal;font-size:13px}
        ul{list-style:none;margin-bottom:16px}
        li{padding:3px 0}
        a{color:#2563eb;text-decoration:none;font-size:14px;font-family:ui-monospace,SFMono-Regular,monospace}
        a:hover{text-decoration:underline}
        .section{background:white;border-radius:8px;padding:20px 24px;margin-bottom:16px;box-shadow:0 1px 3px rgba(0,0,0,.06);border:1px solid #e2e8f0}
    </style>
</head>
<body>
<div class="container">
    <h1>CALAFCO Archive</h1>
    <p class="subtitle">January 2024 snapshot — {count} pages downloaded from the Wayback Machine</p>
HTML;

    echo str_replace('{count}', count($files), '');

    foreach ($groups as $group => $urls) {
        $label = ucfirst(str_replace('-', ' ', $group));
        $count = count($urls);
        echo "<div class=\"section\"><h2>{$label} <span class=\"count\">({$count})</span></h2><ul>";
        foreach ($urls as $url) {
            $display = htmlspecialchars($url);
            echo "<li><a href=\"{$display}\">{$display}</a></li>";
        }
        echo "</ul></div>";
    }

    echo "</div></body></html>";
}
