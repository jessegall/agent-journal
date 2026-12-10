<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Codex\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A turn Codex started or ended, by its id and its status.
 *
 * @deprecated
 */
final class CodexTurn extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly string $status,
    ) {}

    /**
     * Whether the turn ended with its answer, rather than interrupted or failed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
