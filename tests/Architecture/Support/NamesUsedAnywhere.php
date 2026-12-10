<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every name a file refers to in its code, its docblocks and its strings; strings are read against the project's
 * namespaces, so those are part of the key.
 *
 * @extends ArchitectureValidator<NameUse>
 */
final readonly class NamesUsedAnywhere extends ArchitectureValidator
{
    public function __construct(private ProjectRootList $roots) {}

    /**
     * Every name the files use, read through ScanCache.
     *
     * @param  list<string>  $files
     * @return list<NameUse>
     */
    public static function usesIn(array $files, ProjectRootList $roots): array
    {
        return ArchitectureTester::findings(new self($roots), $files);
    }

    public function key(): string
    {
        return 'names-used-anywhere-4-'.sha1(serialize($this->roots->namespaces));
    }

    public function collect(ParsedFile $file): array
    {
        return [...NameScan::of($file), ...$file->docblockNames(), ...StringScan::of($file, $this->roots)];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
