<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Data\Casts\LowercaseCast;
use App\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

/**
 * One project an agent is to work in, and how: in its folder, or in a worktree of its own.
 *
 * @deprecated
 */
final class AgentProjectChoiceData extends Data
{
    public function __construct(
        #[Ulid, WithCast(LowercaseCast::class)]
        public readonly string $projectId,
        public readonly WorkspaceMode $mode,
    ) {}

    /**
     * The choice as one comparable word, the project and its mode.
     */
    public function key(): string
    {
        return "{$this->projectId}:{$this->mode->value}";
    }
}
