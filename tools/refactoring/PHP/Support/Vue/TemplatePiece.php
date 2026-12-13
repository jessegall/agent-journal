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
     * @param  non-empty-list<VueElement>  $nodes  the elements side by side, with no text between them
     * @param  list<VueElement>  $around  the elements around it, the outermost first
     */
    public function __construct(
        public VueFile $file,
        public array $nodes,
        public array $around,
    ) {}

    public function location(): string
    {
        return "{$this->file->path}:{$this->nodes[0]->line}";
    }

    public function start(): int
    {
        return $this->nodes[0]->start;
    }

    public function end(): int
    {
        return array_last($this->nodes)->end;
    }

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
        return array_merge(...array_map(static fn (VueElement $node): array => $node->withDescendants(), $this->nodes));
    }
}
