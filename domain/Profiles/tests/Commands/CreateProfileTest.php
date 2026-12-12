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

        $first = $this->dispatch(new CreateProfileCommand(CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ])));

        $second = $this->dispatch(new CreateProfileCommand(CreateProfileData::from([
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
        $this->actor();

        $command = new CreateProfileCommand(CreateProfileData::from([
            'name' => '  ',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ProfileRefused::class);
        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_a_folder_outside_the_project_is_refused(): void
    {
        $this->actor();

        foreach ([
            '/etc',
            'docs/../../other',
        ] as $folder) {
            $data = CreateProfileData::from([
                'name' => 'Worker',
                'program' => 'claude',
                'model' => 'sonnet',
                'brief' => '',
                'access' => ['folders' => [$folder]],
            ]);

            $this->assertThrows(fn () => $this->dispatch(new CreateProfileCommand($data)), ProfileRefused::class);
        }
    }
}
