<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Data;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What a profile lets its agents start beside themselves: journal subagents and their driver's own. Who may act on
 * records is not limited here; authorization will live at the MCP edge.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class SessionAuthorization extends Data
{
    /**
     * @param  bool|null  $canDispatchSubagents  whether its agents dispatch journal subagents; none means they may
     * @param  bool  $canDispatchNativeSubagents  whether its agents may start their driver's own subagents
     */
    public function __construct(
        public readonly bool|null $canDispatchSubagents = null,
        public readonly bool $canDispatchNativeSubagents = false,
    ) {}

    /**
     * These settings with the profile's subagent choices: native dispatch needs journal dispatch.
     */
    public function withDispatch(StartProfileKey $key, bool|null $canDispatch, bool $canDispatchNative): self
    {
        return clone ($this, [
            'canDispatchSubagents' => $canDispatch,
            'canDispatchNativeSubagents' => $canDispatchNative && $canDispatch !== false,
        ]);
    }

    /**
     * Whether its agents may dispatch journal subagents: as set, else they may.
     */
    public function permitsJournalDispatch(): bool
    {
        return $this->canDispatchSubagents ?? true;
    }

    /**
     * Whether its agents may start another agent directly: never once journal dispatch is set off.
     */
    public function permitsDirectStart(): bool
    {
        return $this->canDispatchSubagents !== false;
    }

    /**
     * Whether the other lets its agents start nothing this one does not.
     */
    public function contains(self $other): bool
    {
        $losesJournalDispatch = $other->permitsJournalDispatch() && ! $this->permitsJournalDispatch();
        $losesNativeDispatch = $other->canDispatchNativeSubagents && ! $this->canDispatchNativeSubagents;

        return ! $losesJournalDispatch && ! $losesNativeDispatch;
    }
}
