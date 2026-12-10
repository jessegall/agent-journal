<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Behaviors\Behaviour;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * What a state's lifecycle, hook and fact methods and a listener's handle method give back, read from the syntax
 * tree: each one declared to return an array, and each return or yield of an array or a plain value. Such a method
 * gives nothing, a command or an event returned straight, or several yielded; a hook may give its answer parts too.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class StateReturnScan extends ArchitectureValidator
{
    private const string LISTENERS = '\\Listeners\\';

    public const string BEHAVIOUR_PUSH = 'pushes a state from a behavior';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'state-returns-9';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\Class_::class) as $class) {
            $parent = $class->extends?->toString();
            $isState = $parent !== null && ParsedFile::matchesType($parent, StateEffectScan::PARTICIPANT);
            $isBehaviour = $parent !== null && ParsedFile::matchesType($parent, Behaviour::class);
            $isListener = str_contains((string) $class->namespacedName?->toString(), self::LISTENERS);

            foreach ($class->getMethods() as $method) {
                if (self::isJudged($method, $isState, $isListener)) {
                    array_push($results, ...self::faultsOf($method, $isBehaviour));
                }
            }
        }

        return $results;
    }

    private static function isJudged(Stmt\ClassMethod $method, bool $isState, bool $isListener): bool
    {
        $name = $method->name->toString();

        if ($isState) {
            return $method->isPublic() && self::regexMatch('/^on[A-Z]/', $name) === 1;
        }

        return $isListener && $name === 'handle';
    }

    /**
     * @return list<string>
     */
    private static function faultsOf(Stmt\ClassMethod $method, bool $isBehaviour): array
    {
        $name = $method->name->toString();
        $faults = [];

        if ($method->returnType !== null && self::namesArray($method->returnType)) {
            $faults[] = "{$method->getStartLine()} {$name} declares an array";
        }

        if ($method->returnType !== null && self::namesBuiltin($method->returnType, 'iterable')) {
            $faults[] = "{$method->getStartLine()} {$name} declares an iterable, not a Generator";
        }

        foreach (self::selfNodes($method->stmts ?? []) as $node) {
            if ($node instanceof Expr\YieldFrom) {
                $faults[] = "{$node->getStartLine()} {$name} yields from elsewhere: yield each answer here";
            }
        }

        if (self::isOnlyDelegating($method)) {
            $faults[] = "{$method->getStartLine()} {$name} only delegates, as every state does: remove it";
        }

        if (self::yieldsOnceAlways($method)) {
            $faults[] = "{$method->getStartLine()} {$name} always yields its one answer: return it";
        }

        foreach (self::selfNodes($method->stmts ?? []) as $node) {
            $given = match (true) {
                $node instanceof Stmt\Return_ => $node->expr,
                $node instanceof Expr\Yield_ => $node->value,
                default => null,
            };

            if ($given instanceof Expr\Array_) {
                $faults[] = "{$node->getStartLine()} {$name} gives an array";
            }

            if ($isBehaviour && $given instanceof Expr\New_ && $given->class instanceof Node\Name
                && ParsedFile::extendsType($given->class->toString(), AgentState::class)) {
                $faults[] = "{$node->getStartLine()} {$name} ".self::BEHAVIOUR_PUSH;
            }

            if ($given instanceof Scalar || self::isBoolean($given)) {
                $faults[] = "{$node->getStartLine()} {$name} gives a plain value";
            }
        }

        return $faults;
    }

    private static function namesArray(Node $type): bool
    {
        return self::namesBuiltin($type, 'array');
    }

    private static function namesBuiltin(Node $type, string $builtin): bool
    {
        return match (true) {
            $type instanceof Node\Identifier => strtolower($type->toString()) === $builtin,
            $type instanceof Node\UnionType, $type instanceof Node\IntersectionType => array_any(
                $type->types,
                fn (Node $member) => self::namesBuiltin($member, $builtin),
            ),
            $type instanceof Node\NullableType => self::namesBuiltin($type->type, $builtin),
            default => false,
        };
    }

    /**
     * Whether the method's whole body returns Decision::delegate(), the answer AgentState gives every hook already.
     */
    private static function isOnlyDelegating(Stmt\ClassMethod $method): bool
    {
        $statements = $method->stmts ?? [];
        $reply = count($statements) === 1 && $statements[0] instanceof Stmt\Return_ ? $statements[0]->expr : null;

        return $reply instanceof Expr\StaticCall
            && $reply->class instanceof Node\Name
            && $reply->class->getLast() === 'StateReplyDecision'
            && $reply->name instanceof Node\Identifier
            && $reply->name->toString() === 'delegate';
    }

    /**
     * Whether the method yields exactly once, from a statement of its own body that always runs and with no return
     * before it: one answer, which is returned, not yielded.
     */
    private static function yieldsOnceAlways(Stmt\ClassMethod $method): bool
    {
        $methodNodes = self::selfNodes($method->stmts ?? []);
        $yields = array_filter($methodNodes, fn (Node $node) => $node instanceof Expr\Yield_ || $node instanceof Expr\YieldFrom);
        $topLevel = array_filter(
            $method->stmts ?? [],
            fn (Stmt $statement) => $statement instanceof Stmt\Expression && $statement->expr instanceof Expr\Yield_,
        );

        $returns = array_filter($methodNodes, fn (Node $node) => $node instanceof Stmt\Return_);

        return count($yields) === 1 && count($topLevel) === 1 && $returns === [];
    }

    private static function isBoolean(Node|null $given = null): bool
    {
        return $given instanceof Expr\ConstFetch
            && in_array(strtolower($given->name->toString()), ['true', 'false'], true);
    }

    /**
     * The nodes of the method's own body, leaving out the closures and functions written inside it.
     *
     * @param  array<Node>  $nodes
     * @return list<Node>
     */
    private static function selfNodes(array $nodes): array
    {
        $methodNodes = [];

        foreach ($nodes as $node) {
            if ($node instanceof Expr\Closure || $node instanceof Expr\ArrowFunction || $node instanceof Stmt\Function_) {
                continue;
            }

            $methodNodes[] = $node;

            foreach ($node->getSubNodeNames() as $subName) {
                $sub = $node->{$subName};
                $selfNodes = self::selfNodes(array_values(array_filter(
                    is_array($sub) ? $sub : [$sub],
                    fn (mixed $child) => $child instanceof Node,
                )));
                array_push($methodNodes, ...$selfNodes);
            }
        }

        return $methodNodes;
    }

    // ----------[ Tests ]----------

    /**
     * A state's lifecycle, hook and fact methods and a listener's handle method give nothing, a command or an event
     * returned straight, or several yielded, never an array: read from the syntax tree of each one, its declared type,
     * every return and every yield. The engine checks the values themselves as it reads them.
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
                return [new FixtureCase('no state method or listener gives an array', ['tests/Deprecated/Fixtures/StateReturns/ArrayReplyState.php'], ['20 onEnter declares an array', '22 onEnter gives an array', '25 onSessionStarted declares an iterable, not a Generator', '27 onSessionStarted gives an array', '29 onSessionStarted gives a plain value', '37 onContextCompacted always yields its one answer: return it', '44 onSessionEnded yields from elsewhere: yield each answer here', '47 onToolFinished only delegates, as every state does: remove it']), new FixtureCase('an array type and an array or plain value given are named and a closure is not', ['tests/Deprecated/Fixtures/StateReturns/ArrayReplyState.php'], ['20 onEnter declares an array', '22 onEnter gives an array', '25 onSessionStarted declares an iterable, not a Generator', '27 onSessionStarted gives an array', '29 onSessionStarted gives a plain value', '37 onContextCompacted always yields its one answer: return it', '44 onSessionEnded yields from elsewhere: yield each answer here', '47 onToolFinished only delegates, as every state does: remove it']), new FixtureCase('a behaviour cannot return a state to push', ['tests/Deprecated/Fixtures/StateBehaviours/PushesStateBehaviour.php', 'tests/Deprecated/Fixtures/StateReturns/ArrayReplyState.php'], ['14 onEnter pushes a state from a behavior', '20 onEnter declares an array', '22 onEnter gives an array', '25 onSessionStarted declares an iterable, not a Generator', '27 onSessionStarted gives an array', '29 onSessionStarted gives a plain value', '37 onContextCompacted always yields its one answer: return it', '44 onSessionEnded yields from elsewhere: yield each answer here', '47 onToolFinished only delegates, as every state does: remove it'])];
            }

            private const string FIXTURE = 'tests/Deprecated/Fixtures/StateReturns/ArrayReplyState.php';

            public function test_no_state_method_or_listener_gives_an_array(): void
            {
                $this->assertNoResults($this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]));
            }

            public function test_an_array_type_and_an_array_or_plain_value_given_are_named_and_a_closure_is_not(): void
            {
                $path = base_path(self::FIXTURE);
                $found = ArchitectureTester::findingsByFile(StateReturnScan::class, [$path])[$path];
                $lines = array_map(fn (string $fault) => (int) strtok($fault, ' '), $found);

                $this->assertSame([20, 22, 25, 27, 29, 37, 44, 47], $lines);
            }

            public function test_a_behaviour_cannot_return_a_state_to_push(): void
            {
                $path = base_path('tests/Deprecated/Fixtures/StateBehaviours/PushesStateBehaviour.php');
                $findings = ArchitectureTester::findingsByFile(StateReturnScan::class, [$path]);

                self::assertCount(1, $findings[$path]);
                self::assertStringContainsString(StateReturnScan::BEHAVIOUR_PUSH, $findings[$path][0]);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(StateReturnScan::class, $folders) as $path => $found) {
                    foreach ($found as $fault) {
                        [$line, $what] = explode(' ', $fault, 2);
                        $faults[] = substr($path, strlen(base_path()) + 1).":{$line} {$what}";
                    }
                }

                sort($faults);

                return $faults;
            }
        };
    }
}
