<?php

declare(strict_types=1);

namespace App\Engine\Testing\Attributes;

use Attribute;

/**
 * Names the listener a test class tests.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ListenerTest
{
    /**
     * @param  class-string  $subject
     */
    public function __construct(public string $subject) {}
}
