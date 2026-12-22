<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The page data resolvers not named for data: each class that extends PageDataResolver and whose name does not end
 * in DataResolver, as its full class name. PageDataResolverNamesTest reads it.
 *
 * @extends CodeValidator<string>
 */
final readonly class PageDataResolverNameScan extends CodeValidator
{
    /**
     * The base.
     */
    private const string BASE = 'PageDataResolver';

    /**
     * The suffix.
     */
    private const string SUFFIX = 'DataResolver';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-data-resolver-names-1';
    }

    /**
     * @param  ParsedFile  $file
     * @return list<string>
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (self::isMisnamed($class)) {
                $found[] = (string) $class->namespacedName?->toString();
            }
        }

        return $found;
    }

    /**
     * The name the class takes: its Resolver ending becomes DataResolver.
     */
    public static function dataNameOf(string $class): string
    {
        $stem = self::regexReplace('/Resolver$/', '', $class);

        return $stem.self::SUFFIX;
    }

    /**
     * @param  Class_  $class
     * @return bool
     */
    private static function isMisnamed(Class_ $class): bool
    {
        $isPageDataResolver = $class->extends?->getLast() === self::BASE;
        $name = (string) $class->name?->toString();

        return $isPageDataResolver && ! str_ends_with($name, self::SUFFIX);
    }

    // ----------[ Tests ]----------

    /**
     * Every page data resolver is named for the data it gives: a class that extends PageDataResolver ends in DataResolver,
     * such as ProjectsDataResolver.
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
                    new FixtureCase('a page data resolver named without data is found and one named for data is not', ['tests/Fixtures/PageDataResolverNames'], [
                        'Tests\Fixtures\PageDataResolverNames\ProjectsResolver',
                    ]),
                    new FixtureCase('every page data resolver is named for data', ['tests/Fixtures/PageDataResolverNames'], [
                        'Tests\Fixtures\PageDataResolverNames\ProjectsResolver',
                    ]),
                ];
            }

            /**
             * The fix.
             */
            private const string FIX = 'Put these lines in a file and rename them with php tools/refactor move-classes --list=<file> --apply:';

            public function test_a_misnamed_resolver_is_renamed_with_data_before_resolver(): void
            {
                $this->assertSame('App\\Http\\ProjectsDataResolver', PageDataResolverNameScan::dataNameOf('App\\Http\\ProjectsResolver'));
            }

            public function test_every_page_data_resolver_is_named_for_data(): void
            {
                $found = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);
                $moves = array_map(self::moveOf(...), $found);

                $this->assertNoResults($moves, self::FIX);
            }

            /**
             * The move line that renames the class for its data.
             */
            private static function moveOf(string $class): string
            {
                $renamed = PageDataResolverNameScan::dataNameOf($class);

                return "{$class} {$renamed}";
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function findingsIn(array $folders): array
            {
                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    PageDataResolverNameScan::class,
                    $folders,
                ) as $findings) {
                    array_push($found, ...$findings);
                }

                sort($found);

                return $found;
            }
        };
    }
}
