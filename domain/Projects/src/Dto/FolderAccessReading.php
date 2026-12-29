<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\ProjectStorage;

/**
 * What scripts/folder-access.sh on the server did with the folders, read once: the grants it gave, the grants it
 * refused with why, whether it waits while agents run, and the grants that wait for the owner to say yes again.
 */
final class FolderAccessReading extends JournalDto
{
    /**
     * @param  list<string>  $givenIds  the grants whose folder the agents' Docker is given
     * @param  array<string, string>  $refusals  why each refused grant was refused, by the grant's id
     * @param  bool  $isWaitingForAgents
     * @param  list<string>  $unconfirmedIds  the grants whose folder is not given until the owner says yes again
     */
    public function __construct(
        public readonly array $givenIds,
        public readonly array $refusals,
        public readonly bool $isWaitingForAgents,
        public readonly array $unconfirmedIds,
    ) {}

    /**
     * Whether the folder of the grant waits for the owner to say yes again.
     */
    public function isUnconfirmed(string $grantId): bool
    {
        return in_array($grantId, $this->unconfirmedIds, true);
    }

    /**
     * Whether the server gives the agents' Docker the folder of the grant now.
     */
    public function isGiven(string $grantId): bool
    {
        return in_array($grantId, $this->givenIds, true);
    }

    /**
     * What to write down for a folder that waits for access: checked next once given, refused with why, or still
     * waiting while agents run; none while the script did not handle it and does not wait.
     *
     * @param  ProjectStorage  $storage
     * @return Option<StorageInspectionData>
     */
    public function inspectionOf(ProjectStorage $storage): Option
    {
        if ($this->isGiven($storage->id)) {
            return $this->noted($storage, ProjectStorageStatus::NotChecked, __('projects.access.checking'));
        }

        if (array_key_exists($storage->id, $this->refusals)) {
            return $this->noted($storage, ProjectStorageStatus::Refused, $this->refusals[$storage->id]);
        }

        if ($this->isWaitingForAgents) {
            return $this->noted($storage, $storage->status, __('projects.access.waiting_for_agents'));
        }

        return None::create();
    }

    /**
     * The inspection of the folder with the status and the note.
     *
     * @param  ProjectStorage  $storage
     * @param  ProjectStorageStatus  $status
     * @param  string  $note
     * @return Option<StorageInspectionData>
     */
    private function noted(ProjectStorage $storage, ProjectStorageStatus $status, string $note): Option
    {
        $noted = StorageInspectionData::of($storage->asResource(), $status, None::create(), new Some($note));

        return new Some($noted);
    }
}
