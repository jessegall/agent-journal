<?php

declare(strict_types=1);

namespace App\Engine\Testing\Attributes;

use Attribute;

/**
 * Names the class a domain's test class tests, when no typed test attribute fits it, such as #[CommandTest].
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Tests
{
    /**
     * @param  class-string  $subject
     */
    public function __construct(public string $subject) {}
}
