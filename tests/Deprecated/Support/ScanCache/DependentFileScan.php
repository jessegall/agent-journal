<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\ScanCache;

use Tests\Deprecated\Support\ScanCache\FileScan;
/**
 * A scan whose findings in a file also depend on other files, such as a handler's on its command: the cache judges
 * the file again whenever one of them changes.
 *
 * @template TFinding
 *
 * @extends FileScan<TFinding>
 */
interface DependentFileScan extends FileScan
{
    /**
     * The other files the findings in this file depend on.
     *
     * @return list<string>
     */
    public function dependenciesOf(string $path): array;
}
