<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Pages\Contracts\PageReader;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\SignalledResolver;
use App\Http\Pages\PageObject;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * What makes a live page prop any way but a LiveProp property whose #[DataResolver] names its events in `reloadSignals`:
 * a liveProps() list, an extraProps() that builds a prop by hand, a LiveProp whose resolver names no events, a
 * LiveProp made by hand, a clock or hash token in a page or its resolver, and a resolver that invokes a sibling's.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class LiveValueScan extends CodeValidator
{
    private const array HAND_BUILT_CALLS = ['value', 'mark', 'on', 'resolve'];

    private const array TOKEN_FUNCTIONS = ['hrtime', 'microtime', 'time', 'now', 'md5', 'sha1', 'hash', 'crc32'];

    private const array SIGNALLING_TYPES = [SignalledResolver::class, PageReader::class];

    private const array SIBLING_TYPES = [PageResolver::class, DataResolver::class];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'live-values-9';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($results, ...self::faultsOf($class));
        }

        return $results;
    }

    /**
     * @param  Class_  $class
     * @return list<array{line: int, fault: string}>
     */
    private static function faultsOf(Class_ $class): array
    {
        $results = [];
        $listed = $class->getMethod('liveProps');

        if ($listed !== null) {
            $results[] = [
                'line' => $listed->getStartLine(),
                'fault' => 'lists live props: type each property LiveProp',
            ];
        }

        $extra = $class->getMethod('extraProps');
        $handBuilt = $extra === null ? [] : NodeIndex::find($extra->stmts ?? [], self::isHandBuiltCall(...));

        foreach ($handBuilt as $call) {
            $results[] = [
                'line' => $call->getStartLine(),
                'fault' => 'extraProps() builds a prop by hand: declare it',
            ];
        }

        $made = self::isPage($class) ? NodeIndex::find($class->stmts, self::isLiveValueMade(...)) : [];

        foreach ($made as $value) {
            $results[] = [
                'line' => $value->getStartLine(),
                'fault' => 'makes a LiveProp by hand: type the property LiveProp',
            ];
        }

        $isPageCode = self::isPageObject($class) || self::isPageResolver($class);
        $tokens = $isPageCode ? NodeIndex::find($class->stmts, self::isTokenCall(...)) : [];

        foreach ($tokens as $call) {
            $results[] = [
                'line' => $call->getStartLine(),
                'fault' => 'a clock or hash token: read a domain revision',
            ];
        }

        $siblings = self::isPageResolver($class) ? NodeIndex::find($class->stmts, self::invokesResolver(...)) : [];

        foreach ($siblings as $call) {
            $fault = 'invokes a resolver of a sibling prop: declare it';

            $results[] = [
                'line' => $call->getStartLine(),
                'fault' => $fault,
            ];
        }

        foreach ([...self::promotedParameters($class), ...$class->getProperties()] as $property) {
            if (self::isLiveTyped($property) && ! self::namesLiveEvents($property)) {
                $fault = 'typed LiveProp, but its #[DataResolver] names no live events';

                $results[] = [
                    'line' => $property->getStartLine(),
                    'fault' => $fault,
                ];
            }
        }

        return $results;
    }

    /**
     * A page object by what it extends, as far as the autoloader knows it.
     */
    private static function isPageObject(Class_ $class): bool
    {
        return $class->extends !== null && ParsedFile::matchesType($class->extends->toString(), PageObject::class);
    }

    /**
     * @param  Class_  $class
     * @return bool
     */
    private static function isPageResolver(Class_ $class): bool
    {
        return $class->extends !== null
            && ParsedFile::matchesType($class->extends->toString(), PageResolver::class);
    }

    /**
     * A call that makes a value from the clock or from a hash of other values.
     */
    private static function isTokenCall(Node $node): bool
    {
        return $node instanceof FuncCall
            && $node->name instanceof Node\Name
            && in_array($node->name->getLast(), self::TOKEN_FUNCTIONS, true);
    }

    /**
     * A page resolver or the prop wrapper built or called inside a resolver: the prop it belongs to reads it alone.
     */
    private static function invokesResolver(Node $node): bool
    {
        if (! $node instanceof New_ && ! $node instanceof StaticCall) {
            return false;
        }

        $name = $node->class;

        return $name instanceof Node\Name
            && array_any(
                self::SIBLING_TYPES,
                fn (string $type): bool => ParsedFile::matchesType($name->toString(), $type),
            );
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isHandBuiltCall(Node $node): bool
    {
        return $node instanceof MethodCall
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::HAND_BUILT_CALLS, true);
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isLiveValueMade(Node $node): bool
    {
        return $node instanceof New_ && $node->class instanceof Node\Name && $node->class->getLast() === 'LiveProp';
    }

    /**
     * A page object: it extends the root page object, a layout or another page.
     */
    private static function isPage(Class_ $class): bool
    {
        $parent = $class->extends?->getLast() ?? '';

        return $parent === 'PageObject' || str_ends_with($parent, 'Layout') || str_ends_with($parent, 'Page');
    }

    /**
     * @param  Param|Property  $property
     * @return bool
     */
    private static function isLiveTyped(Param|Property $property): bool
    {
        $type = $property->type;

        if (! $type instanceof Node\UnionType) {
            return false;
        }

        return array_any($type->types, fn (Node $member): bool => $member instanceof Node\Name && $member->getLast() === 'LiveProp');
    }

    /**
     * Whether the property's #[DataResolver] names the events it is read again on, or it is a computed property
     * that marks itself live, or a record's reader, which takes its events from the record.
     */
    private static function namesLiveEvents(Param|Property $property): bool
    {
        foreach ($property->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $name = $attribute->name->getLast();

                if (in_array($name, ['Computed', class_basename(RecordReader::class)], true)) {
                    return true;
                }

                $isDataResolver = $name === class_basename(DataResolver::class);

                if ($isDataResolver && array_any($attribute->args, self::isLiveArgument(...))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  Arg  $argument
     * @return bool
     */
    private static function isLiveArgument(Arg $argument): bool
    {
        if ($argument->name?->toString() === 'reloadSignals') {
            return true;
        }

        $value = $argument->value;

        if (! $value instanceof ClassConstFetch || ! $value->class instanceof Node\Name) {
            return false;
        }

        $resolver = $value->class->toString();

        return array_any(self::SIGNALLING_TYPES, fn (string $type): bool => ParsedFile::matchesType($resolver, $type));
    }

    /**
     * @param  Class_  $class
     * @return list<Param>
     */
    private static function promotedParameters(Class_ $class): array
    {
        $constructor = $class->getMethod('__construct');

        if (! $constructor instanceof ClassMethod) {
            return [];
        }

        return array_values(array_filter($constructor->params, self::isPromoted(...)));
    }

    /**
     * @param  Param  $parameter
     * @return bool
     */
    private static function isPromoted(Param $parameter): bool
    {
        return $parameter->flags !== 0;
    }

    // ----------[ Tests ]----------

    /**
     * A live page prop is a property typed Inertia's LiveProp whose #[DataResolver] names its events in `reloadSignals`: no page lists
     * its live props, no extraProps() builds one by hand, and no class makes a LiveProp outside the one place that marks
     * props live.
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
                    new FixtureCase('a list a hand built value a made live value and a live property without events are listed', [
                        'tests/Fixtures/LivePageProps',
                        'tests/Fixtures/LivePageProps/HandBuiltPage.php',
                        'tests/Fixtures/LivePageProps/ListedPage.php',
                        'tests/Fixtures/LivePageProps/NoteWindowPage.php',
                        'tests/Fixtures/LivePageProps/ReaderEventsPage.php',
                        'tests/Fixtures/LivePageProps/UnnamedEventsPage.php',
                    ], [
                        [
                            'line' => 23,
                            'fault' => 'extraProps() builds a prop by hand: declare it',
                        ],
                        [
                            'line' => 21,
                            'fault' => 'lists live props: type each property LiveProp',
                        ],
                        [
                            'line' => 14,
                            'fault' => 'makes a LiveProp by hand: type the property LiveProp',
                        ],
                        [
                            'line' => 14,
                            'fault' => 'typed LiveProp, but its #[DataResolver] names no live events',
                        ],
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_every_live_page_value_is_a_property_typed_live(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->faultsIn($folders), 'Type it LiveProp with #[Resolver(..., reloadSignals: [...])]: ');
            }

            public function test_a_list_a_hand_built_value_a_made_live_value_and_a_live_property_without_events_are_listed(): void
            {
                $faults = $this->faultsIn([base_path('tests/Fixtures/LivePageProps')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                sort($locations);

                $this->assertSame([
                    'tests/Fixtures/LivePageProps/HandBuiltPage.php:23',
                    'tests/Fixtures/LivePageProps/ListedPage.php:21',
                    'tests/Fixtures/LivePageProps/NoteWindowPage.php:14',
                    'tests/Fixtures/LivePageProps/UnnamedEventsPage.php:14',
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    LiveValueScan::class,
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
