<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\ScanCache;

use Tests\Deprecated\Support\ScanCache\ParsedFile;
/**
 * One architecture rule's look at one file: what it finds there depends only on that file, so the finding can be kept
 * for as long as the file and the rule stay the same.
 *
 * @template TFinding
 */
interface FileScan
{
    /**
     * A name for the rule and the version of its logic; raise the version when the rule changes what it finds.
     */
    public function key(): string;

    /**
     * What this rule keeps from one file. It reads only that file, so the walker keeps it on disk by the file's content
     * and hands it back unchanged while the file stays the same.
     *
     * @return list<TFinding> plain values that survive serialize and unserialize
     */
    public function collect(ParsedFile $file): array;
}
