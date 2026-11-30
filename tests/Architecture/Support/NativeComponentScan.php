<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Http\Components\Native\LayoutNativeData;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * Every component() a chain started at LayoutNativeData::build() names, with its line and the literal name; a name
 * that is not a string literal comes back as null.
 *
 * @implements FileScan<array{line: int, name: string|null}>
 */
final readonly class NativeComponentScan implements FileScan
{
    public function key(): string
    {
        return 'native-components-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $results = [];

        /** @var list<MethodCall> $calls */
        $calls = new NodeFinder()->find(
            $file->statements,
            fn (Node $node) => $node instanceof MethodCall
                && $node->name instanceof Node\Identifier
                && $node->name->toString() === 'component'
                && self::startsAtNativeBuild($node),
        );

        foreach ($calls as $call) {
            $name = $call->getArgs()[0]->value ?? null;
            $results[] = ['line' => $call->getStartLine(), 'name' => $name instanceof String_ ? $name->value : null];
        }

        return $results;
    }

    private static function startsAtNativeBuild(MethodCall $call): bool
    {
        $receiver = $call->var;

        while ($receiver instanceof MethodCall) {
            $receiver = $receiver->var;
        }

        return $receiver instanceof StaticCall
            && $receiver->class instanceof Node\Name
            && $receiver->class->toString() === LayoutNativeData::class
            && $receiver->name instanceof Node\Identifier
            && $receiver->name->toString() === 'build';
    }
}
