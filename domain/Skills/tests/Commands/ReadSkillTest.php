<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillRead;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReadSkillCommand::class)]
final class ReadSkillTest extends EngineTestCase
{
    private const string BODY = '# Messages';

    public function test_opening_a_skill_gives_its_body_and_raises_who_read_it(): void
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

        $this->assertSame(self::BODY, $opened->body);
        $this->assertRaised(SkillRead::class, fn (SkillRead $event) => $event->readerId === $reader->actorId());
    }
}
