<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The method and static calls of a file, each with its line, the method name and, for a static call or a call on a
 * named class, the class it names.
 *
 * @extends ArchitectureValidator<array{line: int, method: string, class: string|null}>
 */
final readonly class CallScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'calls-1';
    }

    public function collect(ParsedFile $file): array
    {
        return self::of($file);
    }

    /**
     * @return list<array{line: int, method: string, class: string|null}>
     */
    public static function of(ParsedFile $file): array
    {
        $calls = [];

        /**
         * @var list<Expr\MethodCall|Expr\StaticCall|Expr\NullsafeMethodCall> $found
         */
        $found = NodeIndex::find(
            $file->statements,
            fn (
                Node $node,
            ) => $node instanceof Expr\MethodCall
                || $node instanceof Expr\StaticCall
                || $node instanceof Expr\NullsafeMethodCall,
        );

        foreach ($found as $call) {
            if (! $call->name instanceof Node\Identifier) {
                continue;
            }

            $class = $call instanceof Expr\StaticCall
                && $call->class instanceof Node\Name
                ? $call->class->toString()
                : null;
            $calls[] = ['line' => $call->getStartLine(), 'method' => $call->name->toString(), 'class' => $class];
        }

        return $calls;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a direct dispatch in a checked folder is named', ['tests/Fixtures/Bus/Bypass/DispatchesDirectly.php', 'tests/Fixtures/Bus/Bypass'], [['line' => 14, 'method' => 'dispatchSync', 'class' => 'Illuminate\Support\Facades\Bus'], ['line' => 14, 'method' => 'transaction', 'class' => null], ['line' => 15, 'method' => 'statement', 'class' => null]]), new FixtureCase('a raw transaction and its sql are found (1)', ['tests/Fixtures/Bus/Bypass/OpensTransaction.php', 'tests/Fixtures/Bus/Bypass/SetsTransactionLimit.php', 'tests/Fixtures/Bus/Bypass'], [['line' => 14, 'method' => 'transaction', 'class' => null], ['line' => 15, 'method' => 'statement', 'class' => null], ['line' => 14, 'method' => 'dispatchSync', 'class' => 'Illuminate\Support\Facades\Bus']])];
    }
}
