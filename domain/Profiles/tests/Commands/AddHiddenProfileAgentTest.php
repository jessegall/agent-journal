<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Commands\CreateHiddenProfile\CreateHiddenProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Events\ProfileAgentAdded;
use Domain\Profiles\ProfilesApi;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[CommandTest(AddHiddenProfileAgentCommand::class)]
final class AddHiddenProfileAgentTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string KEY = 'editor';

    public function test_the_agent_works_by_the_hidden_profile_of_the_key(): void
    {
        $this->actor();

        $data = CreateProfileData::new('Editor', new ClaudeAccountProvider(), 'sonnet', 'Edit the script.');

        $hidden = $this->dispatch(new CreateHiddenProfileCommand(self::KEY, $data));
        $agent = $this->agentActor();

        $this->recordEvents();

        $this->dispatch(new AddHiddenProfileAgentCommand(self::KEY, $agent->getKey()));

        $this->assertSame($hidden->id, $this->domain(ProfilesApi::class)->forAgent($agent->getKey())->get()->id);

        $this->assertRaised(
            ProfileAgentAdded::class,
            static fn (ProfileAgentAdded $event): bool => $event->actorId === $agent->getKey(),
        );
    }

    public function test_a_key_without_a_hidden_profile_is_refused(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->assertThrows(
            fn () => $this->dispatch(new AddHiddenProfileAgentCommand(self::KEY, $agent->getKey())),
            ModelNotFoundException::class,
        );

        $this->assertDatabaseCount('agent_profiles', 0);
    }
}
