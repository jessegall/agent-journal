<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Data\SubagentWaitMembers;
use App\Agents\Events\SubagentWaitChanged;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;

/**
 * A parent's wait on its direct children under an assignment: the jobs it waits on, at a revision that every arming
 * raises, and the origin that released it once none is left; one per parent's work under each assignment.
 *
 * @property string $id
 * @property string $assignment_id
 * @property string $parent_work_id
 * @property int $revision
 * @property SubagentWaitMembers $members
 * @property string|null $release_origin_key
 *
 * @mixin \Eloquent
 */
final class SubagentWait extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'members' => SubagentWaitMembers::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The parent's wait under the assignment, waiting on nothing yet; the parent's work is the assignment itself for
     * its root, or the job that authorized a nested parent.
     */
    public static function create(SubagentAssignment $assignment, string $parentWorkId): self
    {
        $wait = new self();
        $wait->assignment_id = $assignment->id;
        $wait->parent_work_id = $parentWorkId;
        $wait->revision = 0;
        $wait->members = new SubagentWaitMembers([]);
        $wait->saveAndAssert();

        return $wait;
    }

    // ----------[ Mutations ]----------

    /**
     * The last member settled: the wait of this revision is released through the origin that notifies the parent.
     */
    public function release(string $originKey): void
    {
        $this->members = new SubagentWaitMembers([]);
        $this->release_origin_key = $originKey;
        $this->saveAndAssert();
        $this->raiseChanged();
    }

    private function raiseChanged(): void
    {
        $this->raise(new SubagentWaitChanged($this->id, $this->assignment_id, $this->parent_work_id, $this->revision));
    }
}
