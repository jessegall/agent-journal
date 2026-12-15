<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\ProjectStorage;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What scripts/folder-access.sh on the server did with the folders, read once: the grants it gave, the grants it
 * refused with why, and whether it waits while agents run.
 */
final class FolderAccessOutcomes extends JournalDto
{
    /**
     * @param  list<string>  $givenIds  the grants whose folder the agents' Docker is given
     * @param  array<string, string>  $refusals  why each refused grant was refused, by the grant's id
     * @param  bool  $isWaitingForAgents
     */
    public function __construct(
        public readonly array $givenIds,
        public readonly array $refusals,
        public readonly bool $isWaitingForAgents,
    ) {}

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
            $status = ProjectStorageStatus::NotChecked;
            $note = __('projects.access.checking');

            return new Some(StorageInspectionData::of($storage, $status, None::create(), $note));
        }

        if (array_key_exists($storage->id, $this->refusals)) {
            $status = ProjectStorageStatus::Refused;
            $note = $this->refusals[$storage->id];

            return new Some(StorageInspectionData::of($storage, $status, None::create(), $note));
        }

        if ($this->isWaitingForAgents) {
            $note = __('projects.access.waiting_for_agents');

            return new Some(StorageInspectionData::of($storage, $storage->status, None::create(), $note));
        }

        return None::create();
    }
}
