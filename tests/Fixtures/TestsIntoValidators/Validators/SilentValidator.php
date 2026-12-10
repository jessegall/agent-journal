<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestsIntoValidators\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A rule the fixture tester lists already.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class SilentValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'silent:1';
    }

    public function collect(ParsedFile $file): array
    {
        return [];
    }
}
