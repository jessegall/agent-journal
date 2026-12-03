<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\States\Data\StackTarget;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/** The isolated script frame and its last committed position in a rehearsal. */
final class ScriptTestFrame extends Data
{
    public function __construct(
        public readonly string $agent,
        public readonly string $session,
        public readonly int $nextOrdinal,
        public readonly string|null $lastTrigger,
        public readonly int|null $lastLine,
    ) {}

    public static function begin(): self
    {
        return new self((string) Str::ulid(), (string) Str::ulid(), 1, null, null);
    }

    public function target(): StackTarget
    {
        return new StackTarget($this->agent, $this->session);
    }

    public function after(ScriptTestAnswer $answer): self
    {
        return new self($this->agent, $this->session, $answer->ordinal + 1, $answer->trigger, $answer->line);
    }
}
