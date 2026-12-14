<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The domain list of config/journal.php names every domain outside core, so none ships switched off, and no core
 * domain, as core domains always run. Each fault is "Domain<TAB>why".
 *
 * @phpstan-type Fact array{0: 'listed'|'domain', 1: string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class DomainListValidator extends CodeValidator
{
    /**
     * The namespace part that makes a domain a core domain.
     */
    private const string CORE_NAMESPACE = '\\Core\\';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'domain-list:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            ...self::domainCode(),
            base_path('config/journal.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '/journal.php')) {
            return array_map(static fn (string $class): array => [
                'listed',
                $class,
            ], self::classesNamedIn($file));
        }

        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (DomainDependencyReader::isDomain($class)) {
                $facts[] = [
                    'domain',
                    $name,
                ];
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $listed = [];
        $domains = [];

        foreach (array_merge([], ...array_values($facts)) as [$type, $class]) {
            if ($type === 'listed') {
                $listed[$class] = true;
            } else {
                $domains[] = $class;
            }
        }

        $faults = [];

        foreach ($domains as $domain) {
            $isListed = isset($listed[$domain]);
            $isCore = self::isCore($domain);

            if (! $isCore && ! $isListed) {
                $faults[] = self::shortNameOf($domain)."\tis not listed in config/journal.php";
            }
        }

        foreach (array_keys($listed) as $class) {
            if (self::isCore($class)) {
                $faults[] = self::shortNameOf($class)."\tis a core domain, which always runs, and is listed in config/journal.php";
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'List every domain outside domain/Core in config/journal.php, and no core domain.';
    }

    /**
     * The full name of each class the file names with ::class.
     *
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function classesNamedIn(ParsedFile $file): array
    {
        $classes = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassConstFetch::class) as $named) {
            if ($named->class instanceof Name) {
                $resolved = $named->class->getAttribute('resolvedName', $named->class);

                $classes[] = $resolved instanceof Name ? $resolved->toString() : $named->class->toString();
            }
        }

        return $classes;
    }

    /**
     * Whether the class belongs to a core domain.
     */
    private static function isCore(string $class): bool
    {
        return str_contains('\\'.$class, self::CORE_NAMESPACE);
    }

    /**
     * The class's name without its namespace.
     */
    private static function shortNameOf(string $class): string
    {
        return basename(str_replace('\\', '/', $class));
    }

    // ----------[ Tests ]----------

    /**
     * A domain left out of the list is found, and so is a core domain in it.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a domain left out of the list and a core domain in it are found',
                        [
                            'tests/Fixtures/DomainList',
                        ],
                        [
                            "GiraffesDomain\tis not listed in config/journal.php",
                            "StablesDomain\tis a core domain, which always runs, and is listed in config/journal.php",
                        ],
                    ),
                ];
            }
        };
    }
}
