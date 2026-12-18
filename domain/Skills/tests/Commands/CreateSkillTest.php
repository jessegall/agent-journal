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

        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateSkillCommand(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
        ])));

        $second = $this->dispatch(new CreateSkillCommand(CreateSkillData::from([
            'name' => 'Tasks',
            'description' => 'Read before taking a task.',
            'body' => '# Tasks',
        ])));

        $this->assertSame('Messages', $first->name);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(SkillCreated::class, fn (SkillCreated $event) => $event->number === $second->number);
    }

    public function test_a_skill_whose_folder_name_another_skill_has_is_refused_whatever_its_capitals(): void
    {
        $this->actor();

        $first = $this->dispatch(new CreateSkillCommand(CreateSkillData::from([
            'name' => 'Code Review',
            'description' => 'Read before reviewing code.',
            'body' => '# Review',
        ])));

        $this->assertSame('code-review', $first->folderName);

        $this->expectExceptionObject(SkillRefused::folderTaken('code review', 'Code Review', 'code-review'));

        $this->dispatch(new CreateSkillCommand(CreateSkillData::from([
            'name' => 'code review',
            'description' => 'Read before reviewing code.',
            'body' => '# Review',
        ])));
    }

    public function test_a_blank_name_is_refused(): void
    {
        $this->actor();

        $command = new CreateSkillCommand(CreateSkillData::from([
            'name' => '  ',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('skills', 0);
    }
}
