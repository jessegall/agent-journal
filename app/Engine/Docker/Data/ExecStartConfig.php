<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;

/**
 * The body of an exec start request: attached, the response carries the command's output; detached, Docker runs it on
 * its own. Neither gives the command a terminal.
 *
 * @deprecated
 */
final class ExecStartConfig extends Data
{
    private function __construct(
        #[MapOutputName('Detach')]
        public readonly bool $isDetached,
        #[MapOutputName('Tty')]
        public readonly bool $hasTerminal = false,
    ) {}

    public static function attached(): self
    {
        return new self(false);
    }

    public static function detached(): self
    {
        return new self(true);
    }
}
