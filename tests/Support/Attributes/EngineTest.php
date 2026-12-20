<?php

declare(strict_types=1);

namespace Tests\Support\Attributes;

use Attribute;

/**
 * Names the engine class an engine test proves, when no typed test attribute fits it, such as #[CommandTest].
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class EngineTest
{
    /**
     * @param  class-string  $subject
     */
    public function __construct(public string $subject) {}
}
