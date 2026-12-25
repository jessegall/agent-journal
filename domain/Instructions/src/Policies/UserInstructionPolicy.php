<?php

declare(strict_types=1);

namespace Domain\Instructions\Policies;

use App\Authorization\OwnedRecordPolicy;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Models\UserInstruction;
use Illuminate\Auth\Access\Response;
use Override;

/**
 * An instruction agents read belongs to nobody: every agent proposes a change of it, and a user decides. What waits for
 * that decision belongs to the agent that wrote it.
 */
final readonly class UserInstructionPolicy extends OwnedRecordPolicy
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function update(Actor $actor, RootModel $record): Response
    {
        if ($record instanceof UserInstruction && $record->status->is(InstructionStatus::Active)) {
            return Response::allow();
        }

        return parent::update($actor, $record);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function ownerIdOf(RootModel $record): Option
    {
        if ($record instanceof UserInstruction) {
            return $record->text_actor_id;
        }

        return new None();
    }
}
