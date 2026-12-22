<?php

declare(strict_types=1);

namespace App\Engine\States\Attributes;

use Attribute;

/**
 * Marks the event method of a state that acts only for the actor the event names in the property, so the event goes
 * only to that actor's stack and not to every actor that holds the state.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class ForActor
{
    public function __construct(public string $property) {}
}
