<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

/**
 * A hook a program called: its event, such as PreToolUse, the tool it is about when it is about one, and the payload.
 */
final readonly class HookCall
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(public string $event, public string $toolName, public array $payload) {}
}
