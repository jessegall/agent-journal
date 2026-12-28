<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tasks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Tasks\Contracts\TaskEndGuard;
use Domain\Tasks\Dto\TaskHold;
use Domain\Tasks\TasksDomain;
use Domain\TestExtension\Models\Note;
use Override;

/**
 * Keeps agents from marking a task done while there is no note. A user may always mark one done.
 */
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class NoteBeforeDone implements TaskEndGuard
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endHoldOf(string $taskId, Actor $actor): Option
    {
        if (new UserActorType()->includes($actor) || Note::query()->exists()) {
            return new None();
        }

        return new Some(new TaskHold(__('test_extension.note_before_done')));
    }
}
