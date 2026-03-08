#!/usr/bin/env php
<?php
/**
 * CALAFCO Archive Crawler
 *
 * Crawls all local HTML files, extracts links, and hits localhost:8888
 * to verify they load (and trigger on-demand Wayback fetches for missing content).
 *
 * Usage: php crawl.php [--dry-run] [--assets] [--limit=N] [--skip-nodes]
 *
 *   --dry-run     List links without fetching
 *   --assets      Also check CSS/JS/image/font/document assets (not just pages)
 *   --limit=N     Stop after N fetches
 *   --skip-nodes  Skip /node/* and /taxonomy/* URLs (Drupal internal IDs)
 *   --recent=N    Only scan HTML files modified in the last N minutes (default: all)
 */

$root = __DIR__;
$baseUrl = 'http://localhost:8888';

$dryRun = in_array('--dry-run', $argv);
$includeAssets = in_array('--assets', $argv);
$skipNodes = in_array('--skip-nodes', $argv);
$limit = 0;
$recentMinutes = 0;
$missingFile = '';
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--limit=')) {
        $limit = (int) substr($arg, 8);
    }
    if (str_starts_with($arg, '--recent=')) {
        $recentMinutes = (int) substr($arg, 9);
    }
    if (str_starts_with($arg, '--missing-file=')) {
        $missingFile = substr($arg, 15);
    }
}

$cutoff = $recentMinutes > 0 ? time() - ($recentMinutes * 60) : 0;

// Collect HTML files
$htmlFiles = [];
$iter = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)
);
foreach ($iter as $file) {
    if (!$file->isFile()) continue;
    if (!preg_match('/\.html?$/', $file->getFilename())) continue;
    if ($cutoff > 0 && $file->getMTime() < $cutoff) continue;
    $htmlFiles[] = $file->getPathname();
}
sort($htmlFiles);

$label = $recentMinutes > 0 ? " (modified in last {$recentMinutes} min)" : "";
echo "Scanning " . count($htmlFiles) . " HTML files{$label} for links...\n";

// Extract all links
$pageLinks = [];   // href links (pages + documents)
$assetLinks = [];  // src links (images, scripts, etc.)

foreach ($htmlFiles as $htmlFile) {
    $html = file_get_contents($htmlFile);

    // Extract href values
    preg_match_all('/href=["\']([^"\'#]+)/i', $html, $matches);
    foreach ($matches[1] as $url) {
        $url = classifyAndNormalize($url);
        if ($url !== null) {
            $pageLinks[$url] = true;
        }
    }

    if ($includeAssets) {
        // Extract src values
        preg_match_all('/src=["\']([^"\']+)/i', $html, $matches);
        foreach ($matches[1] as $url) {
            $url = classifyAndNormalize($url);
            if ($url !== null) {
                $assetLinks[$url] = true;
            }
        }

        // Extract url() from inline styles
        preg_match_all('/url\(["\']?([^"\')\s]+)/i', $html, $matches);
        foreach ($matches[1] as $url) {
            $url = classifyAndNormalize($url);
            if ($url !== null) {
                $assetLinks[$url] = true;
            }
        }
    }
}

// Also scan CSS files for url() references
if ($includeAssets) {
    $cssFiles = glob($root . '/sites/default/files/less/*.css') ?: [];
    foreach ($cssFiles as $cssFile) {
        $css = file_get_contents($cssFile);
        preg_match_all('/url\(["\']?([^"\')\s]+)/i', $css, $matches);
        foreach ($matches[1] as $url) {
            $url = classifyAndNormalize($url);
            if ($url !== null) {
                $assetLinks[$url] = true;
            }
        }
    }
}

// Separate page links from document/asset links
$pages = [];
$assets = [];
$docExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip'];
$assetExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp',
                     'woff', 'woff2', 'ttf', 'eot', 'mp4', 'mp3', 'wav'];

foreach (array_keys($pageLinks) as $url) {
    $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
    if (in_array($ext, $assetExtensions)) {
        $assets[$url] = true;
    } else {
        $pages[$url] = true;
    }
}
foreach (array_keys($assetLinks) as $url) {
    $assets[$url] = true;
}

// Filter out node/taxonomy URLs if requested
if ($skipNodes) {
    $pages = array_filter($pages, function ($v, $url) {
        return !preg_match('#^/node/#', $url) && !preg_match('#^/taxonomy/#', $url);
    }, ARRAY_FILTER_USE_BOTH);
}

ksort($pages);
ksort($assets);

$totalPages = count($pages);
$totalAssets = count($assets);
echo "Found {$totalPages} unique page/document links\n";
if ($includeAssets) {
    echo "Found {$totalAssets} unique asset links\n";
}

