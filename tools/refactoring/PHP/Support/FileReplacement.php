<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * A node of a file and the node that takes its place, with the file it stands in.
 */
final readonly class FileReplacement
{
    public function __construct(
        public TreeFile $file,
        public NodeReplacement $replacement,
    ) {}
}
