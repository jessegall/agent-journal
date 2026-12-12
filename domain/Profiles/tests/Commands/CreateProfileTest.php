<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Events\ProfileCreated;
use Domain\Profiles\Exceptions\ProfileRefused;

#[Tests(CreateProfileCommand::class)]
final class CreateProfileTest extends EngineTestCase
{
    public function test_a_profile_gets_the_next_number(): void
    {
        $this->recordEvents();
        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateProfileCommand($authenticatedActorId, CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ])));

        $second = $this->dispatch(new CreateProfileCommand($authenticatedActorId, CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ])));

        $this->assertSame('Worker', $first->name);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(ProfileCreated::class, fn (ProfileCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_name_is_refused(): void
    {
        $command = new CreateProfileCommand($this->actor()->getKey(), CreateProfileData::from([
            'name' => '  ',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ProfileRefused::class);
        $this->assertDatabaseCount('profiles', 0);
    }
}
