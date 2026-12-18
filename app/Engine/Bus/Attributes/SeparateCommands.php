<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * Marks a method that sends commands one after the other on purpose, with the reason they are not one command.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class SeparateCommands
{
    /**
     * @param  string  $reason  why the commands are sent apart
     */
    public function __construct(public string $reason) {}
}
