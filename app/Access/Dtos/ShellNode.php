<?php

declare(strict_types=1);

namespace App\Access\Dtos;

use App\Http\Dtos\Redirect;
use App\Processes\Dtos\Word;
use App\Processes\Grammar\Dtos\SourceRange;
use App\Shell\Enums\NodeType;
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
