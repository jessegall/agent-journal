<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitImageProposal;

/**
 * Reads which steps of Dockerfile lines may not run: those no person wrote and no user approved.
 */
final readonly class UnapprovedLinesReader
{
    public function __construct(private ActorResolver $actors) {}

    /**
     * The steps of lines among the entries that a new build may not run: those of an agent and those nobody is known to
     * have written, unless a user approved them.
     *
     * @param  list<FrozenEntryData>  $entries
     * @return list<FrozenEntryData>
     */
    public function read(array $entries): array
    {
        return array_values(array_filter(
            $entries,
            fn (FrozenEntryData $entry): bool => $this->isOfAgent($entry) || $this->isOfNobodyKnown($entry),
        ));
    }

    /**
     * The steps of lines among the entries that may not run even where they were built before: those known to be an
     * agent's that no user approved.
     *
     * @param  list<FrozenEntryData>  $entries
     * @return list<FrozenEntryData>
     */
    public function readKnown(array $entries): array
    {
        return array_values(array_filter($entries, $this->isOfAgent(...)));
    }

    /**
     * Whether the entry runs lines an agent wrote that no user approved as they stand.
     */
    private function isOfAgent(FrozenEntryData $entry): bool
    {
        if (! $this->asksApproval($entry)) {
            return false;
        }

        foreach (ToolkitEntry::query()->withKeys([$entry->reference->key])->option() as $stored) {
            foreach ($stored->authorOf($entry->reference->version) as $authorId) {
                return $this->actors->findActor($authorId)->filter(self::isUser(...))->isEmpty();
            }
        }

        return false;
    }

    /**
     * Whether the entry runs lines no user approved as they stand, of a step or a version nobody is recorded for.
     */
    private function isOfNobodyKnown(FrozenEntryData $entry): bool
    {
        if (! $this->asksApproval($entry)) {
            return false;
        }

        $stored = ToolkitEntry::query()->withKeys([$entry->reference->key])->option();

        return $stored
            ->flatMap(static fn (ToolkitEntry $found): Option => $found->authorOf($entry->reference->version))
            ->isEmpty();
    }

    /**
     * Whether the entry runs lines that may need a user's yes and none approved them.
     */
    private function asksApproval(FrozenEntryData $entry): bool
    {
        return $entry->runsLines()
            && ! $entry->origin->is(EntryOrigin::Shipped)
            && ! ToolkitImageProposal::query()->approvedWithLines($entry->stepLines())->exists();
    }

    /**
     * Whether the actor is a person.
     */
    private static function isUser(Actor $actor): bool
    {
        return new UserActorType()->includes($actor);
    }
}
