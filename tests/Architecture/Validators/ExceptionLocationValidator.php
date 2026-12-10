<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Throwable;

/**
 * Every exception class of a domain or the core lives in that domain's or core area's Exceptions folder; one outside
 * it is kept by its full name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ExceptionLocationValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * Every exception class of a domain or the core lives in that domain's or core area's Exceptions folder.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('an exception outside an exceptions folder is named and one inside passes', ['tests/Fixtures/Exceptions'], ['Tests\Fixtures\Exceptions\Loose\OrderRefused'])];
            }

            public function test_an_exception_outside_an_exceptions_folder_is_named_and_one_inside_passes(): void
            {
                $this->assertSame(
                    ['Tests\Fixtures\Exceptions\Loose\OrderRefused'],
                    self::misplacedIn([base_path('tests/Fixtures/Exceptions')]),
                );
            }

            public function test_every_exception_of_the_domains_the_core_and_test_support_lies_in_an_exceptions_folder(): void
            {
                $misplaced = self::misplacedIn([app_path(), ...DomainFileReader::domainCode(), base_path('tests/Support')]);

                $this->assertNoResults($misplaced, ArchitectureTester::messageOf(ExceptionLocationValidator::class));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function misplacedIn(array $folders): array
            {
                $misplaced = [];

                foreach (ArchitectureTester::findingsInFolders(ExceptionLocationValidator::class, $folders) as $classes) {
                    array_push($misplaced, ...$classes);
                }

                sort($misplaced);

                return $misplaced;
            }
        };
    }
}
