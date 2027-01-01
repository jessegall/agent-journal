<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Chat\Contracts\ChatFolderSource;
use Domain\Chat\Data\ChatFolderData;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Core\Agents\Dto\InLinkedFolder;

/**
 * Reads the folders offered for new chats and names the place of a chat in one.
 */
final readonly class ChatFolderChoices
{
    public function __construct(private Journal $journal) {}

    /**
     * The folders of this viewer, from every part of the journal that knows some.
     *
     * @return list<ChatFolderData>
     */
    public function offers(): array
    {
        return array_merge(
            [],
            ...array_map(static fn (ChatFolderSource $source): array => $source->folders(), $this->sources()),
        );
    }

    /**
     * The place of a chat in the folder; refused for a folder the viewer does not have, and for another project than
     * the one linked there.
     */
    public function placeOf(string $folder, string $project): InLinkedFolder
    {
        foreach ($this->sources() as $source) {
            foreach ($source->placeOf($folder) as $place) {
                if ($place->project === $project) {
                    return $place;
                }
            }
        }

        throw ChatStartRefused::unknownFolder();
    }

    /**
     * @return list<ChatFolderSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(ChatFolderSource::class)->make();
    }
}
