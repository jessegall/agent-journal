<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Codex\RelayDriver;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Mcp\JournalServer;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\Terminals\Commands\PrepareMachineChat\PrepareMachineChatCommand;
use Domain\Terminals\Enums\MachineStatus;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PrepareMachineChatCommand::class)]
final class PrepareMachineChatTest extends EngineTestCase
{
    use OffersMachines;
    use SeedsAccounts;
    use SeedsStorage;
    use StartsTerminalChats;

    public function test_new_chat_offers_and_uses_the_users_machine(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $this->actor();
        $project = $this->readyProject()->id;
        $machine = $this->onlineMachine('Laptop 2');

        $this->get(route('chats.new'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('form.machines', 1)
            ->where('form.machines.0.name', 'Laptop 2')
            ->where('form.machines.0.drivers', ['codex'])
            ->where('form.machines.0.reason', null));

        $response = $this->post('/chats', [
            'body' => 'Check the fixtures.',
            'label' => 'Fixture review',
            'account' => $this->codexAccount('Work'),
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'project' => $project,
            'machine' => 'Laptop 2',
        ]);

        $copy = MachineAgent::query()->onMachine($machine->id)->sole();
        $chat = TerminalChat::query()->whereKey($copy->terminal_chat_id)->firstOrFail();
        $runs = $this->app->make(DriverRunStore::class);

        $response->assertRedirect(route('chats.show', $chat->inbox_id));
        $this->assertSame($project, $copy->project_id);
        $this->assertTrue($chat->parent_actor_id->isEmpty());
        $this->assertSame(RelayDriver::class, $runs->findById($copy->run_id)->get()->driver);
        Queue::assertPushed(PackProjectBundle::class);
    }

    public function test_new_chat_keeps_a_machine_that_is_offline_in_the_list_and_says_so(): void
    {
        $this->actor();
        $this->onlineMachine('Laptop 2');
        $this->offerMachine();

        $this->travel(1)->hours();

        $this->get(route('chats.new'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('form.machines', 1)
            ->where('form.machines.0.name', 'Laptop 2')
            ->where('form.machines.0.reason', MachineStatus::Offline->label()));
    }

    public function test_chats_create_places_the_new_conversation_on_the_named_machine(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $parent = $this->startedChat();
        $current = TerminalChat::query()->forRun($parent->id)->firstOrFail();
        $project = $this->readyProject()->id;
        $machine = $this->onlineMachine('Laptop 2');
        $agent = $this->app->make(ActorResolver::class)->actorOf($parent->actorId);

        $this->asActor($agent, function () use ($agent, $current, $project): void {
            $this->workInRun($agent, $current->inbox_id);

            JournalServer::tool(StartChatTool::class, [
                'title' => 'Fixture review',
                'message' => 'Check the fixtures.',
                'project' => $project,
                'machine' => 'Laptop 2',
            ])->assertHasNoErrors();
        });

        $copy = MachineAgent::query()->onMachine($machine->id)->sole();
        $chat = TerminalChat::query()->whereKey($copy->terminal_chat_id)->firstOrFail();

        $this->assertSame($project, $chat->project_id);
        $this->assertNotSame($current->agent_actor_id, $chat->agent_actor_id);
        $this->assertTrue($chat->parent_actor_id->isEmpty());
    }
}
