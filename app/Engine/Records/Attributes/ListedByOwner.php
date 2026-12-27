<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use Attribute;

/**
 * Says that a record belongs to one actor: an agent finds its own and those of the agents below it, and looks outside
 * those only when it requests that.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ListedByOwner
{
    /**
     * @param  literal-string  $column  the column with the actor the record belongs to
     * @param  bool  $isPassedDown  whether an agent also finds what the agents above it and users have
     */
    public function __construct(public string $column = 'actor_id', public bool $isPassedDown = true) {}
}
