<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use Tests\Architecture\Support\TemplateDepth;
use Tests\Architecture\Support\VueElement;

/**
 * What stands together in a template and can move to a component: one element, or everything inside one.
 */
final readonly class TemplatePiece
{
    /**
     * @param  VueFile  $file
     * @param  non-empty-list<VueElement>  $nodes  the elements side by side, with no text between them
     * @param  list<VueElement>  $around  the elements around it, the outermost first
     */
    public function __construct(
        public VueFile $file,
        public array $nodes,
        public array $around,
    ) {}

    /**
     * @return string
     */
    public function location(): string
    {
        return "{$this->file->path}:{$this->nodes[0]->line}";
    }

    /**
     * @return int
     */
    public function start(): int
    {
        return $this->nodes[0]->start;
    }

    /**
     * @return int
     */
    public function end(): int
    {
        return array_last($this->nodes)->end;
    }

    /**
     * @return string
     */
    public function source(): string
    {
        return substr($this->file->code, $this->start(), $this->end() - $this->start());
    }

    /**
     * Whether the piece has no more levels than a template may have.
     */
    public function isFlat(): bool
    {
        return TemplateDepth::levelsOf($this->nodes) <= TemplateDepth::LIMIT;
    }

    /**
     * @param  VueElement  $element
     * @return bool
     */
    public function holds(VueElement $element): bool
    {
        return $this->start() <= $element->start && $element->end <= $this->end();
    }

    /**
     * The elements of the piece with every element inside them.
     *
     * @return non-empty-list<VueElement>
     */
    public function elements(): array
    {
        $elements = $this->nodes[0]->withDescendants();

        foreach (array_slice($this->nodes, 1) as $node) {
            $elements = [
                ...$elements,
                ...$node->withDescendants(),
            ];
        }

        return $elements;
    }
}
