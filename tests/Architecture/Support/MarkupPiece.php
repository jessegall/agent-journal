<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * An element of a Vue template with all that stands in it, as one piece that may stand in another place too: each of its elements
 * in order, templates left out, since they draw nothing.
 *
 * @phpstan-type PieceElement array{tag: string, classes: list<string>, fixed: list<string>, line: int, start: int, size: int, shape: string, frame: string}
 */
final readonly class MarkupPiece
{
    /**
     * The elements that only hold others, one as good as another for how a piece looks.
     */
    public const array BOXES = [
        'div',
        'section',
        'aside',
        'article',
        'header',
        'footer',
        'main',
        'nav',
    ];

    /**
     * @param  string  $path  the file, from the project's folder
     * @param  list<PieceElement>  $elements
     */
    public function __construct(
        public string $path,
        public array $elements,
    ) {}

    /**
     * Each element of the content with at least one element in it, as a piece; its element gives the number of elements of the
     * piece, its shape (the tags and how they stand in each other, without what is handed to a component) and its frame (the
     * shape with every run of components as one gap).
     *
     * @param  list<VueElement|VueText>  $content
     * @return list<PieceElement>
     */
    public static function elementsOf(array $content): array
    {
        $elements = [];

        foreach ($content as $node) {
            if ($node instanceof VueElement) {
                $elements = [
                    ...$elements,
                    ...self::elementsOfOne($node),
                ];
            }
        }

        return $elements;
    }

    /**
     * Every piece of a file: each of its elements that has another one in it.
     *
     * @param  string  $path
     * @param  list<PieceElement>  $elements
     * @return list<self>
     */
    public static function piecesOf(string $path, array $elements): array
    {
        $pieces = [];

        foreach ($elements as $position => $element) {
            if ($element['size'] > 1) {
                $pieces[] = new self($path, array_slice($elements, $position, $element['size']));
            }
        }

        return $pieces;
    }

    /**
     * @return int
     */
    public function line(): int
    {
        return $this->elements[0]['line'];
    }

    /**
     * @return int
     */
    public function start(): int
    {
        return $this->elements[0]['start'];
    }

    /**
     * @return int
     */
    public function size(): int
    {
        return count($this->elements);
    }

    /**
     * @return string
     */
    public function location(): string
    {
        return "{$this->path}:{$this->line()}";
    }

    /**
     * Whether the place of the other piece lies in this one, or is this one.
     */
    public function holds(self $other): bool
    {
        $last = $this->elements[$this->size() - 1];

        return $other->path === $this->path && $other->start() >= $this->start() && $other->start() <= $last['start'];
    }

    /**
     * The elements of the piece without what it hands to its components.
     *
     * @return list<PieceElement>
     */
    public function outline(): array
    {
        $outline = [$this->elements[0]];
        $position = 1;

        while ($position < $this->size()) {
            $element = $this->elements[$position];

            $outline[] = $element;

            $position += self::isDrawn($element['tag']) ? 1 : $element['size'];
        }

        return $outline;
    }

    /**
     * The elements the piece draws itself, and the one it starts with.
     *
     * @return list<PieceElement>
     */
    public function drawnElements(): array
    {
        $isDrawn = static fn (array $element): bool => self::isDrawn($element['tag']);

        return [
            $this->elements[0],
            ...array_values(array_filter(array_slice($this->outline(), 1), $isDrawn)),
        ];
    }

    /**
     * Whether the tag is one of the browser's own elements.
     */
    public static function isDrawn(string $tag): bool
    {
        return preg_match('/^[a-z][a-z0-9]*$/', $tag) === 1 && $tag !== 'slot' && $tag !== 'component';
    }

    /**
     * The elements of one element, itself first; a template gives only what stands in it.
     *
     * @param  VueElement  $element
     * @return list<PieceElement>
     */
    private static function elementsOfOne(VueElement $element): array
    {
        $inside = self::elementsOf($element->children);

        if ($element->isTemplate()) {
            return $inside;
        }

        $shapes = [];
        $frames = [];
        $position = 0;

        while ($position < count($inside)) {
            $child = $inside[$position];
            $isDrawn = self::isDrawn($child['tag']);

            $shapes[] = $isDrawn ? $child['shape'] : $child['tag'];

            $frame = $isDrawn ? $child['frame'] : '*';
            $isSecondGap = $frame === '*' && $frames !== [] && end($frames) === '*';
            $position += $child['size'];

            if (! $isSecondGap) {
                $frames[] = $frame;
            }
        }

        $type = in_array($element->tag, self::BOXES, true) ? 'box' : $element->tag;

        $root = [
            'tag' => $element->tag,
            'classes' => StyleClassReader::classesOf($element),
            'fixed' => StyleClassReader::fixedClassesOf($element),
            'line' => $element->line,
            'start' => $element->start,
            'size' => count($inside) + 1,
            'shape' => hash('xxh3', $type.'('.implode(',', $shapes).')'),
            'frame' => hash('xxh3', $type.'('.implode(',', $frames).')'),
        ];

        return [
            $root,
            ...$inside,
        ];
    }
}
