<?php

declare(strict_types=1);

namespace App\Access\Data;

use App\CommandRules\Enums\NodeType;
use App\Http\Data\Redirect;
use App\Processes\Data\Word;
use App\Processes\Grammar\Data\SourceRange;
use Spatie\LaravelData\Dto;

/**
 * One node of a shell syntax tree: its id within the tree, what it is, where it sits in the source, its parent and its
 * children in order. The root has no parent and says so with isRoot; a simple command keeps its words and redirects.
 */
final class ShellNode extends Dto
{
    /**
     * @param  list<int>  $children
     * @param  list<Word>  $words
     * @param  list<Redirect>  $redirects
     */
    public function __construct(
        public readonly int $id,
        public readonly NodeType $type,
        public readonly SourceRange $range,
        public readonly bool $isRoot,
        public readonly int $parent,
        public readonly array $children = [],
        public readonly array $words = [],
        public readonly array $redirects = [],
    ) {}
}
