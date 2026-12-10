<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestsIntoValidators\Validators;

use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A line of a file that runs past 120 characters; each fault is "line<TAB>text".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class LineLengthValidator extends ArchitectureValidator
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

    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
