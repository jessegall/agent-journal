<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * What one playing file is made of.
 */
final readonly class PlaySource
{
    /**
     * @param  array<string, string>  $screens  what stands in the body of each screen by its name, the first one first
     * @param  list<string>  $styles  the stylesheets all screens share, in their order
     * @param  array<string, string>  $parts  the parts by the name a screen asks them by
     * @param  array<string, string>  $fonts  the bytes of each font by its name
     * @param  int  $quietStyles  how many of the first stylesheets are those of a design system
     */
    public function __construct(
        public array $screens,
        public array $styles = [],
        public array $parts = [],
        public array $fonts = [],
        public int $quietStyles = 0,
    ) {}
}
