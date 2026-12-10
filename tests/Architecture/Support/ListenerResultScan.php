<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionResultListener;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The methods of a listener that runs inside the command's transaction which yield or return an result, while the
 * listener is no TransactionResultListener: only such a listener has its results run, so the others are dropped.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ListenerResultScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'listener-results-1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\Class_::class) as $class) {
            if (! self::runsInTransaction($class) || self::isResultListener($class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if ($method->isPublic() && self::givesResult($method)) {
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

    private static function isResultListener(Stmt\Class_ $class): bool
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
    private static function givesResult(Stmt\ClassMethod $method): bool
    {
        $yield = NodeIndex::findFirst($method->stmts ?? [], self::isYield(...));
        $type = $method->returnType instanceof Node\Identifier ? $method->returnType->toLowerString() : 'result';
        $declaresResult = $method->returnType !== null && ! in_array($type, ['void', 'never'], true);

        return $yield !== null || $declaresResult;
    }

    private static function isYield(Node $node): bool
    {
        return $node instanceof Expr\Yield_ || $node instanceof Expr\YieldFrom;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a result a listener drops is found and one it runs is not', ['tests/Fixtures/ListenerResults'], ['18 handle', '23 handleOther']), new FixtureCase('no listener drops its results', ['tests/Fixtures/ListenerResults'], ['18 handle', '23 handleOther'])];
    }
}
