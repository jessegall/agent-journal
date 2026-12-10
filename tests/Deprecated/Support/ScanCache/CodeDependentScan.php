<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\ScanCache;

/**
 * A scan whose facts also rest on code outside the file it judges, such as a class that formats what it finds: the
 * walker folds those files into the scan's version, so a change to any of them judges every file again.
 */
interface CodeDependentScan
{
    /**
     * The files, as absolute paths or glob patterns, whose code the scan's facts rest on beside its own class.
     *
     * @return list<string>
     */
    public function codeFiles(): array;
}
