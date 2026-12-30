<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\RunSubjectResolver;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * The subject of an agent's turn about an inbox: the inbox's reference as text. Nothing else writes or reads that text.
 */
final readonly class InboxSubject implements RunSubjectResolver
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subjectOf(string $recordId): string
    {
        return self::of($recordId);
    }

    /**
     * The subject of a turn about the inbox.
     */
    public static function of(string $inboxId): string
    {
        if (Option::fromValue($inboxId)->isEmpty()) {
            throw AgentRefused::subjectWithoutInbox();
        }

        return RecordReference::to(Inbox::class, $inboxId)->toText();
    }

    /**
     * The inbox a run's subject names; none for a run about something other than an inbox.
     *
     * @param  string  $subject
     * @return Option<string>
     */
    public static function inboxIdOf(string $subject): Option
    {
        return RecordReference::findInText($subject)
            ->filter(static fn (RecordReference $reference): bool => $reference->isOf(Inbox::class))
            ->map(static fn (RecordReference $reference): string => $reference->id)
            ->filter(static fn (string $inboxId): bool => Option::fromValue($inboxId)->isDefined());
    }

    /**
     * The runs of the actor's turns about the inbox.
     */
    public static function runsOf(string $actorId, string $inboxId): DriverRunFilters
    {
        return DriverRunFilters::byActors($actorId)->forSubjects(self::of($inboxId));
    }
}
