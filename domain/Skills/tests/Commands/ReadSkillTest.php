<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillRead;

#[CommandTest(ReadSkillCommand::class)]
final class ReadSkillTest extends EngineTestCase
{
    private const string BODY = '# Messages';

    public function test_opening_a_skill_records_its_reader_once_and_gives_its_body(): void
    {
        $this->actor();

        $skill = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: self::BODY,
                ),
            ),
        );

        $reader = $this->newActor();

        $this->recordEvents();

        $opened = $this->asActor($reader, fn () => $this->dispatch(new ReadSkillCommand($skill->id)));

        $this->asActor($reader, fn () => $this->dispatch(new ReadSkillCommand($skill->id)));

        $this->assertSame(self::BODY, $opened->body);
        $this->assertDatabaseCount('skill_readers', 1);
        $this->assertRaised(SkillRead::class, fn (SkillRead $event) => $event->readerId === $reader->actorId());
    }
}
