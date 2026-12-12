<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestsIntoValidators\Validators;

use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A rule the fixture tester lists already.
 *
 * @extends CodeValidator<string>
 */
final readonly class SilentValidator extends CodeValidator
{
    public function key(): string
    {
        return 'silent:1';
    }

    public function collect(ParsedFile $file): array
    {
        return [];
    }

    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
