<?php

declare(strict_types=1);

namespace App\Engine\States\Attributes;

use Attribute;

/**
 * Marks the event method of a state that acts only for the actors the event names in the property: one id, an optional
 * one or a list. The event goes only to their stacks, and not to every actor that holds the state.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class ForActor
{
    public function __construct(public string $property) {}
}
