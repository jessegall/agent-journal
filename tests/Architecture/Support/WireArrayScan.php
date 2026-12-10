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
 * Every toArray() call handed straight to a wire target, a JSON response or an MCP tool result, which turns a Data into
 * an array itself.
 *
 * @extends ArchitectureValidator<array{line: int, target: string}>
 */
final readonly class WireArrayScan extends ArchitectureValidator
{
    private const array RESPONSE_CLASSES = [
        'JsonResponse',
        'Illuminate\\Http\\JsonResponse',
        'Symfony\\Component\\HttpFoundation\\JsonResponse',
    ];

    public function key(): string
    {
        return 'wire-arrays-3';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\MethodCall::class) as $call) {
            if (! $call->name instanceof Node\Identifier || $call->name->toString() !== 'toArray' || $call->args !== []) {
                continue;
            }

            $argument = $call->getAttribute('parent');
            $target = $argument instanceof Node\Arg ? self::targetOf($argument->getAttribute('parent')) : null;

            if ($target !== null) {
                $results[] = ['line' => $call->getStartLine(), 'target' => $target];
            }
        }

        return $results;
    }

    /**
     * The wire target the call that takes the argument is, or none.
     */
    private static function targetOf(mixed $receiver): string|null
    {
        if ($receiver instanceof Expr\New_ && $receiver->class instanceof Node\Name
            && in_array($receiver->class->toString(), self::RESPONSE_CLASSES, true)) {
            return 'JsonResponse';
        }

        if ($receiver instanceof Expr\StaticCall && $receiver->class instanceof Node\Name
            && $receiver->class->getLast() === 'ToolResult' && $receiver->name instanceof Node\Identifier
            && $receiver->name->toString() === 'succeeded') {
            return 'ToolResult::succeeded';
        }

        return null;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a hand made array for the wire is caught', ['tests/Fixtures/Architecture/WireArrays/HandsArraysToTheWire.php'], [['line' => 18, 'target' => 'JsonResponse'], ['line' => 23, 'target' => 'ToolResult::succeeded']])];
    }
}
