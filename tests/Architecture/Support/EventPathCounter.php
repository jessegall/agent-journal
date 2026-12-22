<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Switch_;
use PhpParser\Node\Stmt\TryCatch;
use PhpParser\Node\Stmt\While_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Counts the events a model's methods raise along any one path, also through the other methods they call on the same
 * record.
 */
final class EventPathCounter
{
    /**
     * The method a model raises its events with.
     */
    private const string RAISE = 'raise';

    /**
     * The count a raise inside a loop stands for: as many events as the loop has passes.
     */
    private const int LOOP_PASSES = 2;

    /**
     * The variables that hold the record itself.
     *
     * @var list<string>
     */
    private readonly array $modelVariables;

    /**
     * The most events of each method counted so far, by the method's name; a method that calls itself adds none.
     *
     * @var array<string, int>
     */
    private array $counts = [];

    public function __construct(private readonly Class_ $model)
    {
        $this->modelVariables = self::modelVariablesOf($model);
    }

    /**
     * The most events the method raises along any one path.
     */
    public function mostRaisesOf(ClassMethod $method): int
    {
        $name = $method->name->toLowerString();

        if (! isset($this->counts[$name])) {
            $this->counts[$name] = 0;
            $this->counts[$name] = $this->mostRaisesIn($method->stmts ?? [], []);
        }

        return $this->counts[$name];
    }

    /**
     * The most events the statements raise along any one path, from the first statement on.
     *
     * @param  array<Stmt>  $statements
     * @param  list<string>  $foreignRecords  the variables that hold another record each pass, whose raises are not counted
     * @return int
     */
    private function mostRaisesIn(array $statements, array $foreignRecords): int
    {
        $statement = array_shift($statements);

        if ($statement === null) {
            return 0;
        }

        $rest = $this->mostRaisesIn($statements, $foreignRecords);

        return match (true) {
            $statement instanceof If_ => $this->mostRaisesOfBranches(
                self::branchesOf($statement),
                $rest,
                $foreignRecords,
            ),
            $statement instanceof Switch_ => $this->mostRaisesOfSwitch($statement, $rest, $foreignRecords),
            $statement instanceof TryCatch => $this->mostRaisesOfTry($statement, $rest, $foreignRecords),
            self::isLoop($statement) => $this->mostRaisesOfLoop($statement, $rest, $foreignRecords),
            self::ends($statement) => $this->raisesIn($statement, $foreignRecords),
            default => $this->raisesIn($statement, $foreignRecords) + $rest,
        };
    }

    /**
     * The statements of each way through the if, an empty one when it has no else.
     *
     * @param  If_  $if
     * @return list<array<Stmt>>
     */
    private static function branchesOf(If_ $if): array
    {
        $branches = [$if->stmts];

        foreach ($if->elseifs as $elseIf) {
            $branches[] = $elseIf->stmts;
        }

        $branches[] = $if->else->stmts ?? [];

        return $branches;
    }

    /**
     * The most events along one of the branches and what follows it, unless the branch ends the method.
     *
     * @param  list<array<Stmt>>  $branches
     * @param  int  $rest
     * @param  list<string>  $foreignRecords
     * @return int
     */
    private function mostRaisesOfBranches(array $branches, int $rest, array $foreignRecords): int
    {
        $most = 0;

        foreach ($branches as $branch) {
            $after = self::endsMethod($branch) ? 0 : $rest;
            $most = max($most, $this->mostRaisesIn($branch, $foreignRecords) + $after);
        }

        return $most;
    }

    /**
     * The most events along one case of the switch and what follows it.
     *
     * @param  Switch_  $switch
     * @param  int  $rest
     * @param  list<string>  $foreignRecords
     * @return int
     */
    private function mostRaisesOfSwitch(Switch_ $switch, int $rest, array $foreignRecords): int
    {
        $branches = [];

        foreach ($switch->cases as $case) {
            $branches[] = $case->stmts;
        }

        return $this->mostRaisesOfBranches($branches, $rest, $foreignRecords);
    }

    /**
     * The most events along the try or one of its catches, then the finally and what follows.
     *
     * @param  TryCatch  $try
     * @param  int  $rest
     * @param  list<string>  $foreignRecords
     * @return int
     */
    private function mostRaisesOfTry(TryCatch $try, int $rest, array $foreignRecords): int
    {
        $branches = [$try->stmts];

        foreach ($try->catches as $catch) {
            $branches[] = $catch->stmts;
        }

        $finally = $this->mostRaisesIn($try->finally->stmts ?? [], $foreignRecords);

        return $this->mostRaisesOfBranches($branches, $rest + $finally, $foreignRecords);
    }

    /**
     * The events of a loop and what follows it: a loop that ends the method is one pass at most, any other raises its
     * events each pass, and a foreach's record raises its own. A loop that only calls other methods counts as one pass, as
     * it may go over an Option.
     *
     * @param  For_|Foreach_|While_|Do_  $loop
     * @param  int  $rest
     * @param  list<string>  $foreignRecords
     * @return int
     */
    private function mostRaisesOfLoop(For_|Foreach_|While_|Do_ $loop, int $rest, array $foreignRecords): int
    {
        $passRecords = [...$foreignRecords, ...self::passRecordOf($loop)];

        if (self::endsMethod($loop->stmts)) {
            return $this->mostRaisesOfBranches([$loop->stmts, []], $rest, $passRecords);
        }

        $passes = self::holdsRaise($loop) ? self::LOOP_PASSES : 1;

        return $this->mostRaisesIn($loop->stmts, $passRecords) * $passes + $rest;
    }

