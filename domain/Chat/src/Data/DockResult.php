<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\DockOutcome;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * The answer of a dock or an undock, the same over the browser, the journal and MCP: its outcome and, unless nothing
 * was there to act on, the entry.
 *
 * @deprecated
 */
final class DockResult extends Data
{
    private function __construct(
        public readonly DockOutcome $outcome,
        #[Ulid]
        public readonly string|null $entryId = null,
    ) {}

    public static function of(DockOutcome $outcome, string $entryId): self
    {
        return new self($outcome, $entryId);
    }

    public static function unavailable(): self
    {
        return new self(DockOutcome::Unavailable);
    }
}
