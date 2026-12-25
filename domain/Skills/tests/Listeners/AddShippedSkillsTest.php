<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Listeners;

use App\Engine\Updates\Events\UpdateChanged;
use App\Models\User;
use Domain\Skills\Listeners\AddShippedSkills;
use Domain\Skills\Models\Skill;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(AddShippedSkills::class)]
final class AddShippedSkillsTest extends EngineTestCase
{
    public function test_an_update_writes_the_skills_the_journal_ships_once(): void
    {
        User::query()->whereKey($this->actor()->actorId())->update(['is_owner' => true]);

        $this->assertSame(0, Skill::query()->required()->count());

        $events = $this->app->make(Dispatcher::class);
        $events->dispatch(new UpdateChanged());
        $events->dispatch(new UpdateChanged());

        $this->assertSame('journal-memory', Skill::query()->required()->sole()->folder_name);
    }
}
