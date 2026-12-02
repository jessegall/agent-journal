<?php

declare(strict_types=1);

/*
 * Adds to the commit's record of built images the rows an earlier record holds and it lacks, so an image built and
 * checked on this server stays verified across installs. Arguments: the earlier record, which may be missing, and the
 * commit's record.
 */

[, $earlier, $recordPath] = $argv;
$kept = is_file($earlier) ? json_decode((string) file_get_contents($earlier), true, flags: JSON_THROW_ON_ERROR)['images'] : [];
$record = json_decode((string) file_get_contents($recordPath), true, flags: JSON_THROW_ON_ERROR);

foreach ($kept as $row) {
    if (! in_array($row, $record['images'], true)) {
        $record['images'][] = $row;
    }
}

file_put_contents($recordPath, json_encode($record, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
