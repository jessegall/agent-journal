<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/** @extends ArchitectureValidator<int> */
final readonly class InboxOwnershipScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'inbox-ownership-2';
    }

    public function collect(ParsedFile $file): array
    {
        $nodes = NodeIndex::find($file->statements, self::namesOwnership(...));
        $lines = array_map(fn (Node $node) => $node->getStartLine(), $nodes);

        return array_values(array_unique($lines));
    }

    private static function namesOwnership(Node $node): bool
    {
        $name = match (true) {
            $node instanceof Name => $node->getLast(),
            $node instanceof Identifier => $node->name,
            $node instanceof String_ => $node->value,
            $node instanceof Variable && is_string($node->name) => $node->name,
            default => '',
        };

        $words = self::regexReplace('/(?<=[a-z])(?=[A-Z])/', ' ', $name);

        return self::regexMatch('/(?:^|[^a-z])(?:personal|default|owner|agent|user)(?:$|[^a-z])/i', $words) === 1;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('actor specific names are found and the label passes', ['tests/Fixtures/InboxOwnership/InboxName.php'], [9, 11])];
    }
}
