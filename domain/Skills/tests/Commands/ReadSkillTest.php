<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Http\Live\LiveGroup;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Commands\ReadSkill\ReadSkillHandler;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillRead;
use Mockery;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadSkillCommand::class)]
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
        $this->assertSame([], LiveGroup::broadcastNamesOf(new SkillRead($skill->id, $reader->actorId(), 'Messages')));
    }

    public function test_a_skill_that_cannot_be_linked_to_its_reader_stays_unread(): void
    {
        $this->actor();

        $data = CreateSkillData::new(name: 'Messages', description: 'Read before answering.', body: self::BODY);
        $skill = $this->dispatch(new CreateSkillCommand($data));

        $agents = Mockery::mock(AgentsApi::class);

        $agents->shouldReceive('linkRecord')->andThrow(new RuntimeException('no link'));

        $this->app->when(ReadSkillHandler::class)->needs(AgentsApi::class)->give(static fn () => $agents);

        $this->recordEvents();

        $this->assertThrows(fn () => $this->dispatch(new ReadSkillCommand($skill->id)), RuntimeException::class);
        $this->assertNotRaised(SkillRead::class);
    }
}
