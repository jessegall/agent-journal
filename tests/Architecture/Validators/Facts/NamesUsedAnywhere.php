<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Facts;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\NameScan;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\StringScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every name a file refers to in its code, its docblocks and its strings; strings are read against the project's
 * namespaces, so those are part of the key.
 *
 * @extends CodeValidator<NameUse>
 */
final readonly class NamesUsedAnywhere extends CodeValidator
{
    public function __construct(private ProjectRootList $roots) {}

    /**
     * Every name the files use, read through ScanCache.
     *
     * @param  list<string>  $files
     * @param  ProjectRootList  $roots
     * @return list<NameUse>
     */
    public static function usesIn(array $files, ProjectRootList $roots): array
    {
        return CodeValidatorRegistry::findings(new self($roots), $files);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'names-used-anywhere-4-'.sha1(serialize($this->roots->namespaces));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return [
            ...NameScan::of($file),
            ...$file->docblockNames(),
            ...StringScan::of($file, $this->roots),
        ];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
