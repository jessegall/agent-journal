<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * What one screen is made of.
 */
final readonly class ScreenSource
{
    /**
     * @param  string  $html  what stands in the body of the screen
     * @param  int  $width
     * @param  int  $height  0 for a page as high as its words
     * @param  list<string>  $styles  the stylesheets that come before those of the screen, in their order
     * @param  array<string, string>  $parts  the parts by the name a screen asks them by
     * @param  array<string, string>  $fonts  the bytes of each font by its name, such as fonts/x.woff2
     * @param  bool  $flows  whether the page takes the width of whoever reads it, as a report does
     * @param  int  $quietStyles  how many of the first stylesheets are those of a design system, of which nothing that
     *                            is left out is noted
     */
    public function __construct(
        public string $html,
        public int $width,
        public int $height = 0,
        public array $styles = [],
        public array $parts = [],
        public array $fonts = [],
        public bool $flows = false,
        public int $quietStyles = 0,
    ) {}
}
