<?php

declare(strict_types=1);

namespace App\Drivers\Hooks;

use Spatie\LaravelData\Dto;

/**
 * Why the endpoint did not answer a hook call.
 */
final class HookFailure extends Dto
{
    public function __construct(public readonly string $message) {}
}
