<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\TestCase as BaseTestCase;

/**
 * Each domain with machinery tests has its own TestCase, Domain\<Name>\Tests\TestCase extending the shared
 * Tests\TestCase, and every machinery test of the domain extends it.
 *
 * @extends ArchitectureValidator<array{domain: string, class: string}>
 */
final readonly class DomainTestCaseValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'domain-test-case:1';
    }

    public function paths(): array
    {
        return [base_path('domain')];
    }

    public function collect(ParsedFile $file): array
    {
        $isTest = self::regexMatch('#/domain/([^/]+)/tests/Machinery/.+Test\.php$#', $file->path, $location) === 1;

        if (! $isTest) {
            return [];
        }

        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
        $names = array_filter(array_map(self::nameOf(...), $classes));

        return array_values(array_map(fn (string $class) => ['domain' => $location[1], 'class' => $class], $names));
    }

    public function validate(array $facts): array
    {
        $byDomain = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            $byDomain[$fact['domain']][] = $fact['class'];
        }

        ksort($byDomain);
        $faults = [];

        foreach ($byDomain as $domain => $classes) {
            $base = "Domain\\{$domain}\\Tests\\TestCase";

            if (! ParsedFile::extendsType($base, BaseTestCase::class)) {
                $faults[] = "{$domain} has machinery tests but no {$base} extending Tests\\TestCase";

                continue;
            }

            sort($classes);

            foreach ($classes as $class) {
                if (! ParsedFile::extendsType($class, $base)) {
                    $faults[] = "{$class} does not extend {$base}";
                }
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Give each domain with machinery tests its own Tests\TestCase and extend it in every machinery test.';
    }

    private static function nameOf(Class_ $class): string|null
    {
        return $class->namespacedName?->toString();
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [
                    new FixtureCase(
                        'a domain with a machinery test and no TestCase of its own is found',
                        ['tests/Fixtures/DomainTestCaseValidator/Planted'],
                        ['Planted has machinery tests but no Domain\\Planted\\Tests\\TestCase extending Tests\\TestCase'],
                    ),
                    new FixtureCase(
                        'a machinery test that does not extend its domain TestCase is found',
                        ['tests/Fixtures/DomainTestCaseValidator/Stray'],
                        ['Domain\\Comments\\Tests\\Machinery\\StrayTest does not extend Domain\\Comments\\Tests\\TestCase'],
                    ),
                    new FixtureCase(
                        'a file in the machinery folder that is no test passes',
                        ['tests/Fixtures/DomainTestCaseValidator/Kept'],
                        [],
                    ),
                ];
            }
        };
    }
}
