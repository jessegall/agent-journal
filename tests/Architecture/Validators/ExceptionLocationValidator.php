<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Support\ScanCache\ParsedFile;
use Throwable;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every exception class of a domain or the core lives in that domain's or core area's Exceptions folder; one outside
 * it is kept by its full name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ExceptionLocationValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'exception-location:1';
    }

    public function paths(): array
    {
        return [...parent::paths(), base_path('tests/Support')];
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/ClassesDeclared.php')];
    }

    public function collect(ParsedFile $file): array
    {
        if (basename(dirname($file->path)) === 'Exceptions') {
            return [];
        }

        $classes = new ClassesDeclared()->collect($file);

        return array_values(array_filter($classes, self::isException(...)));
    }

    public function message(): string
    {
        return 'Move each exception into the Exceptions folder of its domain or core area.';
    }

    private static function isException(string $class): bool
    {
        return ParsedFile::extendsType($class, Throwable::class);
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('an exception outside an exceptions folder is named and one inside passes', ['tests/Fixtures/Exceptions'], ['Tests\Fixtures\Exceptions\Loose\OrderRefused'])];
    }
}
