<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every container tag a file gives with ->tag() and every tag it collects with ->tagged(), each spelled as the
 * constant's full name (App\Providers\TypeScriptServiceProvider::PROVIDER_TAG) or the tag's own text.
 *
 * @extends ArchitectureValidator<array{line: int, use: string, tag: string}>
 */
final readonly class ContainerTagScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'container-tags-1';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::find($file->statements, self::isTagCall(...)) as $call) {
            $results[] = self::resultOf($call);
        }

        return $results;
    }

    private static function isTagCall(Node $node): bool
    {
        return $node instanceof MethodCall
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), ['tag', 'tagged'], true);
    }

    /**
     * @return array{line: int, use: string, tag: string}
     */
    private static function resultOf(Node $call): array
    {
        assert($call instanceof MethodCall && $call->name instanceof Identifier);

        $use = $call->name->toString();
        $position = $use === 'tag' ? 1 : 0;
        $argument = $call->args[$position] ?? null;

        return ['line' => $call->getStartLine(), 'use' => $use, 'tag' => self::tagOf($argument)];
    }

    private static function tagOf(mixed $argument): string
    {
        if (! $argument instanceof Arg) {
            return '';
        }

        $value = $argument->value;

        if ($value instanceof String_) {
            return $value->value;
        }

        if ($value instanceof ClassConstFetch && $value->class instanceof Name && $value->name instanceof Identifier) {
            return $value->class->toString().'::'.$value->name->toString();
        }

        return '';
    }
}
