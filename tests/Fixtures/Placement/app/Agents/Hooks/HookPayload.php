<?php

declare(strict_types=1);

namespace App\Agents\Hooks;

use Spatie\LaravelData\Dto;

/**
 * A value class outside its kind folder: it belongs in App\Agents\Hooks\Dtos.
 */
final class HookPayload extends Dto
{
    public function __construct(public readonly string $body) {}
}
