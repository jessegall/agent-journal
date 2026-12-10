<?php

declare(strict_types=1);

namespace App\Engine\States\Attributes;

use Attribute;

/**
 * The name a state is stored under, such as inboxes.read-message.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class StateType
{
    public function __construct(public string $name) {}
}
