<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Events\ProfileAgentAdded;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

#[CommandTest(AddProfileAgentCommand::class)]
final class AddProfileAgentTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_an_agent_works_by_the_profile(): void
    {
        $this->actor();

        $profile = $this->profile();
        $agent = $this->agentActor();

        $this->recordEvents();

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $this->assertSame($profile->id, Profile::query()->forAgent($agent->actorId())->sole()->id);

        $this->assertRaised(
            ProfileAgentAdded::class,
            static fn (ProfileAgentAdded $event): bool => $event->actorId === $agent->actorId(),
        );
    }

    public function test_another_profile_replaces_the_first(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->dispatch(new AddProfileAgentCommand($this->profile()->id, $agent->actorId()));

        $reviewer = $this->profile(['name' => 'Reviewer']);

        $this->dispatch(new AddProfileAgentCommand($reviewer->id, $agent->actorId()));

        $this->assertSame($reviewer->id, Profile::query()->forAgent($agent->actorId())->sole()->id);
        $this->assertDatabaseCount('agent_profiles', 1);
    }

    public function test_an_agent_on_a_profile_the_journal_uses_itself_is_not_moved(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->hiddenProfile('editor', agentActorId: new Some($agent->actorId()));

        $this->expectExceptionObject(ProfileRefused::agentOfHidden());

        $this->dispatch(new AddProfileAgentCommand($this->profile()->id, $agent->actorId()));
    }

    public function test_an_agent_is_not_put_on_a_profile_the_journal_uses_itself(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $hidden = $this->hiddenProfile('editor');

        $this->expectExceptionObject(ProfileRefused::addedToHidden());

        $this->dispatch(new AddProfileAgentCommand($hidden->id, $agent->actorId()));
    }

    public function test_a_deleted_profile_leaves_its_agents_without_one(): void
    {
        $this->actor();

        $profile = $this->profile();
        $agent = $this->agentActor();

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $this->dispatch(new DeleteProfileCommand($profile->id));

        $this->assertTrue(Profile::query()->forAgent($agent->actorId())->doesntExist());
    }

    public function test_an_unknown_profile_is_refused(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->assertThrows(
            fn () => $this->dispatch(new AddProfileAgentCommand((string) Str::ulid(), $agent->actorId())),
            ModelNotFoundException::class,
        );
    }
}
