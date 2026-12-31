<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Records\RecordReference;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Contracts\AgentWorkSource;
use Domain\Core\Agents\Dto\OpenWork;
use Domain\Core\Agents\States\ReplyToMessageState;
use Override;

/**
 * The messages to an agent that it has not answered: those it took up, and those it has not read yet.
 */
final readonly class UnansweredMessageSource implements AgentWorkSource
{
    public function __construct(
        private KnownFrameReader $frames,
        private OwnerInboxReader $ownerInboxes,
        private WaitingMessageReader $waiting,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openWorkOf(array $actorIds): array
    {
        $taken = $this->frames->statesLikeEach($actorIds, ReplyToMessageState::class);
        $inboxes = $this->ownerInboxes->inboxesAwaiting($actorIds);
        $works = [];

        foreach ($actorIds as $actorId) {
            $messageIds = [];

            if (array_key_exists($actorId, $taken)) {
                $messageIds = self::openIdsOf($taken[$actorId]);
            }

            if (isset($inboxes[$actorId])) {
                $messageIds = [...$messageIds, ...$this->waiting->unreadIdsIn($inboxes[$actorId], $actorId)];
            }

            foreach (array_unique($messageIds) as $messageId) {
                $works[] = self::workOf($actorId, $messageId);
            }
        }

        return $works;
    }

    /**
     * {@inheritDoc}
     *
     * A message stays with whoever it was written to.
     */
    #[Override]
    public function takeOver(OpenWork $work): bool
    {
        return false;
    }

    /**
     * The messages the states still owe an answer to.
     *
     * @param  list<ActorState>  $states
     * @return list<string>
     */
    private static function openIdsOf(array $states): array
    {
        return collect($states)
            ->whereInstanceOf(ReplyToMessageState::class)
            ->reject(static fn (ReplyToMessageState $state): bool => $state->isFinished())
            ->map(static fn (ReplyToMessageState $state): string => $state->messageId)
            ->values()
            ->all();
    }

    /**
     * The message as work of the actor.
     */
    private static function workOf(string $actorId, string $messageId): OpenWork
    {
        $record = new RecordReference('message', $messageId);

        return new OpenWork($actorId, $record, self::promptFor($record));
    }

    /**
     * What has the agent answer the message.
     */
    private static function promptFor(RecordReference $record): string
    {
        return __('agents.prompts.go_on_with_message', ['message' => $record->toText()]);
    }
}
