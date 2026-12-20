<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * The last part of a scope's name, such as Agent.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ScopeName
{
    public function __construct(public string $key) {}

    /**
     * What the scope is called.
     *
     * @param  class-string|object  $subject
     * @return self
     */
    public static function of(string|object $subject): self
    {
        return Reflector::of($subject)->attribute(self::class);
    }
}
