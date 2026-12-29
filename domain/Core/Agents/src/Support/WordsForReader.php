<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Contracts\TurnQuestionReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\MessageContract;

/**
 * Finds which agent started a turn with its message.
 */
final readonly class WordsForReader
{
    public function __construct(private TurnQuestionReader $questions) {}

    /**
     * The agent whose message the prompt gives the turn, with the moment it did; none for any other prompt.
     *
     * @param  string  $prompt
     * @param  string  $actorId
     * @param  string  $chatInboxId
     * @param  CarbonImmutable  $at
     * @return Option<array{actorId: string, since: string}>
     */
    public function askedIn(string $prompt, string $actorId, string $chatInboxId, CarbonImmutable $at): Option
    {
        return $this->questions->questionStartedBy($prompt, $actorId, $chatInboxId)
            ->map(static fn (MessageContract $question): string => $question->actorId)
            ->filter(static fn (string $askerId): bool => Agent::query()->forActorIds([$askerId])->exists())
            ->map(static fn (string $askerId): array => [
                'actorId' => $askerId,
                'since' => $at->toIso8601ZuluString('microsecond'),
            ]);
    }
}
