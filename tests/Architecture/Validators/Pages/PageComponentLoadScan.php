<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A component a page names, for its slot, a tab or a row, that reads its own data through a loader instead of drawing
 * what its page sent: the page embeds the data its components draw, read by the page's own resolvers.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class PageComponentLoadScan extends CodeValidator
{
    private const array COMPONENT_FOLDERS = ['exports/', 'pages/', 'panels/', 'components/'];

    private const string LOADER_IMPORT
        = '/import\s*\{[^}]*\b(load|loadAfter)\b[^}]*\}\s*from\s*["\']@(shared|kit)\/loaders["\']/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-component-loads-4';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Http/Pages/')) {
            return [];
        }

        $results = [];

        $strings = NodeIndex::findInstanceOf($file->statements, String_::class);

        foreach (array_filter($strings, self::isComponentPath(...)) as $path) {
            $component = self::componentFileOf($file->path, $path->value);

            if (self::readsThroughALoader($component)) {
                $fault = "{$path->value} reads its data through a loader: send it from the page's own resolver";

                $results[] = [
                    'line' => $path->getStartLine(),
                    'fault' => $fault,
                ];
            }
        }

        return $results;
    }

    /**
     * @param  String_  $node
     * @return bool
     */
    public static function isComponentPath(String_ $node): bool
    {
        if (str_contains($node->value, ' ')) {
            return false;
        }

        return array_any(self::COMPONENT_FOLDERS, str_starts_with($node->value, ?));
    }

    /**
     * The Vue file a component path names, from the resources/js folder of the page's owner.
     */
    public static function componentFileOf(string $pagePath, string $componentPath): string
    {
        if (DomainFileReader::extensionFolderOf($pagePath) !== '') {
            return Str::beforeLast($pagePath, '/src/')."/resources/js/{$componentPath}.vue";
        }

        $ownerFolder = self::regexMatch('#^(.*/(?:domain/Core|domain|tests/Fixtures)/[^/]+)/#', $pagePath, $match) === 1
            ? $match[1].'/resources/js'
            : base_path('resources/js');

        return "{$ownerFolder}/{$componentPath}.vue";
    }

    /**
     * Whether the component itself reads through a loader. A component it imports may still read on demand, such as a
     * command's output when its line is opened, which is no part of what the page shows.
     */
    private static function readsThroughALoader(string $component): bool
    {
        return self::regexMatch(self::LOADER_IMPORT, ParsedFile::textOf($component)) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * A component a page names draws what its page sent and never reads its own data through a loader: every page embeds
     * the data its components need, from its own resolvers.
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
                    new FixtureCase('a named component that loads is listed and one that draws its props is not', [
                        'tests/Fixtures/PageComponentLoads',
                        'tests/Fixtures/PageComponentLoads/Http/Pages/NotePage.php',
                    ], [[
                        'line' => 11,
                        'fault' => 'pages/notes/NoteHistory reads its data through a loader: send it from the page\'s own resolver',
                    ]]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_component_a_page_names_reads_through_a_loader(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->faultsIn($folders), 'Send it from the page: ');
            }

            public function test_a_named_component_that_loads_is_listed_and_one_that_draws_its_props_is_not(): void
            {
                $faults = $this->faultsIn([base_path('tests/Fixtures/PageComponentLoads')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame(['tests/Fixtures/PageComponentLoads/Http/Pages/NotePage.php:11'], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    PageComponentLoadScan::class,
                    $folders,
                ) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
