<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Markup that stands deeper in a template than the limit.
 */
final readonly class DeepMarkup
{
    /**
     * @param  non-empty-list<VueElement>  $around  the elements around it, the outermost first
     * @param  VueElement  $element  the first element past the limit
     * @param  int  $depth  the deepest level there
     */
    public function __construct(
        public array $around,
        public VueElement $element,
        public int $depth,
    ) {}
}
