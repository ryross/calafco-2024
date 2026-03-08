#!/usr/bin/env php
<?php
/**
 * Copy remaining 16 missing files from backup, mapping renamed/relocated versions.
 */

$backupRoot  = '/Users/ryross/Sites/CALAFCO/CALAFCO Old Website/Old Website Backup Files - 2023';
$archiveRoot = __DIR__;

// Map: missing URL path => backup file path (relative to $backupRoot)
// Found via `find` searches across the backup
$mapping = [
    // Sphere newsletters — renamed from short names to "The Sphere Month Year.pdf"
    '/sites/default/files/resources/Feb2006.pdf'
        => 'files/resources/The_Sphere/The Sphere Feb 2006.pdf',
    '/sites/default/files/resources/June2006.pdf'
        => 'files/resources/The_Sphere/The Sphere Jun 2006.pdf',
    '/sites/default/files/resources/Aug_07_Sphere.pdf'
        => 'files/resources/The_Sphere/The Sphere Aug 2007.pdf',
    '/sites/default/files/resources/Sept-06_Sphere.pdf'
        => 'files/resources/The_Sphere/The Sphere Aug 2006.pdf',  // closest match — Sep 2006 not found, Aug 2006 exists
    '/sites/default/files/resources/Sphere-Oct09.pdf'
        => 'files/resources/The_Sphere/The Sphere Oct 2009.pdf',  // also at Sphere-Oct09_0.pdf

    // HOA documents
    '/sites/default/files/resources/HOA_CALAFCO_U_072506_0.pdf'
        => 'files/resources/HOA2_Handout_7_06_0.pdf',

    // Articles of Incorporation — double-encoded %2520 in URL
    '/sites/default/files/resources/CALAFCO%2520Articles%2520of%2520Incorporation.pdf'
        => 'Old Website Resource Files/resources/CALAFCO Articles of Incorporation.pdf',

    // Bylaws — the 2010 version isn't there, but newer versions exist. Use the _0 suffix version
    '/sites/default/files/resources/CALAFCO_Bylaws-2010_0.pdf'
        => 'files/resources/CALAFCO Bylaws updated and adopted 10_31_19.pdf',

    // Member directories — found in Old Website Resource Files
    '/sites/default/files/resources/2013-2014%20Member%20Directory_Nov%202013.pdf'
        => 'Old Website Resource Files/documents/Old Member Directories/2013-2014 Member Directory_Nov 2013.pdf',
    '/sites/default/files/resources/2014-2015%20Member%20Directory_Sep%202014%20FINAL.pdf'
        => 'Old Website Resource Files/documents/Old Member Directories/2014-2015 Member Directory_Sep 2014 FINAL.pdf',
    '/sites/default/files/resources/CALAFCO_Member_Directory-2012.pdf'
        => null,  // Not found anywhere in backup

    // 2013 Member Directory REV2
    '/sites/default/files/resources/2013%20Member%20Directory%20Pages_REV2_March_2013.pdf'
        => null,  // Not found anywhere in backup

    // AG Opinions — different filenames
    '/sites/default/files/resources/AlternateMember_AG_Opinion.doc'
        => 'files/documents/AG Opinion No. 98-1011 Alternate Members.pdf',  // PDF not .doc
    '/sites/default/files/resources/Incorp_Boundaries_AG_Opinion.doc'
        => 'files/documents/AG Opinion No. 07-206 Incorp Boundaries.pdf',  // PDF not .doc

    // Legislative Summary
    '/sites/default/files/resources/2015-16_Legislative_Summary.pdf'
        => null,  // Only 2017+ summaries found

    // Orange Handouts (under /files/ not /sites/default/files/)
    '/files/2013%20Annual%20Conference/Orange_Handouts_Today_and_Tomorrow.pdf'
        => null,  // Not found
];

$copied = 0;
$notFound = 0;

foreach ($mapping as $url => $backupPath) {
    if ($backupPath === null) {
        echo "SKIP    {$url} (not in backup)\n";
        $notFound++;
        continue;
    }

    $src = $backupRoot . '/' . $backupPath;
    if (!file_exists($src)) {
        echo "ERROR   Source not found: {$backupPath}\n";
        $notFound++;
        continue;
    }

    // Destination preserves the URL structure
    $decodedUrl = urldecode(urldecode($url)); // double-decode for %2520 cases
    $destPath = $archiveRoot . $decodedUrl;

    $destDir = dirname($destPath);
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    copy($src, $destPath);
    $copied++;
    $size = round(filesize($destPath) / 1024);
    echo "COPIED  {$decodedUrl} ({$size} KB)\n";
    echo "  from: {$backupPath}\n";
}

echo "\n" . str_repeat('=', 60) . "\n";
echo "Copied: {$copied}, Not found: {$notFound}\n";

// Update still-missing.txt — remove the ones we just copied
$stillMissing = array_filter(array_map('trim', file($archiveRoot . '/still-missing.txt')));
$copiedUrls = array_keys(array_filter($mapping, fn($v) => $v !== null));
$stillMissing = array_filter($stillMissing, fn($url) => !in_array($url, $copiedUrls));
file_put_contents($archiveRoot . '/still-missing.txt', implode("\n", $stillMissing) . "\n");
echo "Updated still-missing.txt: " . count($stillMissing) . " remaining\n";
