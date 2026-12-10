<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The renders that wrap a bare key in AgentText::of('<key>') with no values: render() takes the key itself.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class WrappedTextKeyScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'wrapped-text-key-1';
    }

    public function collect(ParsedFile $file): array
    {
        $fault = 'a bare key wrapped in AgentText::of(): pass the key to render() itself';
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $isRender = $call->name instanceof Node\Identifier && $call->name->toString() === 'render'
                && ! $call->isFirstClassCallable();
            $text = $isRender ? $call->getArgs()[0]->value ?? null : null;

            if ($text instanceof StaticCall && self::isBareKeyText($text)) {
                $results[] = ['line' => $call->getStartLine(), 'fault' => $fault];
            }
        }

        return $results;
    }

    private static function isBareKeyText(StaticCall $call): bool
    {
        return $call->class instanceof Node\Name
            && $call->class->getLast() === 'AgentText'
            && $call->name instanceof Node\Identifier
            && $call->name->toString() === 'of'
            && count($call->getArgs()) === 1;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a wrapped key is listed and a plain key or a text with values is not', ['tests/Fixtures/WrappedTextKeys', 'tests/Fixtures/WrappedTextKeys/AttentionPrompt.php'], [['line' => 19, 'fault' => 'a bare key wrapped in AgentText::of(): pass the key to render() itself']])];
    }
}
