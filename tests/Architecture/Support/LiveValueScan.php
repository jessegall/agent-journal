<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Http\Attributes\DataResolver;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * What makes a live page prop any other way than a property typed LiveProp whose #[Resolver] names its events in
 * `live`: a liveProps() list, an extraProps() that builds a live or resolved prop by hand, a property typed LiveProp
 * whose resolver names no events, and a page object that makes a LiveProp by hand.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class LiveValueScan extends ArchitectureValidator
{
    private const array HAND_BUILT_CALLS = ['value', 'mark', 'on', 'resolve'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'live-values-6';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($results, ...self::faultsOf($class));
        }

        return $results;
    }

    /**
     * @return list<array{line: int, fault: string}>
     */
    private static function faultsOf(Class_ $class): array
    {
        $results = [];
        $listed = $class->getMethod('liveProps');

        if ($listed !== null) {
            $results[] = ['line' => $listed->getStartLine(), 'fault' => 'lists live props: type each property LiveProp'];
        }

        $extra = $class->getMethod('extraProps');
        $handBuilt = $extra === null ? [] : NodeIndex::find($extra->stmts ?? [], self::isHandBuiltCall(...));

        foreach ($handBuilt as $call) {
            $results[] = ['line' => $call->getStartLine(), 'fault' => 'extraProps() builds a prop by hand: declare it'];
        }

        $made = self::isPage($class) ? NodeIndex::find($class->stmts, self::isLiveValueMade(...)) : [];

        foreach ($made as $value) {
            $results[] = ['line' => $value->getStartLine(), 'fault' => 'makes a LiveProp by hand: type the property LiveProp'];
        }

        foreach ([...self::promotedParameters($class), ...$class->getProperties()] as $property) {
            if (self::isLiveTyped($property) && ! self::namesLiveEvents($property)) {
                $results[] = ['line' => $property->getStartLine(), 'fault' => 'typed LiveProp, but its #[Resolver] names no live events'];
            }
        }

        return $results;
    }

    private static function isHandBuiltCall(Node $node): bool
    {
        return $node instanceof MethodCall
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::HAND_BUILT_CALLS, true);
    }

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

    private static function isLiveTyped(Param|Property $property): bool
    {
        $type = $property->type;

        if (! $type instanceof Node\UnionType) {
            return false;
        }

        return array_any($type->types, fn (Node $member): bool => $member instanceof Node\Name && $member->getLast() === 'LiveProp');
    }

    /**
     * Whether the property's #[Resolver] names the events it is read again on, or it is a computed property that marks
     * itself live.
     */
    private static function namesLiveEvents(Param|Property $property): bool
    {
        foreach ($property->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $name = $attribute->name->getLast();

                if ($name === 'Computed') {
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

    private static function isLiveArgument(Arg $argument): bool
    {
        return $argument->name?->toString() === 'invalidatedBy';
    }

    /**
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

    private static function isPromoted(Param $parameter): bool
    {
        return $parameter->flags !== 0;
    }

    // ----------[ Tests ]----------

    /**
     * A live page prop is a property typed Inertia's LiveProp whose #[Resolver] names its events in `live`: no page lists
     * its live props, no extraProps() builds one by hand, and no class makes a LiveProp outside the one place that marks
     * props live.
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
                return [new FixtureCase('a list a hand built value a made live value and a live property without events are listed', ['tests/Fixtures/LivePageProps', 'tests/Fixtures/LivePageProps/HandBuiltPage.php', 'tests/Fixtures/LivePageProps/ListedPage.php', 'tests/Fixtures/LivePageProps/NoteWindowPage.php', 'tests/Fixtures/LivePageProps/UnnamedEventsPage.php'], [['line' => 23, 'fault' => 'extraProps() builds a prop by hand: declare it'], ['line' => 21, 'fault' => 'lists live props: type each property LiveProp'], ['line' => 14, 'fault' => 'makes a LiveProp by hand: type the property LiveProp'], ['line' => 14, 'fault' => 'typed LiveProp, but its #[Resolver] names no live events']])];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_every_live_page_value_is_a_property_typed_live(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->faultsIn($folders), 'Type it LiveProp with #[Resolver(..., invalidatedBy: [...])]: ');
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

                foreach (ArchitectureTester::findingsInFolders(LiveValueScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
