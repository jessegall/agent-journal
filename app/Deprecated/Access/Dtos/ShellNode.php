<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Shell\Enums\NodeType;
use Spatie\LaravelData\Dto;

/**
 * One node of a shell syntax tree: its id within the tree, what it is, where it sits in the source, its parent and its
 * children in order. The root has no parent and says so with isRoot; a simple command keeps its words and redirects.
 *
 * @deprecated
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
