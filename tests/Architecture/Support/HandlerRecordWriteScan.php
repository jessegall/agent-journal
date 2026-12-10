<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpOption\None;
use PhpOption\Some;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The places a handler or support class writes a record by hand instead of through the model's own transition: a bulk
 * change of columns through a model's query, a column set on a model and then saved, and a composing handler that
 * creates or changes a record after the children it yields from nothing they gave back.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class HandlerRecordWriteScan extends ArchitectureValidator
{
    /**
     * The calls that end a query as a bulk change of columns; a retention's bulk delete of expired records stays allowed.
     */
    private const array BULK_WRITES = ['update', 'increment', 'decrement'];

    /**
     * The calls that create or change a record.
     */
    private const array RECORD_WRITES = ['save', 'update', 'delete', 'forceDelete', 'increment', 'decrement'];

    public const string BULK_WRITE = 'bulk-changes columns through a model query: call each record\'s own transition';

    public const string COLUMN_WRITE = 'sets a model column and saves it: name the change as a model transition';

    public const string INLINE_WRITE = 'yields child commands and also writes a record inline: yield a command for it';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'handler-record-writes-3';
    }

    public function collect(ParsedFile $file): array
    {
        $methods = NodeIndex::findInstanceOf($file->statements, ClassMethod::class);
        $faults = array_map(self::faultsOf(...), $methods);

        return array_merge([], ...$faults);
    }

    /**
     * @return list<array{line: int, fault: string}>
     */
    private static function faultsOf(ClassMethod $method): array
    {
        $statements = $method->stmts ?? [];
        $calls = NodeIndex::findInstanceOf($statements, MethodCall::class);
        $bulkWrites = array_filter($calls, self::isBulkWrite(...));
        $columnWrites = self::columnWritesIn($statements);
        $inlineWrites = self::recordWritesAfterFirstYield($statements);

        return [
            ...self::faultsAt($bulkWrites, self::BULK_WRITE),
            ...self::faultsAt($columnWrites, self::COLUMN_WRITE),
            ...self::faultsAt($inlineWrites, self::INLINE_WRITE),
        ];
    }

    private static function isBulkWrite(MethodCall $call): bool
    {
        return self::callNameIn($call, self::BULK_WRITES) && self::startsAtQuery($call->var);
    }

    /**
     * Whether the chain the call ends starts at a static query() call, as Model::query()->...->update() does.
     */
    private static function startsAtQuery(Node $receiver): bool
    {
        while ($receiver instanceof MethodCall) {
            $receiver = $receiver->var;
        }

        return $receiver instanceof StaticCall && $receiver->name instanceof Identifier
            && $receiver->name->toString() === 'query';
    }

    /**
     * The saves of a variable whose property the method set before.
     *
     * @param  array<Node>  $statements
     * @return list<MethodCall>
     */
    private static function columnWritesIn(array $statements): array
    {
        $assignments = NodeIndex::findInstanceOf($statements, Assign::class);
        $setVariables = array_filter(array_map(self::propertyOwnerOf(...), $assignments));
        $saves = array_filter(NodeIndex::findInstanceOf($statements, MethodCall::class), self::isSave(...));

        return array_values(array_filter($saves, fn (MethodCall $save) => in_array(self::variableName($save->var), $setVariables, true)));
    }

    private static function propertyOwnerOf(Assign $assignment): string|null
    {
        $target = $assignment->var;

        if (! $target instanceof PropertyFetch) {
            return null;
        }

        $owner = self::variableName($target->var);

        return $owner === 'this' ? null : $owner;
    }

    private static function isSave(MethodCall $call): bool
    {
        return self::callNameIn($call, ['save', 'saveAndAssert']);
    }

    /**
     * The record writes a composing method makes after it yielded its first child that use nothing a child gave back:
     * a write from a child's result makes the action's own record, any other belongs in a child command.
     *
     * @param  array<Node>  $statements
     * @return list<Node>
     */
    private static function recordWritesAfterFirstYield(array $statements): array
    {
        $firstYield = NodeIndex::findFirstInstanceOf($statements, Yield_::class);

        if ($firstYield === null) {
            return [];
        }

        $childResults = self::childResultNames($statements);
        $writes = self::recordWritesIn($statements);
        $laterWrites = array_filter($writes, fn (Node $write) => $write->getStartLine() > $firstYield->getStartLine());

        return array_values(array_filter($laterWrites, fn (Node $write) => ! self::usesAny($write, $childResults)));
    }

    /**
     * The variables that hold what a yielded child gave back, or a value made from one, in the order they are set.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private static function childResultNames(array $statements): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($statements, Assign::class) as $assignment) {
            $name = self::variableName($assignment->var);
            $isFromChild = NodeIndex::findFirstInstanceOf([$assignment->expr], Yield_::class) !== null;

            if ($name !== null && ($isFromChild || self::usesAny($assignment->expr, $names))) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * Whether the node reads any of the variables named.
     *
     * @param  list<string>  $names
     */
    private static function usesAny(Node $node, array $names): bool
    {
        $variables = NodeIndex::findInstanceOf([$node], Variable::class);

        return array_any($variables, fn (Variable $variable) => in_array(self::variableName($variable), $names, true));
    }

    /**
     * The creations and record changes a composing method makes itself.
     *
     * @param  array<Node>  $statements
     * @return list<Node>
     */
    private static function recordWritesIn(array $statements): array
    {
        $creations = array_filter(NodeIndex::findInstanceOf($statements, StaticCall::class), self::isCreation(...));
        $changes = array_filter(NodeIndex::findInstanceOf($statements, MethodCall::class), self::isRecordWrite(...));

        return [...array_values($creations), ...array_values($changes)];
    }

    /**
     * A model's create, never an Option's: Some::create and None::create make no record.
     */
    private static function isCreation(StaticCall $call): bool
    {
        $isOption = $call->class instanceof Name && in_array($call->class->toString(), [Some::class, None::class], true);

        return ! $isOption && $call->name instanceof Identifier && $call->name->toString() === 'create';
    }

    private static function isRecordWrite(MethodCall $call): bool
    {
        return self::callNameIn($call, self::RECORD_WRITES);
    }

    /**
     * @param  list<string>  $names
     */
    private static function callNameIn(MethodCall $call, array $names): bool
    {
        return $call->name instanceof Identifier && in_array($call->name->toString(), $names, true);
    }

    private static function variableName(Node $node): string|null
    {
        return $node instanceof Variable && is_string($node->name) ? $node->name : null;
    }

    /**
     * @param  array<int, Node>  $nodes
     * @return list<array{line: int, fault: string}>
     */
    private static function faultsAt(array $nodes, string $fault): array
    {
        $faults = [];

        foreach ($nodes as $node) {
            $faults[] = ['line' => $node->getStartLine(), 'fault' => $fault];
        }

        return $faults;
    }

    // ----------[ Tests ]----------

    /**
     * A command handler changes records only through each record's own model transition and the child commands it
     * yields: never a bulk change of columns through a query, a column set and saved by hand, or a write after the
     * children of a composing handler. A support class writes no record at all.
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
                return [new FixtureCase('no handler or support class writes a record itself', ['tests/Fixtures/HandlerRecordWrites/WritingHandler.php'], [['line' => 17, 'fault' => 'bulk-changes columns through a model query: call each record\'s own transition'], ['line' => 24, 'fault' => 'sets a model column and saves it: name the change as a model transition'], ['line' => 31, 'fault' => 'yields child commands and also writes a record inline: yield a command for it']]), new FixtureCase('a bulk change a saved column and a write after a yield are found and the rest are not', ['tests/Fixtures/HandlerRecordWrites/WritingHandler.php'], [['line' => 17, 'fault' => HandlerRecordWriteScan::BULK_WRITE], ['line' => 24, 'fault' => HandlerRecordWriteScan::COLUMN_WRITE], ['line' => 31, 'fault' => HandlerRecordWriteScan::INLINE_WRITE]])];
            }

            private const string FIXTURE = 'tests/Fixtures/HandlerRecordWrites/WritingHandler.php';

            /**
             * The folders a command handler or a support class lives in.
             */
            private const string HANDLER_OR_SUPPORT = '#/(Commands|Support)/#';

            #[TimeLimit(seconds: 20, reason: 'A cold run, after the scan changed, reads every handler and support class once.')]
            public function test_no_handler_or_support_class_writes_a_record_itself(): void
            {
                $files = array_filter(DomainFileReader::in([app_path(), ...DomainFileReader::domainCode()]), self::isHandlerOrSupport(...));
                $faults = ArchitectureTester::findingsByFile(HandlerRecordWriteScan::class, array_values($files));

                $this->assertNoResults(array_filter($faults));
            }

            public function test_a_bulk_change_a_saved_column_and_a_write_after_a_yield_are_found_and_the_rest_are_not(): void
            {
                $faults = ArchitectureTester::findings(HandlerRecordWriteScan::class, [base_path(self::FIXTURE)]);

                $this->assertSame([
                    ['line' => 17, 'fault' => HandlerRecordWriteScan::BULK_WRITE],
                    ['line' => 24, 'fault' => HandlerRecordWriteScan::COLUMN_WRITE],
                    ['line' => 31, 'fault' => HandlerRecordWriteScan::INLINE_WRITE],
                ], $faults);
            }

            private static function isHandlerOrSupport(string $path): bool
            {
                return preg_match(self::HANDLER_OR_SUPPORT, $path) === 1;
            }
        };
    }
}
