<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

/**
 * A hook a program called: its event, such as PreToolUse, and the payload it sent.
 */
final readonly class HookCall
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(public string $event, public array $payload) {}
}
