<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillCreated;
use Domain\Skills\Exceptions\SkillRefused;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateSkillCommand::class)]
final class CreateSkillTest extends EngineTestCase
{
    public function test_a_skill_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreateSkillCommand(CreateSkillData::new('Messages', 'Read before answering messages.', '# Messages')),
        );

        $second = $this->dispatch(
            new CreateSkillCommand(CreateSkillData::new('Tasks', 'Read before taking a task.', '# Tasks')),
        );

        $this->assertSame('Messages', $first->name);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(SkillCreated::class, fn (SkillCreated $event) => $event->number === $second->number);
    }

    public function test_a_skill_whose_folder_name_another_skill_has_is_refused_whatever_its_capitals(): void
    {
        $this->actor();

        $first = $this->dispatch(
            new CreateSkillCommand(CreateSkillData::new('Code Review', 'Read before reviewing code.', '# Review')),
        );

        $this->assertSame('code-review', $first->folderName);

        $this->expectExceptionObject(SkillRefused::folderTaken('code review', 'Code Review', 'code-review'));

        $this->dispatch(
            new CreateSkillCommand(CreateSkillData::new('code review', 'Read before reviewing code.', '# Review')),
        );
    }

    public function test_a_blank_name_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(
                new CreateSkillCommand(CreateSkillData::new('  ', 'Read before answering messages.', '# Messages')),
            ),
            ValidationException::class,
        );

        $this->assertDatabaseCount('skills', 0);
    }
}
