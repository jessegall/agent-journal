<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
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
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A method of a model that raises more than one event along one path, such as a create that raises ProjectStorageUpdated
 * and ProjectStorageVolumeNamed: it raises the one event that says what happened, which extends the model's Updated
 * event. A branch that returns counts alone, a raise in a loop counts as many, and a raise on the record a foreach
 * hands each pass is that record's own event. Each fact is "<line> <Model>::<method> <count>"; each finding is
 * "<file>:<line>  <Model>::<method> raises <count> events".
 *
 * @extends CodeValidator<string>
 */
final readonly class SingleEventValidator extends CodeValidator
{
    /**
     * The method a model raises its events with.
     */
    private const string RAISE = 'raise';

    /**
     * The count a raise inside a loop stands for: as many events as the loop has passes.
     */
    private const int LOOP_PASSES = 2;

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'single-events:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (ModelClassReader::in($file) as $model) {
            array_push($facts, ...self::factsOf($model));
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $findings = [];

        foreach ($facts as $path => $fileFacts) {
            $relative = substr($path, strlen(base_path()) + 1);

            foreach ($fileFacts as $fact) {
                [$line, $method, $count] = explode("\t", $fact);

                $findings[] = "{$relative}:{$line}\t{$method} raises {$count} events";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A model\'s create or change raises one event: raise only the event that says what happened, which extends '
            .'the model\'s Updated event, so a listener of every change still hears it (owner 88776).';
    }

    /**
     * The facts of the model's methods that raise more than one event along one path.
     *
     * @return list<string>
     */
    private static function factsOf(Class_ $model): array
    {
        $name = $model->name?->toString() ?? 'class';
        $facts = [];

        foreach ($model->getMethods() as $method) {
            $count = self::mostRaisesIn($method->stmts ?? [], []);

            if ($count > 1) {
                $facts[] = self::factOf($method, $name, $count);
            }
        }

        return $facts;
    }

    /**
     * The fact of one method that raises too many events.
     */
    private static function factOf(ClassMethod $method, string $model, int $count): string
    {
        return "{$method->getStartLine()}\t{$model}::{$method->name->toString()}\t{$count}";
    }

    /**
     * The most events the statements raise along any one path, from the first statement on.
     *
     * @param  array<Stmt>  $statements
     * @param  list<string>  $otherRecords  the variables that hold another record each pass, whose raises are not counted
     * @return int
     */
    private static function mostRaisesIn(array $statements, array $otherRecords): int
    {
        $statement = array_shift($statements);

        if ($statement === null) {
            return 0;
        }

        $rest = self::mostRaisesIn($statements, $otherRecords);

        return match (true) {
            $statement instanceof If_ => self::mostRaisesOfBranches(self::branchesOf($statement), $rest, $otherRecords),
            $statement instanceof Switch_ => self::mostRaisesOfSwitch($statement, $rest, $otherRecords),
            $statement instanceof TryCatch => self::mostRaisesOfTry($statement, $rest, $otherRecords),
            self::isLoop($statement) => self::mostRaisesOfLoop($statement, $rest, $otherRecords),
            self::ends($statement) => self::raisesIn($statement, $otherRecords),
            default => self::raisesIn($statement, $otherRecords) + $rest,
        };
    }

    /**
     * The statements of each way through the if, an empty one when it has no else.
     *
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
     * @param  list<string>  $otherRecords
     * @return int
     */
    private static function mostRaisesOfBranches(array $branches, int $rest, array $otherRecords): int
    {
        $most = 0;

        foreach ($branches as $branch) {
            $after = self::endsMethod($branch) ? 0 : $rest;
            $most = max($most, self::mostRaisesIn($branch, $otherRecords) + $after);
        }

        return $most;
    }

    /**
     * The most events along one case of the switch and what follows it.
     *
     * @param  list<string>  $otherRecords
     */
    private static function mostRaisesOfSwitch(Switch_ $switch, int $rest, array $otherRecords): int
    {
        $branches = [];

        foreach ($switch->cases as $case) {
            $branches[] = $case->stmts;
        }

        return self::mostRaisesOfBranches($branches, $rest, $otherRecords);
    }

    /**
     * The most events along the try or one of its catches, then the finally and what follows.
     *
     * @param  list<string>  $otherRecords
     */
    private static function mostRaisesOfTry(TryCatch $try, int $rest, array $otherRecords): int
    {
        $branches = [$try->stmts];

        foreach ($try->catches as $catch) {
            $branches[] = $catch->stmts;
        }

        $finally = self::mostRaisesIn($try->finally->stmts ?? [], $otherRecords);

        return self::mostRaisesOfBranches($branches, $rest + $finally, $otherRecords);
    }

    /**
     * The events of a loop and what follows it: a loop that ends the method is one pass at most, any other raises its
     * events each pass, and a foreach's record raises its own.
     *
     * @param  list<string>  $otherRecords
     */
    private static function mostRaisesOfLoop(For_|Foreach_|While_|Do_ $loop, int $rest, array $otherRecords): int
    {
        $passRecords = [...$otherRecords, ...self::passRecordOf($loop)];

        if (self::endsMethod($loop->stmts)) {
            return self::mostRaisesOfBranches([$loop->stmts, []], $rest, $passRecords);
        }

        return self::mostRaisesIn($loop->stmts, $passRecords) * self::LOOP_PASSES + $rest;
    }

    /**
     * The variable a foreach hands each pass's record in; none for another loop.
     *
     * @return list<string>
     */
    private static function passRecordOf(For_|Foreach_|While_|Do_ $loop): array
    {
        $isNamedValue = $loop instanceof Foreach_ && $loop->valueVar instanceof Variable && is_string(
            $loop->valueVar->name,
        );

        return $isNamedValue ? [$loop->valueVar->name] : [];
    }

    /**
     * Whether the statement is a loop.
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
        return $statement instanceof Return_ || ($statement instanceof Expression && $statement->expr instanceof Throw_);
    }

    /**
     * The raise calls written anywhere in the node, but for those on another record.
     *
     * @param  list<string>  $otherRecords
     */
    private static function raisesIn(Node $node, array $otherRecords): int
    {
        $count = 0;

        foreach (NodeIndex::findInstanceOf($node, MethodCall::class) as $call) {
            if (self::isRaise($call) && ! self::isOnRecordOf($call, $otherRecords)) {
                $count++;
            }
        }

        return $count;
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
     * @param  list<string>  $otherRecords
     */
    private static function isOnRecordOf(MethodCall $call, array $otherRecords): bool
    {
        return $call->var instanceof Variable && in_array($call->var->name, $otherRecords, true);
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a change that raises two events, or one per pass of a loop, is found; one event per path, a loop '
                            .'that returns and a raise on each passed record are not',
                        [
                            'tests/Fixtures/SingleEvents',
                        ],
                        [
                            "tests/Fixtures/SingleEvents/Lamp.php:28\tLamp::light raises 2 events",
                            "tests/Fixtures/SingleEvents/Lamp.php:60\tLamp::lightUp raises 2 events",
                            "tests/Fixtures/SingleEvents/Lamp.php:74\tLamp::lightBulbs raises 2 events",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
