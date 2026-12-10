<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Codex\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The error a Codex app server answers a refused request with, with only the field the journal reads.
 *
 * @deprecated
 */
final class CodexError extends Dto
{
    public function __construct(public readonly string $message) {}
}
