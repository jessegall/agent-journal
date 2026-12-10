<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Bus\Command;
use Attribute;

/**
 * Names the command a handler runs.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Handles
{
    /**
     * @param  class-string<Command>  $command
     */
    public function __construct(public string $command) {}
}
