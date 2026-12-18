<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionParameters;

use Attribute;
use App\Engine\Options\Option;
use App\Engine\Options\None;

/**
 * The label of a plank.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PlankLabel
{
    /**
     * @param string $text
     * @param Option<list<string>> $colours the colours of the label; none prints it in black
     */
    public function __construct(
        public string $text,
        public Option $colours = new None(),
    ) {}
}
