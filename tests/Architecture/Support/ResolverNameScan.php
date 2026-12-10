<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Http\Attributes\DataResolver;
use PhpParser\Node\Attribute;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Each page property filled by #[DataResolver(...)], with whether the resolver is named, with DataResolver at its end, for
 * the property's type without Data, Resource or Dto, or for the property's name, which may open with words of the
 * page's name.
 *
 * @extends ArchitectureValidator<array{line: int, resolver: string, fits: bool, expected: string}>
 */
final readonly class ResolverNameScan extends ArchitectureValidator
{
    private const string VALUE_SUFFIX = '/(Data|Resource|Dto)$/';

    /**
     * The ending of every page data resolver's name (PageDataResolverNamesTest).
     */
    private const string SUFFIX = 'DataResolver';

    /**
     * The is, has or can that opens a yes-or-no property: its resolver is named for what follows, since a type never
     * opens with a verb (isSetupRequired by SetupRequiredResolver).
     */
    private const string QUESTION_OPENING = '/^(is|has|can)(?=[A-Z])/';

    private const array LAZY_TYPES = ['Lazy', 'ClosureLazy', 'InertiaLazy', 'InertiaDeferred'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'resolver-names-8';
    }

    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Http/')) {
            return [];
        }

        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $pageWords = self::pageWordsOf((string) $class->name);
            $holders = [
                ...NodeIndex::findInstanceOf($class->stmts, Param::class),
                ...NodeIndex::findInstanceOf($class->stmts, Property::class),
            ];

            foreach ($holders as $holder) {
                $resolver = self::resolverOf($holder);

                if ($resolver !== '') {
                    $results[] = self::resultOf($holder, $resolver, $pageWords);
                }
            }
        }

        return $results;
    }

    /**
     * @param  list<string>  $pageWords
     * @return array{line: int, resolver: string, fits: bool, expected: string}
     */
    private static function resultOf(Param|Property $holder, string $resolver, array $pageWords): array
    {
        $names = self::fittingNamesOf($holder);
        $byDeclaredName = $names[0];
        $fits = in_array($resolver, $names, true) || self::fitsWithPagePrefix($resolver, $byDeclaredName, $pageWords);

        $expected = implode(' or ', $names);

        return ['line' => $holder->getStartLine(), 'resolver' => $resolver, 'fits' => $fits, 'expected' => $expected];
    }

    /**
     * Whether the resolver is named for the property, opened by words that all come from the page's name.
     *
     * @param  list<string>  $pageWords
     */
    private static function fitsWithPagePrefix(string $resolver, string $name, array $pageWords): bool
    {
        if (! str_ends_with($resolver, $name)) {
            return false;
        }

        $prefix = substr($resolver, 0, strlen($resolver) - strlen($name));

        return array_diff(self::wordsOf($prefix), $pageWords) === [];
    }

    /**
     * The words of the page's name, each also as one: Accounts on AccountsPage also gives Account.
     *
     * @return list<string>
     */
    private static function pageWordsOf(string $pageName): array
    {
        $words = self::wordsOf($pageName);
        $singulars = array_map(fn (string $word): string => self::regexReplace('/s$/', '', $word), $words);

        return array_values(array_unique([...$words, ...$singulars]));
    }

    /**
     * The capitalised words a class name is made of.
     *
     * @return list<string>
     */
    private static function wordsOf(string $name): array
    {
        self::regexMatchAll('/[A-Z][a-z0-9]*/', $name, $matches);

        return $matches[0];
    }

    /**
     * The short name of the resolver the holder's #[DataResolver(...)] names, empty when it has none.
     */
    private static function resolverOf(Param|Property $holder): string
    {
        foreach ($holder->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $class = self::resolverClassOf($attribute);

                if ($class !== '') {
                    return $class;
                }
            }
        }

        return '';
    }

    private static function resolverClassOf(Attribute $attribute): string
    {
        $argument = $attribute->args[0]->value ?? null;
        $isResolver = $attribute->name->getLast() === class_basename(DataResolver::class);

        if (! $isResolver || ! $argument instanceof ClassConstFetch || ! $argument->class instanceof Name) {
            return '';
        }

        return $argument->class->getLast();
    }

    /**
     * The resolver names that say what the holder holds: from its value type and from its own name.
     *
     * @return list<string>
     */
    private static function fittingNamesOf(Param|Property $holder): array
    {
        $name = $holder instanceof Param ? (string) ($holder->var->name ?? '') : $holder->props[0]->name->toString();
        $target = self::regexReplace(self::QUESTION_OPENING, '', $name);
        $names = [ucfirst($name).self::SUFFIX, ucfirst($target).self::SUFFIX];
        $type = self::valueTypeOf($holder->type);

        if ($type !== '') {
            $names[] = self::regexReplace(self::VALUE_SUFFIX, '', $type).self::SUFFIX;
        }

        return array_values(array_unique($names));
    }

    /**
     * The short name of the class the holder holds, leaving out Lazy and null; empty for a built-in type.
     */
    private static function valueTypeOf(Identifier|Name|ComplexType|null $type = null): string
    {
        $types = match (true) {
            $type instanceof UnionType => $type->types,
            $type instanceof NullableType => [$type->type],
            default => [$type],
        };

        foreach ($types as $candidate) {
            if ($candidate instanceof Name && ! in_array($candidate->getLast(), self::LAZY_TYPES, true)) {
                return $candidate->getLast();
            }
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A resolver that fills one property of a page is named for what it fills, the property's type or its name; one that
     * fills more than one property is shared and named for what they share.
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
                return [new FixtureCase('a misnamed resolver is listed and a fitting or shared one is not', ['tests/Deprecated/Fixtures/ResolverNames', 'tests/Deprecated/Fixtures/ResolverNames/Http/Pages/NotePages.php'], [['line' => 11, 'resolver' => 'NoteTextDataResolver', 'fits' => true, 'expected' => 'TextDataResolver or NoteTextDataResolver'], ['line' => 14, 'resolver' => 'RecordsDataResolver', 'fits' => true, 'expected' => 'RecordsDataResolver'], ['line' => 17, 'resolver' => 'ChatNoteHistoryDataResolver', 'fits' => false, 'expected' => 'HistoryDataResolver or NoteHistoryDataResolver'], ['line' => 20, 'resolver' => 'SharedCountDataResolver', 'fits' => false, 'expected' => 'CountDataResolver'], ['line' => 26, 'resolver' => 'SharedCountDataResolver', 'fits' => false, 'expected' => 'TotalDataResolver']])];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_every_resolver_is_named_for_what_it_fills(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->faultsIn($folders), 'Rename the resolver for what it fills: ');
            }

            public function test_a_misnamed_resolver_is_listed_and_a_fitting_or_shared_one_is_not(): void
            {
                $faults = $this->faultsIn([base_path('tests/Deprecated/Fixtures/ResolverNames')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame(['tests/Deprecated/Fixtures/ResolverNames/Http/Pages/NotePages.php:17'], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $uses = [];

                foreach (ArchitectureTester::findingsInFolders(ResolverNameScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $uses[$result['resolver']][] = [str_replace(base_path().'/', '', $path), $result];
                    }
                }

                $faults = [];

                foreach ($uses as $resolver => $locations) {
                    $isShared = count($locations) > 1;

                    foreach ($locations as [$path, $result]) {
                        if (! $result['fits'] && ! $isShared) {
                            $faults[] = "{$path}:{$result['line']}\t{$resolver} fills it: name it {$result['expected']}";
                        }
                    }
                }

                return $faults;
            }
        };
    }
}
