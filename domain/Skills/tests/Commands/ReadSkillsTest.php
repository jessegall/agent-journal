<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Http\Live\LiveGroup;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\ReadSkills\ReadSkillsCommand;
use Domain\Skills\Commands\ReadSkills\ReadSkillsHandler;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillRead;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadSkillsCommand::class)]
final class ReadSkillsTest extends EngineTestCase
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

        [$opened] = $this->asActor($reader, fn () => $this->dispatch(new ReadSkillsCommand([$skill->id])));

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

        $this->app->when(ReadSkillsHandler::class)->needs(AgentsApi::class)->give(static fn () => $agents);

        $this->recordEvents();

        $this->assertThrows(fn () => $this->dispatch(new ReadSkillsCommand([$skill->id])), RuntimeException::class);
        $this->assertNotRaised(SkillRead::class);
    }

    public function test_the_skills_come_in_the_order_they_were_asked_for(): void
    {
        $this->actor();

        $first = $this->skillNamed('Messages');
        $second = $this->skillNamed('Tasks');

        $readings = $this->dispatch(new ReadSkillsCommand([$second, $first]));

        $this->assertSame(['Tasks', 'Messages'], array_column($readings, 'name'));
    }

    public function test_none_counts_as_read_when_one_of_them_is_gone(): void
    {
        $this->actor();

        $skillIds = [$this->skillNamed('Messages'), strtolower((string) Str::ulid())];

        $this->recordEvents();

        $this->assertThrows(fn () => $this->dispatch(new ReadSkillsCommand($skillIds)));

        $this->assertNotRaised(SkillRead::class);
    }

    private function skillNamed(string $name): string
    {
        $data = CreateSkillData::new(name: $name, description: "Read before {$name}.", body: "# {$name}");

        return $this->dispatch(new CreateSkillCommand($data))->id;
    }
}
