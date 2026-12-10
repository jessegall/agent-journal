<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Codex\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A thread Codex opened or resumed, by its id.
 *
 * @deprecated
 */
final class CodexThread extends Dto
{
    public function __construct(public readonly string $id) {}
}
