<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Events\ProfileAgentAdded;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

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

    public function test_an_agent_keeps_the_profile_it_has(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $worker = $this->profile();
        $reviewer = $this->profile(['name' => 'Reviewer']);

        $this->dispatch(new AddProfileAgentCommand($worker->id, $agent->actorId()));

        $this->assertThrows(
            fn () => $this->dispatch(new AddProfileAgentCommand($reviewer->id, $agent->actorId())),
            ProfileRefused::class,
            __('profiles.refused.chosen_once', ['name' => $worker->name]),
        );

        $this->assertSame($worker->id, Profile::query()->forAgent($agent->actorId())->sole()->id);
    }

    public function test_the_profile_an_agent_has_is_added_once(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $profile = $this->profile();

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));
        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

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
