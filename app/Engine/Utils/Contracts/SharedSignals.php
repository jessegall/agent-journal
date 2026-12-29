<?php

declare(strict_types=1);

namespace App\Engine\Utils\Contracts;

use App\Engine\Utils;
use Illuminate\Container\Attributes\Bind;

/**
 * Signals one program gives and others wait for, without any of them looking again and again.
 */
#[Bind(Utils\RedisSharedSignals::class)]
interface SharedSignals
{
    /**
     * Gives the signal, which stays for the seconds, so one who waits for it later has it at once.
     */
    public function ring(string $key, int $seconds): void;

    /**
     * Comes back once the signal is given, or else after the seconds, which are one or more.
     */
    public function wait(string $key, int $seconds): void;
}
