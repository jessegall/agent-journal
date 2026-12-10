<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Dtos;

use App\Deprecated\Drivers\Hooks\DriverReply;
use Spatie\LaravelData\Dto;

/**
 * The body the journal answers a hook call with: the driver's standard output, standard error and exit code.
 *
 * @deprecated
 */
final class DriverReplyBody extends Dto
{
    public function __construct(
        public readonly string $stdout,
        public readonly string $stderr,
        public readonly int $exitCode,
    ) {}

    public function reply(): DriverReply
    {
        return new DriverReply($this->stdout, $this->stderr, $this->exitCode);
    }
}
