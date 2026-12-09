<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Data\RunningCommandData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The members and controls of a chat, with its running command.
 */
#[TypeScript]
final class ConversationData extends Data
{
    /**
     * @param  list<ParticipantData>  $participants
     * @param  RunningCommandData|Optional  $runningCommand  The tool call the chat's agent runs or ran last, as its line
     *                                                       above the composer; none before its first call.
     * @param  list<AgentLogLineData>  $debugLines  What happened around the chat's agent in its newest start, oldest
     *                                              first, as quiet lines in the chat.
     */
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $label,
        #[Ulid]
        public readonly string|null $agentId,
        #[Ulid]
        public readonly string|null $sessionId,
        public readonly string $viewer,
        #[DataCollectionOf(ParticipantData::class)]
        public readonly array $participants,
        public readonly bool $canEditParticipants,
        public readonly ChatCapabilitiesData $capabilities,
        public readonly int $unreadCount,
        public readonly RunningCommandData|Optional $runningCommand,
        #[DataCollectionOf(AgentLogLineData::class)]
        public readonly array $debugLines = [],
    ) {}
}
