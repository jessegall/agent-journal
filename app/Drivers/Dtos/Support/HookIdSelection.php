<?php

declare(strict_types=1);

namespace App\Drivers\Dtos\Support;

/**
 * The hook call a caller asks for, by the hook id the driver gave it.
 */
final readonly class HookIdSelection
{
    public function __construct(public string $hookId) {}
}
