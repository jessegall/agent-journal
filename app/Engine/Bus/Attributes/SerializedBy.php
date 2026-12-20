<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * Runs a command one at a time with every other command serialized by the same class: the bus takes that lock in the
 * command's transaction before it loads the command's records.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SerializedBy
{
    /**
     * @param  class-string  $subject
     */
    public function __construct(public string $subject) {}
}
