<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Sessions\Enums\TurnThinkingStatus;
use App\Deprecated\Sessions\Resources\SessionTurnResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The thinking one agent's turn showed in a chat, at its revision: replaced whole on each read, never added to.
 *
 * @deprecated
 */
#[TypeScript]
final class TurnThinkingData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $turnId,
        public readonly int $revision,
        public readonly string $text,
        public readonly bool $isTruncated,
        public readonly TurnThinkingStatus $status,
    ) {}

    /**
     * The thinking of a turn read with its session.
     */
    public static function ofTurn(SessionTurnResource $turn): self
    {
        $session = $turn->session->resolve();

        return new self(
            $session->agentId,
            $turn->id,
            $turn->thinkingRevision,
            $turn->thinkingText,
            $turn->isThinkingTruncated,
            $turn->status->thinkingStatus(),
        );
    }
}
