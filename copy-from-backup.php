#!/usr/bin/env php
<?php
/**
 * Copy missing files from the old website backup into the archive.
 *
 * Reads missing.txt, looks for matching files in the backup directory,
 * copies them over, and writes a new still-missing.txt for what's left.
 */

$missingFile = __DIR__ . '/missing.txt';
$backupRoot  = '/Users/ryross/Sites/CALAFCO/CALAFCO Old Website/Old Website Backup Files - 2023/files';
$archiveRoot = __DIR__;
$stillMissingFile = __DIR__ . '/still-missing.txt';

$missing = array_filter(array_map('trim', file($missingFile)));
echo "Loaded " . count($missing) . " missing paths\n\n";

$copied = 0;
$notFound = 0;
$skippedPages = 0;
$stillMissing = [];
$copiedFiles = [];

foreach ($missing as $url) {
    // Only try to copy file assets — URLs under /sites/default/files/ or /files/
    // Page URLs (like /resources/2007-conference-materials/...) are Drupal routes, not files
    $filePath = null;

    if (str_starts_with($url, '/sites/default/files/')) {
        // e.g. /sites/default/files/resources/foo.pdf → resources/foo.pdf
        $relativePath = substr($url, strlen('/sites/default/files/'));
        $filePath = urldecode($relativePath);
    } elseif (str_starts_with($url, '/files/')) {
        // e.g. /files/2013 Annual Conference/foo.pdf → 2013 Annual Conference/foo.pdf
        $relativePath = substr($url, strlen('/files/'));
        $filePath = urldecode($relativePath);
    } else {
        // This is a page URL (Drupal route), not a file — skip
        $skippedPages++;
        $stillMissing[] = $url;
        continue;
    }

    $backupFile = $backupRoot . '/' . $filePath;

    if (file_exists($backupFile)) {
        // Determine destination: preserve the /sites/default/files/ structure
        if (str_starts_with($url, '/sites/default/files/')) {
            $destPath = $archiveRoot . '/sites/default/files/' . $filePath;
        } else {
            $destPath = $archiveRoot . '/files/' . $filePath;
        }

        // Create directory if needed
        $destDir = dirname($destPath);
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        copy($backupFile, $destPath);
        $copied++;
        $copiedFiles[] = $filePath;
        if ($copied <= 20 || $copied % 50 === 0) {
            echo "COPIED  {$filePath}\n";
        }
    } else {
        // Try some filename variations
        $found = false;

        // Try without _0 suffix (Drupal duplicate numbering)
        $variations = [$filePath];

        // Try with %20 still encoded
        $rawPath = null;
        if (str_starts_with($url, '/sites/default/files/')) {
            $rawPath = substr($url, strlen('/sites/default/files/'));
        } elseif (str_starts_with($url, '/files/')) {
            $rawPath = substr($url, strlen('/files/'));
        }
        if ($rawPath && $rawPath !== $filePath) {
            $variations[] = $rawPath;
        }

        foreach ($variations as $variant) {
            $tryFile = $backupRoot . '/' . $variant;
            if (file_exists($tryFile)) {
                if (str_starts_with($url, '/sites/default/files/')) {
                    $destPath = $archiveRoot . '/sites/default/files/' . urldecode($variant);
                } else {
                    $destPath = $archiveRoot . '/files/' . urldecode($variant);
                }
                $destDir = dirname($destPath);
                if (!is_dir($destDir)) {
                    mkdir($destDir, 0755, true);
                }
                copy($tryFile, $destPath);
                $copied++;
                $found = true;
                $copiedFiles[] = $variant;
                if ($copied <= 20 || $copied % 50 === 0) {
                    echo "COPIED  {$variant}\n";
                }
                break;
            }
        }

        if (!$found) {
            $notFound++;
            $stillMissing[] = $url;
        }
    }
}

// Write still-missing report
file_put_contents($stillMissingFile, implode("\n", $stillMissing) . "\n");

echo "\n" . str_repeat('=', 60) . "\n";
echo "RESULTS\n";
echo str_repeat('=', 60) . "\n";
echo "  Copied from backup:    {$copied}\n";
echo "  Not found in backup:   {$notFound}\n";
echo "  Page URLs (skipped):   {$skippedPages}\n";
echo "  Total missing input:   " . count($missing) . "\n";
echo "  Still missing:         " . count($stillMissing) . "\n";
echo "\nStill-missing paths written to: {$stillMissingFile}\n";
