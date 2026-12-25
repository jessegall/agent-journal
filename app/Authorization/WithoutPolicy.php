<?php

declare(strict_types=1);

namespace App\Authorization;

use Attribute;

/**
 * Says on purpose that a record agents change through a tool has no policy, and what guards it in its place.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class WithoutPolicy
{
    /**
     * @param  string  $reason  why, for who reads the model
     */
    public function __construct(public string $reason) {}
}