if ($dryRun) {
    echo "\n--- Pages ---\n";
    foreach (array_keys($pages) as $url) {
        echo "  {$url}\n";
    }
    if ($includeAssets) {
        echo "\n--- Assets ---\n";
        foreach (array_keys($assets) as $url) {
            echo "  {$url}\n";
        }
    }
    exit(0);
}

// Fetch all links
$results = ['ok' => 0, 'fetched' => 0, 'not_found' => 0, 'error' => 0];
$notFound = [];
$errors = [];
$fetched = 0;

$allUrls = array_keys($pages);
if ($includeAssets) {
    $allUrls = array_merge($allUrls, array_keys($assets));
}
$total = count($allUrls);

echo "\nChecking {$total} URLs...\n\n";

foreach ($allUrls as $i => $url) {
    if ($limit > 0 && $fetched >= $limit) {
        echo "\nLimit of {$limit} reached.\n";
        break;
    }

    $num = $i + 1;
    $fullUrl = $baseUrl . $url;

    $ch = curl_init($fullUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_NOBODY => false,
        CURLOPT_HEADER => true,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $totalTime = round(curl_getinfo($ch, CURLINFO_TOTAL_TIME), 1);
    curl_close($ch);

    $fetched++;

    // Slow responses (>2s) likely triggered a Wayback fetch
    $wasFetched = $totalTime > 2.0;

    if ($httpCode === 200) {
        if ($wasFetched) {
            $results['fetched']++;
            echo "[{$num}/{$total}] FETCHED  {$url} ({$totalTime}s)\n";
        } else {
            $results['ok']++;
            // Only print every 20th OK to reduce noise
            if ($num % 20 === 0 || $num === $total) {
                echo "[{$num}/{$total}] ok... ({$results['ok']} ok, {$results['fetched']} fetched, {$results['not_found']} missing)\n";
            }
        }
    } elseif ($httpCode === 404) {
        $results['not_found']++;
        $notFound[] = $url;
        echo "[{$num}/{$total}] 404      {$url}\n";
    } else {
        $results['error']++;
        $errors[] = "{$url} (HTTP {$httpCode})";
        echo "[{$num}/{$total}] ERROR    {$url} (HTTP {$httpCode})\n";
    }

    // Small delay between Wayback fetches to be polite
    if ($wasFetched) {
        usleep(300000); // 0.3s
    }
}

// Summary
echo "\n" . str_repeat('=', 60) . "\n";
echo "RESULTS\n";
echo str_repeat('=', 60) . "\n";
echo "  OK (already local):    {$results['ok']}\n";
echo "  Fetched from Wayback:  {$results['fetched']}\n";
echo "  Not found (404):       {$results['not_found']}\n";
echo "  Errors:                {$results['error']}\n";
echo "  Total checked:         {$fetched}\n";

if ($notFound) {
    echo "\n--- Not Found ---\n";
    foreach ($notFound as $url) {
        echo "  {$url}\n";
    }
}
if ($errors) {
    echo "\n--- Errors ---\n";
    foreach ($errors as $err) {
        echo "  {$err}\n";
    }
}

if ($missingFile && $notFound) {
    file_put_contents($missingFile, implode("\n", $notFound) . "\n");
    echo "\nMissing paths written to: {$missingFile}\n";
}

echo "\nTotal HTML files now: ";
passthru("find " . escapeshellarg($root) . " -name '*.html' -type f | wc -l");


function classifyAndNormalize(?string $url): ?string
{
    if ($url === null || $url === '') return null;

    // Strip fragments
    $url = preg_replace('/#.*$/', '', $url);
    if ($url === '') return null;

    // Skip external URLs, mailto, tel, javascript
    if (preg_match('#^(https?://|//|mailto:|tel:|javascript:)#i', $url)) {
        // Allow calafco.org URLs — rewrite to local
        if (preg_match('#^https?://(?:www\.)?calafco\.org(?::80)?/(.*)#i', $url, $m)) {
            $url = '/' . $m[1];
        } else {
            return null;
        }
    }

    // Must start with /
    if (!str_starts_with($url, '/')) return null;

    // Skip special paths
    if ($url === '/') return null;
    if (str_starts_with($url, '/_index')) return null;
    if (str_starts_with($url, '/web/')) return null; // Wayback leftover

    // Strip Drupal cache busters
    $url = preg_replace('/\?[a-z0-9]{5,8}$/', '', $url);
    $url = preg_replace('/\?v=[^&]+$/', '', $url);

    // Strip trailing slash
    $url = rtrim($url, '/');

    return $url ?: null;
}
