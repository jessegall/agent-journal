<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use Attribute;

/**
 * Marks a value that holds choices with the event group that changes them, so a page value holding it is read again.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ChangedBy
{
    /**
     * @param  class-string  $group
     */
    public function __construct(public string $group) {}
}
