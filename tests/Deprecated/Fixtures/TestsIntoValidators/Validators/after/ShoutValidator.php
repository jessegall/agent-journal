<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestsIntoValidators\Validators;

use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A file that writes a word in capitals followed by an exclamation mark.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ShoutValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'shout:1';
    }

    public function collect(ParsedFile $file): array
    {
        return self::regexMatch('/[A-Z]{3,}!/', $file->code) === 1 ? ['shouts'] : [];
    }

    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
