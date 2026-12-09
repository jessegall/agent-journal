<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every name a file's code writes, each with its line: class, method, property, constant and variable names, and the
 * short name of every class it refers to.
 *
 * @extends ArchitectureValidator<array{line: int, name: string}>
 */
final readonly class IdentifierScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'identifiers-1';
    }

    public function collect(ParsedFile $file): array
    {
        $names = [];

        foreach (NodeIndex::find($file->statements, self::isNamed(...)) as $node) {
            $name = self::nameOf($node);
            $key = "{$node->getStartLine()}:{$name}";

            if ($name !== '' && ! isset($names[$key])) {
                $names[$key] = ['line' => $node->getStartLine(), 'name' => $name];
            }
        }

        return array_values($names);
    }

    private static function isNamed(Node $node): bool
    {
        return $node instanceof Identifier || $node instanceof Name || $node instanceof Variable;
    }

    private static function nameOf(Node $node): string
    {
        return match (true) {
            $node instanceof Identifier => $node->toString(),
            $node instanceof Name => $node->getLast(),
            $node instanceof Variable => is_string($node->name) ? $node->name : '',
            default => '',
        };
    }
}
