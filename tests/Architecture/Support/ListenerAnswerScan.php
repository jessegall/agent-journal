<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionResultListener;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The methods of a listener that runs inside the command's transaction which yield or return an answer, while the
 * listener is no TransactionResultListener: only such a listener has its answers run, so the others are dropped.
 *
 * @implements FileScan<string>
 */
final readonly class ListenerAnswerScan implements FileScan
{
    public function key(): string
    {
        return 'listener-answers-1';
    }

    /**
     * @return list<string>
     */
    public function resultsIn(ParsedFile $file): array
    {
        $faults = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Stmt\Class_::class) as $class) {
            if (! self::runsInTransaction($class) || self::answersAreRun($class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if ($method->isPublic() && self::answers($method)) {
                    $faults[] = "{$method->getStartLine()} {$method->name->toString()}";
                }
            }
        }

        return $faults;
    }

    private static function runsInTransaction(Stmt\Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === InCommandTransaction::class) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function answersAreRun(Stmt\Class_ $class): bool
    {
        foreach ($class->implements as $interface) {
            if ($interface->toString() === TransactionResultListener::class) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the method yields, or declares a return other than void and never.
     */
    private static function answers(Stmt\ClassMethod $method): bool
    {
        $yield = new NodeFinder()->findFirst($method->stmts ?? [], self::isYield(...));
        $type = $method->returnType instanceof Node\Identifier ? $method->returnType->toLowerString() : 'answer';
        $declaresAnswer = $method->returnType !== null && ! in_array($type, ['void', 'never'], true);

        return $yield !== null || $declaresAnswer;
    }

    private static function isYield(Node $node): bool
    {
        return $node instanceof Expr\Yield_ || $node instanceof Expr\YieldFrom;
    }
}