    /**
     * The variable a foreach hands each pass's record in; none for another loop.
     *
     * @param  For_|Foreach_|While_|Do_  $loop
     * @return list<string>
     */
    private static function passRecordOf(For_|Foreach_|While_|Do_ $loop): array
    {
        $isNamedValue = $loop instanceof Foreach_ && $loop->valueVar instanceof Variable && is_string(
            $loop->valueVar->name,
        );

        if ($isNamedValue) {
            return [$loop->valueVar->name];
        }

        return [];
    }

    /**
     * Whether the statement is a loop.
     *
     * @param  Stmt  $statement
     * @return bool
     *
     * @phpstan-assert-if-true For_|Foreach_|While_|Do_ $statement
     */
    private static function isLoop(Stmt $statement): bool
    {
        return $statement instanceof For_
            || $statement instanceof Foreach_
            || $statement instanceof While_
            || $statement instanceof Do_;
    }

    /**
     * Whether the statements end the method at their last one.
     *
     * @param  array<Stmt>  $statements
     * @return bool
     */
    private static function endsMethod(array $statements): bool
    {
        $last = $statements === [] ? null : $statements[array_key_last($statements)];

        return $last !== null && self::ends($last);
    }

    /**
     * Whether the statement ends the method: a return or a throw.
     */
    private static function ends(Stmt $statement): bool
    {
        return $statement instanceof Return_
            || ($statement instanceof Expression && $statement->expr instanceof Throw_);
    }

    /**
     * The events raised by the calls written anywhere in the node, but for those on another record; of a match only the arm
     * that raises most.
     *
     * @param  Node  $node
     * @param  list<string>  $foreignRecords
     * @return int
     */
    private function raisesIn(Node $node, array $foreignRecords): int
    {
        if ($node instanceof Match_) {
            $arms = array_map(fn (MatchArm $arm): int => $this->raisesIn($arm->body, $foreignRecords), $node->arms);

            return $this->raisesIn($node->cond, $foreignRecords) + max([0, ...$arms]);
        }

        $count = $node instanceof MethodCall && ! self::isOnRecordOf($node, $foreignRecords) ? $this->raisesOf($node) : 0;

        foreach (self::childrenOf($node) as $child) {
            $count += $this->raisesIn($child, $foreignRecords);
        }

        return $count;
    }

    /**
     * The nodes written directly in the node.
     *
     * @param  Node  $node
     * @return list<Node>
     */
    private static function childrenOf(Node $node): array
    {
        $children = [];

        foreach ($node->getSubNodeNames() as $name) {
            $value = $node->{$name};

            array_push($children, ...(is_array($value) ? $value : [$value]));
        }

        return array_values(array_filter($children, static fn (mixed $child): bool => $child instanceof Node));
    }

    /**
     * Whether the loop itself raises an event.
     */
    private static function holdsRaise(Node $loop): bool
    {
        return array_any(NodeIndex::findInstanceOf($loop, MethodCall::class), self::isRaise(...));
    }

    /**
     * The events the call raises: one for a raise, those of the method for another method of the same record.
     */
    private function raisesOf(MethodCall $call): int
    {
        if (self::isRaise($call)) {
            return 1;
        }

        $method = $this->isOnSameRecord($call) && $call->name instanceof Identifier
            ? $this->model->getMethod($call->name->toString())
            : null;

        if ($method === null) {
            return 0;
        }

        return $this->mostRaisesOf($method);
    }

    /**
     * Whether the call is made on the record itself: on $this, or on the variable that holds the new record a constructor
     * makes.
     */
    private function isOnSameRecord(MethodCall $call): bool
    {
        return $call->var instanceof Variable
            && is_string($call->var->name)
            && in_array($call->var->name, $this->modelVariables, true);
    }

    /**
     * The variables that hold the record itself in the model's methods: $this, and each one given a new self.
     *
     * @param  Class_  $model
     * @return list<string>
     */
    private static function modelVariablesOf(Class_ $model): array
    {
        $names = ['this'];

        foreach (NodeIndex::findInstanceOf($model, Assign::class) as $assignment) {
            $isNewSelf = $assignment->expr instanceof New_
                && $assignment->expr->class instanceof Name
                && in_array($assignment->expr->class->toString(), ['self', 'static'], true);

            if ($isNewSelf && $assignment->var instanceof Variable && is_string($assignment->var->name)) {
                $names[] = $assignment->var->name;
            }
        }

        return $names;
    }

    /**
     * Whether the call raises an event.
     */
    private static function isRaise(MethodCall $call): bool
    {
        return $call->name instanceof Identifier && $call->name->toString() === self::RAISE;
    }

    /**
     * Whether the call is made on one of the variables that hold another record.
     *
     * @param  MethodCall  $call
     * @param  list<string>  $foreignRecords
     * @return bool
     */
    private static function isOnRecordOf(MethodCall $call, array $foreignRecords): bool
    {
        return $call->var instanceof Variable && in_array($call->var->name, $foreignRecords, true);
    }
}
