<?php

declare(strict_types=1);

namespace App\Engine\Actors\Attributes;

use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * The key of a type of actor, such as Agent.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ActorKey
{
    public function __construct(public string $key) {}

    /**
     * What the type of actor is called.
     *
     * @param  class-string|object  $subject
     * @return self
     */
    public static function of(string|object $subject): self
    {
        return Reflector::of($subject)->attribute(self::class);
    }
}
