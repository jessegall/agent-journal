<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestsIntoValidators\Validators;

use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A line of a file that runs past 120 characters; each fault is "line<TAB>text".
 *
 * @extends CodeValidator<string>
 */
final readonly class LineLengthValidator extends CodeValidator
{
    public function key(): string
    {
        return 'line-length:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            if (strlen($line) > 120) {
                $faults[] = ($index + 1)."\tline is too long";
            }
        }

        return $faults;
    }

    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
