<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Attributes;

use Attribute;

/**
 * Marks a screen that is written to a JSON file ahead of time, for a terminal that has no journal to read from yet.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Pregenerated
{
    /**
     * @param  string  $path  where the screen's JSON is written, from the project's root
     */
    public function __construct(public string $path) {}
}
