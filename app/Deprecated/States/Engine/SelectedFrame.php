<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Support\Storage\FrameRecord;

/**
 * A stored frame chosen for a tick, with its stack row and its position on it, before its state is restored.
 *
 * @deprecated
 */
final readonly class SelectedFrame
{
    public function __construct(
        public AgentStackRecord $stackRecord,
        public FrameRecord $record,
        public int $position = 0,
    ) {}

    /**
     * The key of the state type the frame holds.
     */
    public function typeKey(): string
    {
        return $this->record->typeKey;
    }
}
