<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\NameStart;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The calls of a file nested the ways the code refuses: a row read passed straight into another call, a call on a row
 * read in the same expression, and a null-safe call on another call's result. Each is a line and what to do instead.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class NestedCallScan extends CodeValidator
{
    private const array RECORD_READ_STARTS = ['find', 'first', 'sole'];

    private const array VALUE_READS = ['value', 'get', 'pluck', 'all', 'count', 'exists'];

    private const string MANY_RECORDS_FIND = 'findMany';

    /**
     * What a read row may be followed by: a transform of the option it stands in, or the Resource it is handed out as.
     */
    private const array TRANSFORMS = [
        'asResource',
        'map',
        'flatMap',
        'filter',
        'getOrElse',
        'getOrCall',
        'getOrThrow',
        'isDefined',
        'isEmpty',
        'forAll',
        'orElse',
        'get',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'nested-calls-2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $found = NodeIndex::findOfTypes(
            $file->statements,
            [
                Node\Expr\MethodCall::class,
                Node\Expr\NullsafeMethodCall::class,
                Node\Expr\StaticCall::class,
                Node\Expr\New_::class,
            ],
            fn (Node $node) => self::isCall($node) || $node instanceof New_,
        );
        $results = [];

        foreach ($found as $call) {
            array_push($results, ...self::faultsOf($call));
        }

        return $results;
    }

    /**
     * @param  Node  $call
     * @return list<array{line: int, fault: string}>
     */
    private static function faultsOf(Node $call): array
    {
        $faults = [];

        if ($call instanceof NullsafeMethodCall && self::isCall($call->var)) {
            $faults[] = [
                'line' => $call->getStartLine(),
                'fault' => "a null-safe call on a call's result: bind the "
                    .'result, leave early when it is missing, then call',
            ];
        }

        if ($call instanceof MethodCall && self::readsOneRecord($call->var) && ! self::isTransform($call)) {
            $faults[] = [
                'line' => $call->getStartLine(),
                'fault' => 'a call on a row read in one expression: name the pair as a method that takes the id, such as markMessageDelivered($id)',
            ];
        }

        if (! $call instanceof MethodCall && ! $call instanceof NullsafeMethodCall && ! $call instanceof StaticCall
            && ! $call instanceof New_) {
            return $faults;
        }

        if ($call->isPartialFunctionApplication()) {
            return $faults;
        }

        foreach ($call->getArgs() as $argument) {
            if (self::readsRecords($argument->value)) {
                $faults[] = [
                    'line' => $argument->value->getStartLine(),
                    'fault' => 'a row read passed straight into another call: bind it to a variable first',
                ];
            }
        }

        return $faults;
    }

    /**
     * @param  Node  $node
     *
     * @phpstan-assert-if-true MethodCall|NullsafeMethodCall|StaticCall $node
     *
     * @return bool
     */
    private static function isCall(Node $node): bool
    {
        return $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall;
    }

    /**
     * Whether the expression is a query chain that ends in a read: it starts at query() and its last call reads rows.
     */
    private static function readsRecords(Node $node): bool
    {
        return self::isNamedCall($node, self::isRecordRead(...)) && self::startsAtQuery($node);
    }

    /**
     * Whether the expression reads one row: a query chain or a model's static finder whose last call finds one row.
     */
    private static function readsOneRecord(Node $node): bool
    {
        return self::isNamedCall($node, self::isSingleRecordRead(...))
            && (self::isModelFinder($node) || self::startsAtQuery($node));
    }

    /**
     * @param  Node  $node
     * @param  \Closure(string): bool  $isNamed
     * @return bool
     */
    private static function isNamedCall(Node $node, \Closure $isNamed): bool
    {
        return self::isCall($node) && $node->name instanceof Node\Identifier
            && $isNamed($node->name->toString());
    }

    private static function isRecordRead(string $name): bool
    {
        return NameStart::isAnyOf($name, self::RECORD_READ_STARTS) || in_array($name, self::VALUE_READS, true);
    }

    private static function isSingleRecordRead(string $name): bool
    {
        return NameStart::isAnyOf($name, self::RECORD_READ_STARTS) && $name !== self::MANY_RECORDS_FIND;
    }

    /**
     * @param  MethodCall  $call
     * @return bool
     */
    private static function isTransform(MethodCall $call): bool
    {
        return $call->name instanceof Node\Identifier && in_array($call->name->toString(), self::TRANSFORMS, true);
    }

    /**
     * Whether the call is a model's own static finder: a class in a Models namespace or, inside a model, self or static.
     */
    private static function isModelFinder(Node $node): bool
    {
        if (! $node instanceof StaticCall || ! $node->class instanceof Node\Name) {
            return false;
        }

        $class = $node->class->toString();

        return str_contains($class, '\\Models\\') || in_array($class, ['self', 'static'], true);
    }

    /**
     * Whether a call chain starts at a model's query().
     */
    private static function startsAtQuery(Node $node): bool
    {
        while (self::isCall($node) && ! $node instanceof StaticCall) {
            $node = $node->var;
        }

        return $node instanceof StaticCall && $node->name instanceof Node\Identifier
            && $node->name->toString() === 'query';
    }

    // ----------[ Tests ]----------

    /**
     * No row read is passed straight into another call or acted on in the same expression, and no null-safe call hangs on
     * another call's result: the inner result is bound first, or the read and its action are one named method.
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
                    new FixtureCase('no call nests a record read or hangs on a call', ['tests/Fixtures/NestedCalls'], [
                        [
                            'line' => 16,
                            'fault' => 'a row read passed straight into another call: bind it to a variable first',
                        ],
                        [
                            'line' => 21,
                            'fault' => 'a null-safe call on a call\'s result: bind the result, leave early when it is missing, then call',
                        ],
                        [
                            'line' => 26,
                            'fault' => 'a call on a row read in one expression: name the pair as a method that takes the id, such as markMessageDelivered($id)',
                        ],
                        [
                            'line' => 31,
                            'fault' => 'a call on a row read in one expression: name the pair as a method that takes the id, such as markMessageDelivered($id)',
                        ],
                    ]),
                    new FixtureCase('a nested read a chained read and a call on a record read are listed and bound ones and subqueries are not', ['tests/Fixtures/NestedCalls'], [
                        [
                            'line' => 16,
                            'fault' => 'a row read passed straight into another call: bind it to a variable first',
                        ],
                        [
                            'line' => 21,
                            'fault' => 'a null-safe call on a call\'s result: bind the result, leave early when it is missing, then call',
                        ],
                        [
                            'line' => 26,
                            'fault' => 'a call on a row read in one expression: name the pair as a method that takes the id, such as markMessageDelivered($id)',
                        ],
                        [
                            'line' => 31,
                            'fault' => 'a call on a row read in one expression: name the pair as a method that takes the id, such as markMessageDelivered($id)',
                        ],
                    ]),
                ];
            }

            private const string FIXTURE = 'tests/Fixtures/NestedCalls';

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains when the scan cache is cold.')]
            public function test_no_call_nests_a_record_read_or_hangs_on_a_call(): void
            {
                $this->assertNoResults($this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]));
            }

            public function test_a_nested_read_a_chained_read_and_a_call_on_a_record_read_are_listed_and_bound_ones_and_subqueries_are_not(): void
            {
                preg_match_all('#NestedCalls/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

                $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);

                $this->assertSame(
                    ['PackageService:16', 'PackageService:21', 'PackageService:26', 'PackageService:31'],
                    $actual,
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    NestedCallScan::class,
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
