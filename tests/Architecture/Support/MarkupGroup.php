<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Pieces of Vue templates that are the same part, or the same part in another style.
 */
final readonly class MarkupGroup
{
    /**
     * The pieces, in the order of their files and lines.
     *
     * @var non-empty-list<MarkupPiece>
     */
    public array $pieces;

    /**
     * @param  non-empty-list<MarkupPiece>  $pieces
     * @param  MarkupLikeness  $likeness
     */
    public function __construct(array $pieces, public MarkupLikeness $likeness)
    {
        usort($pieces, static fn (MarkupPiece $one, MarkupPiece $other): int => [
            $one->path,
            $one->start(),
        ] <=> [
            $other->path,
            $other->start(),
        ]);

        $this->pieces = $pieces;
    }

    /**
     * The elements of the smallest piece, without what it hands to its components.
     */
    public function size(): int
    {
        return min(array_map(static fn (MarkupPiece $piece): int => count($piece->outline()), $this->pieces));
    }

    /**
     * The order of two groups: the largest pieces first, then the likest, then the most places.
     */
    public static function compare(self $one, self $other): int
    {
        $first = [
            -$one->size(),
            $one->likeness->rank(),
            -count($one->pieces),
            $one->pieces[0]->location(),
        ];

        $second = [
            -$other->size(),
            $other->likeness->rank(),
            -count($other->pieces),
            $other->pieces[0]->location(),
        ];

        return $first <=> $second;
    }

    /**
     * The first piece's own element as its tag and its classes, such as div.flex.gap-2.
     */
    public function root(): string
    {
        $element = $this->pieces[0]->elements[0];

        return implode('.', [$element['tag'], ...$element['classes']]);
    }
}
