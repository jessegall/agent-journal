<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Records\Contracts\ReadableModel;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<int> */
final readonly class InboxOwnershipScan implements FileScan
{
    public function key(): string
    {
        return 'inbox-ownership-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $nodes = new NodeFinder()->find($file->statements, self::namesOwnership(...));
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

        // A method every readable model must name so is the contract's word, not the inbox's.
        if (in_array($name, get_class_methods(ReadableModel::class), true)) {
            return false;
        }

        $words = preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', $name) ?? $name;

        return preg_match('/(?:^|[^a-z])(?:personal|default|owner|agent|user)(?:$|[^a-z])/i', $words) === 1;
    }
}
