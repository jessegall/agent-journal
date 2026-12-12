<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestsIntoValidators\Validators;

use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A file that writes a word in capitals followed by an exclamation mark.
 *
 * @extends CodeValidator<string>
 */
final readonly class ShoutValidator extends CodeValidator
{
    public function key(): string
    {
        return 'shout:1';
    }

    public function collect(ParsedFile $file): array
    {
        return self::regexMatch('/[A-Z]{3,}!/', $file->code) === 1 ? ['shouts'] : [];
    }

    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
