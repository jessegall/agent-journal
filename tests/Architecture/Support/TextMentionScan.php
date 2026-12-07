<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The texts a file holds that a reader sees: its string literals and its doc comments, read from its syntax tree.
 *
 * @implements FileScan<string>
 */
final readonly class TextMentionScan implements FileScan
{
    public function key(): string
    {
        return 'text-mentions-1';
    }

    /**
     * @return list<string>
     */
    public function resultsIn(ParsedFile $file): array
    {
        $texts = [];

        foreach (new NodeFinder()->find($file->statements, static fn (Node $node) => true) as $node) {
            if ($node instanceof Node\Scalar\String_) {
                $texts[] = $node->value;
            }

            if ($node->getDocComment() instanceof Doc) {
                $texts[] = $node->getDocComment()->getText();
            }
        }

        return array_values(array_unique($texts));
    }
}
