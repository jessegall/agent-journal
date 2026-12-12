<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillCreated;
use Domain\Skills\Exceptions\SkillRefused;

#[Tests(CreateSkillCommand::class)]
final class CreateSkillTest extends EngineTestCase
{
    public function test_a_skill_gets_the_next_number(): void
    {
        $this->recordEvents();
        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateSkillCommand($authenticatedActorId, new CreateSkillData('Messages', 'Read before answering messages.', '# Messages')));
        $second = $this->dispatch(new CreateSkillCommand($authenticatedActorId, new CreateSkillData('Messages', 'Read before answering messages.', '# Messages')));

        $this->assertSame('Messages', $first->name);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(SkillCreated::class, fn (SkillCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_name_is_refused(): void
    {
        $command = new CreateSkillCommand($this->actor()->getKey(), new CreateSkillData('  ', 'Read before answering messages.', '# Messages'));

        $this->assertThrows(fn () => $this->dispatch($command), SkillRefused::class);
        $this->assertDatabaseCount('skills', 0);
    }
}
