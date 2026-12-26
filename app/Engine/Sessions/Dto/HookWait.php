<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

/**
 * How long an agent waited for the response to a hook that the program for hooks gave (rust/hooks).
 */
final readonly class HookWait
{
    /**
     * @param  int  $cameAt  when it reached the front door, in milliseconds of the clock
     * @param  int  $milliseconds
     */
    public function __construct(public int $cameAt, public int $milliseconds) {}
}
