<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Instructions\Commands\ApproveUserInstruction\ApproveUserInstructionCommand;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Commands\RefuseUserInstruction\RefuseUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Exceptions\InstructionRefused;
use Domain\Instructions\Instructions\UserInstructionSource;
use Domain\Instructions\Models\UserInstruction;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ApproveUserInstructionCommand::class)]
final class ApproveUserInstructionTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_what_an_agent_proposes_is_followed_once_a_user_approves_it(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $proposal = $this->proposedBy($agent);

        $this->assertSame(InstructionStatus::Proposed, $proposal->status);
        $this->assertSame([], $this->followedBy($agent));

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch(new ApproveUserInstructionCommand($proposal->id))),
            InstructionRefused::class,
        );

        $this->asActor($user, fn () => $this->dispatch(new ApproveUserInstructionCommand($proposal->id)));

        $this->assertSame(InstructionStatus::Active, $proposal->refresh()->status);
        $this->assertCount(1, $this->followedBy($agent));
    }

    public function test_a_change_by_an_agent_stands_beside_the_version_that_holds_until_it_is_approved(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $data = CreateUserInstructionData::new('Tone', 'Answer in short sentences.');
        $held = $this->asActor($user, fn () => $this->dispatch(new CreateUserInstructionCommand($data)));
        $change = UpdateUserInstructionData::new(body: 'Answer in one sentence.');

        $this->asActor($agent, fn () => $this->dispatch(new UpdateUserInstructionCommand($held->id, $change)));

        $instruction = UserInstruction::query()->findOrFail($held->id);
        $proposal = UserInstruction::query()->whereKeyNot($held->id)->sole();

        $this->assertSame('Answer in short sentences.', $instruction->body);
        $this->assertSame($held->id, $proposal->changed_instruction_id->get());

        $this->asActor($user, fn () => $this->dispatch(new ApproveUserInstructionCommand($proposal->id)));

        $this->assertSame('Answer in one sentence.', $instruction->refresh()->body);
        $this->assertSame($agent->actorId(), $instruction->text_actor_id->get());
        $this->assertSame(2, $instruction->revisions()->count());
        $this->assertSame(1, UserInstruction::query()->count());
    }

    public function test_a_refused_proposal_stays_refused_and_only_a_user_deletes_what_holds(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $proposal = $this->proposedBy($agent);

        $this->asActor($user, fn () => $this->dispatch(new RefuseUserInstructionCommand($proposal->id)));

        $this->assertSame(InstructionStatus::Refused, $proposal->refresh()->status);

        $this->assertThrows(
            fn () => $this->asActor($user, fn () => $this->dispatch(new ApproveUserInstructionCommand($proposal->id))),
            InstructionRefused::class,
        );

        $data = CreateUserInstructionData::new('Tone', 'Answer in short sentences.');
        $held = $this->asActor($user, fn () => $this->dispatch(new CreateUserInstructionCommand($data)));

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch(new DeleteUserInstructionCommand($held->id))),
            InstructionRefused::class,
        );
    }

    /**
     * An instruction the agent wrote.
     */
    private function proposedBy(Actor $agent): UserInstruction
    {
        $data = CreateUserInstructionData::new('Language', 'Write in English.');
        $created = $this->asActor($agent, fn () => $this->dispatch(new CreateUserInstructionCommand($data)));

        return UserInstruction::query()->findOrFail($created->id);
    }

    /**
     * The instructions of users the actor follows.
     *
     * @return list<mixed>
     */
    private function followedBy(Actor $actor): array
    {
        return $this->app->make(UserInstructionSource::class)->instructionsFor($actor);
    }
}
