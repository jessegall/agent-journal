<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Finds a value typed a *Status enum and named state, as a property, a parameter or a property of a constructor: the
 * file is its finding.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class StatusNamedStateScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'status-named-state-1';
    }

    public function collect(ParsedFile $file): array
    {
        return self::namesStatusState($file) ? [$file->path] : [];
    }

    private static function namesStatusState(ParsedFile $file): bool
    {
        $properties = NodeIndex::find($file->statements, fn (Node $node) => $node instanceof Node\Stmt\Property
            && self::isStatus($node->type)
            && array_any($node->props, fn (Node\PropertyItem $item) => $item->name->toString() === 'state'));
        $parameters = NodeIndex::find($file->statements, fn (Node $node) => $node instanceof Node\Param
            && $node->var instanceof Node\Expr\Variable
            && $node->var->name === 'state'
            && self::isStatus($node->type));

        return $properties !== [] || $parameters !== [];
    }

    private static function isStatus(Node|null $type = null): bool
    {
        return match (true) {
            $type instanceof Node\NullableType => self::isStatus($type->type),
            $type instanceof Node\UnionType => array_any($type->types, self::isStatus(...)),
            $type instanceof Node\Name => str_ends_with($type->getLast(), 'Status'),
            default => false,
        };
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('no status is named state', ['tests/Fixtures/Architecture/Statuses'], ['tests/Fixtures/Architecture/Statuses/StatusNamedState.php']), new FixtureCase('a status named state is caught', ['tests/Fixtures/Architecture/Statuses/StatusNamedState.php', 'tests/Fixtures/Architecture/Statuses'], ['tests/Fixtures/Architecture/Statuses/StatusNamedState.php'])];
    }
}
