<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Sessions\CurrentRun;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Delegation\Support\AgentStarterResolver;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelData\Optional;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentStarterResolver::class)]
final class DispatchToTerminalTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use RecordsNativeChildren;
    use ResolvesMessages;
    use SeedsInbox;
    use SeedsToolkitImages;

    public function test_a_child_with_an_image_goes_to_a_container_which_needs_a_folder_the_journal_reaches(): void
    {
        $parent = $this->startedParent();

        $this->codexAccount('Work');

        $image = $this->createBuiltImage('Web tools');

        $this->assertThrows(fn () => $this->dispatchedInTerminal($parent, imageId: $image->id), ProjectRefused::class);

        $this->assertSame([], $this->startsOf($parent));
        $this->assertDatabaseCount('toolkit_image_choices', 0);
    }

    public function test_the_same_request_gives_the_same_receipt_after_the_settings_of_the_child_changed(): void
    {
        $parent = $this->startedParent();
        $first = $this->dispatchedInTerminal($parent, ['read', 'write']);

        $child = Agent::query()->findOrFail($first->agentId);

        $child->model = 'gpt-6.3-astra';

        $child->save();

        $profileId = (string) DB::table('profiles')->where('name', 'Critic')->value('id');
        $command = new DispatchAgentCommand($profileId, DispatchAgentData::new('Ada', 'Judge the plan.'));

        $again = $this->asActor($parent->agent_actor_id, function () use ($parent, $command): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($parent->driverRun->asResource());

            return $this->dispatch($command);
        });

        $this->assertSame(WorkspaceMode::Worktree, $first->workspaceMode);
        $this->assertEquals($first->toArray(), $again->toArray());
    }

    public function test_a_child_in_the_driver_of_a_terminal_starts_one_in_that_terminal_and_is_its_parent(): void
    {
        $terminal = $this->startedParent();
        $host = Agent::query()->forActorId($terminal->agent_actor_id)->sole()->asResource();
        $native = $this->startedChildOf($host, $terminal->driverRun->id);

        $this->dispatchedInTerminal($terminal);

        $this->startsOf($terminal);

        $profileId = (string) DB::table('profiles')->where('name', 'Critic')->value('id');
        $command = new DispatchAgentCommand($profileId, DispatchAgentData::new('Bo', 'Judge the tests.'));
        $run = $this->observedRunOf($native, $terminal->driverRun->id);

        $receipt = $this->asActor($native->actorId, function () use ($run, $command): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($run);

            return $this->dispatch($command);
        });

        $this->assertSame($native->id, $receipt->parentId);
        $this->assertSame($native->id, Agent::query()->findOrFail($receipt->agentId)->parent_id->get());
        $this->assertCount(1, $this->startsOf($terminal));

        $filters = InboxFilters::all()->withMembers()->only($receipt->inboxId);
        $chat = $this->domain(InboxesApi::class)->findMany($filters)[$receipt->inboxId];

        $this->assertContains($native->actorId, $chat->memberActorIds());
    }

    public function test_a_terminal_that_is_away_starts_no_child_in_a_container_instead(): void
    {
        $parent = $this->startedParent();

        $parent->is_connected = false;

        $parent->save();

        $this->assertThrows(
            fn () => $this->dispatchedInTerminal($parent),
            static fn (DelegationRefused $refused): bool => $refused->refusal === 'delegation.terminal_away',
        );

        $this->assertDatabaseCount('agent_assignments', 0);
    }

    /**
     * The child agent the parent dispatches from its terminal.
     *
     * @param  TerminalChat  $parent
     * @param  list<string>  $tools
     * @param  string|Optional  $imageId
     * @param  AccountProvider  $provider
     * @param  string  $model
     * @param  string  $role
     * @return DispatchedAgentData
     */
    private function dispatchedInTerminal(
        TerminalChat $parent,
        array $tools = ['read'],
        string|Optional $imageId = new Optional(),
        AccountProvider $provider = new CodexAccountProvider(),
        string $model = 'gpt-6-luna',
        string $role = 'Ada',
    ): DispatchedAgentData {
        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Critic',
            driver: $provider,
            model: $model,
            brief: 'Judge it.',
            effort: 'low',
            access: ProfileAccessData::from(['tools' => $tools]),
        )));

        $data = DispatchAgentData::new($role, 'Judge the plan.', image: $imageId);

        return $this->asActor($parent->agent_actor_id, function () use ($parent, $profile, $data): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($parent->driverRun->asResource());

            return $this->dispatch(new DispatchAgentCommand($profile->id, $data));
        });
    }
}
