<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Models\UserInstruction;

/**
 * Seeds the instructions agents propose.
 */
trait SeedsProposals
{
    use SeedsAccounts;

    /**
     * An instruction the agent proposes, without a title.
     */
    private function proposedBy(Actor $agent, string $body = 'Write in English.'): UserInstruction
    {
        $data = CreateUserInstructionData::new('', $body);
        $created = $this->asActor($agent, fn () => $this->dispatch(new CreateUserInstructionCommand($data)));

        return UserInstruction::query()->findOrFail($created->id);
    }
}
