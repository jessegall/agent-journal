<?php

declare(strict_types=1);

namespace App\States\Inspection\Data;

use App\Agents\Enums\StackStatus;
use App\Agents\Models\AgentStackRow;
use App\States\AgentStack;
use App\States\Frames\Frame;
use App\States\Inspection\Data\InspectedFrame;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Data;

/**
 * What the inspector shows of one stack: its session, status and version, its frames bottom first, and its last
 * answered call when one is kept. It only reads; nothing here changes a stack.
 */
final class StackInspection extends Data
{
    /**
     * @param  list<InspectedFrame>  $frames
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $sessionId,
        public readonly StackStatus $status,
        public readonly int $version,
        #[DataCollectionOf(InspectedFrame::class)]
        public readonly array $frames,
        public readonly InspectedCall|Optional $lastCall = new Optional(),
    ) {}

    /**
     * The stored stack as the restored one marks it: each frame's liveness, read in one batched load, and its top.
     */
    public static function of(AgentStackRow $row, AgentStack $stack, InspectedCall|Optional $lastCall): self
    {
        $rowResource = $row->asResource();

        $top = $stack->top();

        $frames = array_map(fn (Frame $frame) => InspectedFrame::fromFrame($frame, $top), $stack->frames());

        return new self(
            $rowResource->agentId,
            $row->session_id,
            $rowResource->status,
            $rowResource->version,
            $frames,
            $lastCall,
        );
    }
}
