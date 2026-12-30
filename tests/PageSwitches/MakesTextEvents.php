<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use Domain\Instructions\Commands\ApproveUserInstruction\ApproveUserInstructionCommand;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Commands\DraftUserInstruction\DraftUserInstructionCommand;
use Domain\Instructions\Commands\MoveUserInstruction\MoveUserInstructionCommand;
use Domain\Instructions\Commands\RefuseUserInstruction\RefuseUserInstructionCommand;
use Domain\Instructions\Commands\RestoreUserInstruction\RestoreUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Tests\Support\ShipsInstructions;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\DraftSkill\DraftSkillCommand;
use Domain\Skills\Commands\ReadSkills\ReadSkillsCommand;
use Domain\Skills\Commands\RestoreSkill\RestoreSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Models\Skill;
use Generator;

/**
 * Makes what happens to a skill and to a piece of instructions happen.
 */
trait MakesTextEvents
{
    use ShipsInstructions;

    /**
     * A shipped piece of instructions that a user writes over.
     *
     * @return Generator<int, string>
     */
    private function shippedInstructionEvents(): Generator
    {
        $piece = $this->access();

        $this->rewrite($piece, 'Ask before you open a door.');

        yield 'a shipped piece gets another text';
    }

    /**
     * A skill whose every part is changed, which is read and restored, and others that are drafted and deleted.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function skillEvents(PageEvent $event): Generator
    {
        $skillId = $event->idOf('skill')->getOrCall($this->skill(...));

        yield 'a skill is made';

        $this->dispatch(new UpdateSkillCommand($skillId, UpdateSkillData::new(name: 'Another skill')));

        yield 'a skill gets another name';

        $this->dispatch(new UpdateSkillCommand($skillId, UpdateSkillData::new(description: 'Before a deploy.')));

        yield 'a skill gets another description';

        $data = UpdateSkillData::new(body: 'Third.');

        $this->dispatch(new UpdateSkillCommand($skillId, $data, isNewRevision: true));

        yield 'a skill gets another text';

        $this->dispatch(new UpdateSkillCommand($skillId, UpdateSkillData::new(isRequired: true)));

        yield 'a skill is required';

        $revision = Skill::query()->findOrFail($skillId)->revisions()->orderBy('id')->firstOrFail();

        $this->dispatch(new RestoreSkillCommand($skillId, $revision->id));

        yield 'an earlier text of a skill is restored';

        $this->dispatch(new ReadSkillsCommand([$skillId]));

        yield 'a skill is read';

        $this->dispatch(new DraftSkillCommand());

        yield 'a skill is drafted';

        $other = $this->dispatch(new CreateSkillCommand(CreateSkillData::new('Deploys', 'Before a deploy.', 'Go.')));

        yield 'another skill is made';

        $this->dispatch(new DeleteSkillCommand($other->id));

        yield 'another skill is deleted';
    }

    /**
     * A piece of instructions whose every part is changed and which is moved, beside others that are proposed by an agent.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function userInstructionEvents(PageEvent $event): Generator
    {
        $instructionId = $event->idOf('instruction')->getOrCall($this->instruction(...));

        yield 'a piece of instructions is made';

        $this->dispatch(new UpdateUserInstructionCommand(
            $instructionId,
            UpdateUserInstructionData::new(name: 'Another tone'),
        ));

        yield 'a piece of instructions gets another name';

        $bodyData = UpdateUserInstructionData::new(body: 'Third.');

        $this->dispatch(new UpdateUserInstructionCommand($instructionId, $bodyData, isNewRevision: true));

        yield 'a piece of instructions gets another text';

        $this->dispatch(new UpdateUserInstructionCommand(
            $instructionId,
            UpdateUserInstructionData::new(isEnabled: false),
        ));

        yield 'a piece of instructions is switched off';

        $revision = UserInstruction::query()->findOrFail($instructionId)->revisions()->orderBy('id')->firstOrFail();

        $this->dispatch(new RestoreUserInstructionCommand($instructionId, $revision->id));

        yield 'an earlier text of instructions is restored';

        $otherInstructionId = $this->instruction();

        yield 'another piece of instructions is made';

        $this->dispatch(new MoveUserInstructionCommand($instructionId, new Some($otherInstructionId)));

        yield 'a piece of instructions is moved';

        $this->dispatch(new DraftUserInstructionCommand());

        yield 'a piece of instructions is drafted';

        $agent = $this->app->make(ActorResolver::class)
            ->actorOf($this->agentOn($this->codexAccount("Proposer {$this->made}"))->actorId);

        foreach ([
            'approved' => true,
            'refused' => false,
        ] as $outcome => $isApproved) {
            $data = CreateUserInstructionData::new("Proposal {$outcome}", 'Say it shortly.');
            $proposal = $this->asActor($agent, fn () => $this->dispatch(new CreateUserInstructionCommand($data)));

            yield 'an agent proposes instructions';

            $decision = $isApproved
                ? new ApproveUserInstructionCommand($proposal->id)
                : new RefuseUserInstructionCommand($proposal->id);

            $this->dispatch($decision);

            yield "a proposal is {$outcome}";
        }

        $this->dispatch(new DeleteUserInstructionCommand($otherInstructionId));

        yield 'another piece of instructions is deleted';
    }
}
