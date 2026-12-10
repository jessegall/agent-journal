<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * Marks a command's property as a target: the id of a root, which the bus loads and locks, or the key of an actor, or a
 * list of either. The handle() parameter named for the property without its Id or Key ending receives it.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Target
{
    /**
     * @param  class-string  $class  the root model's class, or the engine's Actor contract
     */
    public function __construct(public string $class) {}
}
