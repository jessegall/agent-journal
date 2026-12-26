<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Models\ChatMark;
use Illuminate\Support\Collection;

/**
 * Reads what the searches of a chat found, as far as its viewer may read it.
 */
final readonly class ShownSearchReader
{
    public function __construct(private ActorResolver $actors, private RecordTypeRegistry $records) {}

    /**
     * The searches by the id of their mark, without the records the viewer may not see.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @param  string  $viewerId
     * @return array<string, ChatSearchData>
     */
    public function searchesOf(Collection $marks, string $viewerId): array
    {
        $searches = [];

        foreach ($marks as $mark) {
            foreach ($mark->foundSearch() as $search) {
                $searches[$mark->id] = $search;
            }
        }

        $found = array_map(static fn (ChatSearchData $search): array => $search->references(), $searches);
        $references = array_merge(...array_values($found));

        if ($references === []) {
            return $searches;
        }

        $hidden = $this->records->hiddenFrom($this->actors->actorOf($viewerId), $references);

        return array_map(static fn (ChatSearchData $search): ChatSearchData => $search->without($hidden), $searches);
    }
}
