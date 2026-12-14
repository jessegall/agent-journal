<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * A piece read by what its classes set instead of by their values, so one part in two styles reads the same. A component that
 * is only a frame around its slot reads as the element it draws.
 *
 * @phpstan-import-type PieceElement from MarkupPiece
 */
final readonly class StyledPiece
{
    /**
     * The elements another part's content comes in.
     */
    private const array OUTLETS = [
        'slot',
        'component',
    ];

    /**
     * @param  MarkupPiece  $piece
     * @param  list<PieceElement>  $elements
     * @param  list<list<string>>  $settings  what the classes of each element set
     */
    private function __construct(
        public MarkupPiece $piece,
        private array $elements,
        public array $settings,
    ) {}

    /**
     * @param  MarkupPiece  $piece
     * @param  array<string, PieceElement>  $frames  the element each frame component draws, by its name
     * @return self
     */
    public static function of(MarkupPiece $piece, array $frames): self
    {
        $elements = [];
        $settings = [];

        foreach ($piece->elements as $element) {
            $frame = $frames[$element['tag']] ?? null;

            $classes = [
                ...$frame['classes'] ?? [],
                ...$element['classes'],
            ];

            $elements[] = [
                ...$element,
                'tag' => $frame['tag'] ?? $element['tag'],
            ];

            $settings[] = array_map(StyleClassReader::settingOf(...), $classes);
        }

        return new self($piece, $elements, $settings);
    }

    /**
     * @return int
     */
    public function settingCount(): int
    {
        return array_sum(array_map(count(...), $this->settings));
    }

    /**
     * The names of the components in the piece, each once, when the piece is a box with an outlet for other content too.
     *
     * @return list<string>
     */
    public function components(): array
    {
        $tags = array_column($this->elements, 'tag');
        $isFrame = in_array($tags[0], MarkupPiece::BOXES, true) && array_intersect($tags, self::OUTLETS) !== [];
        $isComponent = static fn (string $tag): bool => ! MarkupPiece::isDrawn($tag) && ! in_array($tag, self::OUTLETS, true);

        if ($isFrame) {
            return array_values(array_unique(array_filter($tags, $isComponent)));
        }

        return [];
    }

    /**
     * Whether this piece has every element of the other, in its order, and sets that share of what the other sets.
     */
    public function holds(self $other, float $share): bool
    {
        $common = self::commonCount(array_merge(...$this->settings), array_merge(...$other->settings));

        return $common >= $share * $other->settingCount() && $this->holdsElement(0, $other, 0);
    }

    /**
     * How many of the words two lists have in common, each counted as often as it stands in both.
     *
     * @param  list<string>  $one
     * @param  list<string>  $other
     * @return int
     */
    public static function commonCount(array $one, array $other): int
    {
        $left = array_count_values($other);
        $common = 0;

        foreach (array_count_values($one) as $word => $count) {
            $common += min($count, $left[$word] ?? 0);
        }

        return $common;
    }

    /**
     * Whether the element at the one position stands for the other piece's element at the other, with all that stands in it.
     */
    private function holdsElement(int $position, self $other, int $wantedPosition): bool
    {
        if (self::typeOf($this->elements[$position]['tag']) !== self::typeOf($other->elements[$wantedPosition]['tag'])) {
            return false;
        }

        $candidates = $this->childrenOf($position);

        foreach ($other->childrenOf($wantedPosition) as $wanted) {
            do {
                $candidate = array_shift($candidates);

                if ($candidate === null) {
                    return false;
                }
            } while (! $this->holdsBelow($candidate, $other, $wanted));
        }

        return true;
    }

    /**
     * Whether the element, or one in it when it is only a box, stands for the other piece's element.
     */
    private function holdsBelow(int $position, self $other, int $wantedPosition): bool
    {
        if ($this->holdsElement($position, $other, $wantedPosition)) {
            return true;
        }

        $isBox = self::typeOf($this->elements[$position]['tag']) === 'box';

        return $isBox && array_any(
            $this->childrenOf($position),
            fn (int $child): bool => $this->holdsBelow($child, $other, $wantedPosition),
        );
    }

    /**
     * The positions of the elements directly in the one at the position.
     *
     * @param  int  $position
     * @return list<int>
     */
    private function childrenOf(int $position): array
    {
        $children = [];
        $child = $position + 1;
        $end = $position + $this->elements[$position]['size'];

        while ($child < $end) {
            $children[] = $child;

            $child += $this->elements[$child]['size'];
        }

        return $children;
    }

    /**
     * @param  string  $tag
     * @return string
     */
    private static function typeOf(string $tag): string
    {
        return match (true) {
            in_array($tag, MarkupPiece::BOXES, true) => 'box',
            in_array($tag, self::OUTLETS, true) => 'outlet',
            default => $tag,
        };
    }
}
