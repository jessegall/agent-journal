<?php

declare(strict_types=1);

namespace App\Engine\States;

/**
 * What a state yields to have the requested shell tool run another line in place of the one asked for.
 */
final readonly class ShellLineRewrite
{
    public function __construct(public string $command) {}
}
