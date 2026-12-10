<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Deprecated\States\Data\StackTarget;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * The isolated script frame and its last committed position in a rehearsal.
 *
 * @deprecated
 */
final class ScriptTestFrame extends Data
{
    public function __construct(
        public readonly string $agent,
        public readonly string $session,
        public readonly int $nextOrdinal,
        public readonly string|null $lastTrigger = null,
        public readonly int|null $lastLine = null,
    ) {}

    public static function begin(): self
    {
        return new self((string) Str::ulid(), (string) Str::ulid(), 1);
    }

    public function target(): StackTarget
    {
        return new StackTarget($this->agent, $this->session);
    }

    public function after(ScriptTestResult $result): self
    {
        return new self($this->agent, $this->session, $result->ordinal + 1, $result->trigger, $result->line);
    }
}
