<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionParameters;

use Attribute;

/**
 * The label of a plank.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PlankLabel
{
    /**
     * @param  string  $text
     * @param  list<string>|null  $colours  the colours of the label; none prints it in black
     */
    public function __construct(
        public string $text,
        public array|null $colours = null,
    ) {}
}
