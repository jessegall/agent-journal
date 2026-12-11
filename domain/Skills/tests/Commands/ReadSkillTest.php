<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Actors\KeyedActor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillRead;
use Domain\Skills\SkillsStore;

#[Tests(ReadSkillCommand::class)]
final class ReadSkillTest extends EngineTestCase
{
    private const string BODY = '# Messages';

    public function test_opening_a_skill_records_its_reader_once_and_gives_its_body(): void
    {
        $skill = $this->domain(SkillsStore::class)->create($this->actor(), new CreateSkillData('Messages', 'Read before answering messages.', self::BODY));
        $reader = KeyedActor::fresh();
        $this->recordEvents();

        $opened = $this->dispatch(new ReadSkillCommand($reader->getKey(), $skill->id));
        $this->dispatch(new ReadSkillCommand($reader->getKey(), $skill->id));

        $this->assertSame(self::BODY, $opened->body);
        $this->assertDatabaseCount('skill_readers', 1);
        $this->assertRaised(SkillRead::class, fn (SkillRead $event) => $event->readerId === $reader->getKey());
    }
}
