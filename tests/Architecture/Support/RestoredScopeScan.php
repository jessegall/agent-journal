<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The places that set a scope on another object and undo it by hand: a statement calls a method on an object, and the
 * finally of the try right after it calls that same object again, such as $actors->set(...) then $actors->clear().
 * The object's own within(value, work) is where that belongs; work on the method's own $this is its holder's own.
 *
 * @extends ArchitectureValidator<array{line: int, receiver: string}>
 */
final readonly class RestoredScopeScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'restored-scope-1';
    }

    public function collect(ParsedFile $file): array
    {
        $printer = new Standard();
        $found = [];

        foreach (NodeIndex::find($file->statements, fn (Node $node) => self::holdsStatements($node)) as $holder) {
            $statements = $holder instanceof Stmt\TryCatch ? $holder->stmts : ($holder->stmts ?? []);

            foreach ($statements as $index => $statement) {
                if (! $statement instanceof Stmt\TryCatch || $statement->finally === null) {
                    continue;
                }

                $undone = self::receiversIn($statement->finally->stmts, $printer);
                $set = self::receiversIn(array_slice($statements, 0, $index), $printer);

                foreach (array_intersect($undone, $set) as $receiver) {
                    $found[] = ['line' => $statement->getStartLine(), 'receiver' => $receiver];
                }
            }
        }

        return $found;
    }

    private static function holdsStatements(Node $node): bool
    {
        return $node instanceof Stmt\ClassMethod || $node instanceof Stmt\Function_ || $node instanceof Expr\Closure
            || $node instanceof Stmt\If_ || $node instanceof Stmt\Else_ || $node instanceof Stmt\ElseIf_
            || $node instanceof Stmt\Foreach_ || $node instanceof Stmt\For_ || $node instanceof Stmt\While_
            || $node instanceof Stmt\TryCatch || $node instanceof Stmt\Case_;
    }

    /**
     * The objects, other than $this, that the statements call a method on directly, each written as the code writes it.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private static function receiversIn(array $statements, Standard $printer): array
    {
        $receivers = [];

        foreach ($statements as $statement) {
            if (! $statement instanceof Stmt\Expression) {
                continue;
            }

            $call = $statement->expr instanceof Expr\Assign ? $statement->expr->expr : $statement->expr;

            if ($call instanceof Expr\MethodCall && ! self::isThis($call->var)) {
                $receivers[] = $printer->prettyPrintExpr($call->var);
            }
        }

        return array_values(array_unique($receivers));
    }

    private static function isThis(Expr $receiver): bool
    {
        return $receiver instanceof Expr\Variable && $receiver->name === 'this';
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a holder set and restored by hand is found', ['tests/Fixtures/Scopes/RestoresByHand.php', 'tests/Fixtures/Scopes'], [['line' => 25, 'receiver' => '$this->actors']])];
    }
}
