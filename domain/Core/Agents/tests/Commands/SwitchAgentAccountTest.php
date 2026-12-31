<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\RelayDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Exceptions\DriverSettingRefused;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Events\AgentAccountChosen;
use Domain\Core\Agents\Events\AgentSwitched;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Messages\TakeoverTextWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\OpensTerminalAgents;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SwitchAgentAccountCommand::class)]
final class SwitchAgentAccountTest extends EngineTestCase
{
    use OpensTerminalAgents;
    use RecordsNativeChildren;
    use SeedsInbox;

    private const string COLOUR = 'The door is green.';

    public function test_the_agent_stays_the_same_on_another_driver(): void
    {
        $this->actor();

        $agent = $this->claudeAgent();
        $accountId = $this->codexAccount('Work');

        $this->recordEvents();

        $switched = $this->dispatch(new SwitchAgentAccountCommand($agent->id, $accountId, self::luna()));

        $this->assertSame([$agent->actorId, $agent->name, $agent->number], [
            $switched->actorId,
            $switched->name,
            $switched->number,
        ]);

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $accountId,
            'driver' => AppServerDriver::key(),
            'model' => 'gpt-6-luna',
        ]);

        $this->assertRaised(AgentSwitched::class);
    }

    public function test_a_model_the_new_driver_does_not_have_is_refused(): void
    {
        $this->actor();

        $agent = $this->claudeAgent();

        $data = SwitchAgentAccountData::new('haiku', 'low');

        $command = new SwitchAgentAccountCommand($agent->id, $this->codexAccount('Work'), $data);

        $this->assertThrows(fn () => $this->dispatch($command), DriverSettingRefused::class);

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'driver' => StreamJsonDriver::key(),
        ]);
    }

    public function test_an_agent_whose_program_is_open_keeps_its_account_until_that_starts_again(): void
    {
        $this->actor();

        $agent = $this->agentInTerminal();

        $this->recordEvents();

        $accountId = $this->chosenAccountFor($agent);
        $kept = Agent::query()->findOrFail($agent->id);

        $this->assertSame([$agent->accountId, 'haiku'], [$kept->account_id, $kept->model->key()]);
        $this->assertSame($accountId, $kept->next_choice->get()->accountId);
        $this->assertRaised(AgentAccountChosen::class);
        $this->assertNotRaised(AgentSwitched::class);
    }

    public function test_an_agent_of_a_closed_terminal_that_works_changes_at_once(): void
    {
        $agent = $this->terminalAgent();
        $tokenHash = DriverRun::hashOf('relay-token');
        $type = DriverRunType::Terminal;

        $this->dispatch(new CreateDriverRunCommand($agent->actorId, 'chat', $tokenHash, RelayDriver::class, $type));

        $accountId = $this->chosenAccountFor($agent);
        $changed = Agent::query()->findOrFail($agent->id);

        $this->assertSame($accountId, $changed->account_id);
        $this->assertTrue($changed->next_choice->isEmpty());
    }

    public function test_choosing_the_account_it_works_on_undoes_the_choice(): void
    {
        $this->actor();

        $agent = $this->agentInTerminal();

        $this->chosenAccountFor($agent);

        $own = SwitchAgentAccountData::new('haiku', 'low');

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $agent->accountId, $own));

        $kept = Agent::query()->findOrFail($agent->id);

        $this->assertSame($agent->accountId, $kept->account_id);
        $this->assertTrue($kept->next_choice->isEmpty());
    }

    public function test_an_agent_in_a_terminal_is_refused_an_account_it_cannot_work_on_there(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();
        $command = new SwitchAgentAccountCommand($agent->id, $this->codexAccount('Work'), self::luna());

        $this->assertThrows(fn () => $this->dispatch($command), AgentRefused::class);

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'driver' => TerminalDriver::key(),
        ]);
    }

    public function test_a_native_child_is_refused_another_account(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));
        $command = new SwitchAgentAccountCommand($child->id, $this->codexAccount('Other'), self::luna());

        $this->assertThrows(fn () => $this->dispatch($command), AgentRefused::class);
    }

    public function test_a_handover_moves_an_agent_in_a_terminal_to_the_journals_own_driver(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();
        $accountId = $this->codexAccount('Work');

        $data = SwitchAgentAccountData::new('gpt-6-luna', 'low', true);

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $accountId, $data));

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $accountId,
            'driver' => AppServerDriver::key(),
        ]);
    }

    public function test_only_a_choice_a_user_makes_is_kept_as_made_by_hand(): void
    {
        $this->actor();

        $moved = $this->claudeAgent();
        $picked = $this->claudeAgent();
        $waiting = $this->agentInTerminal();
        $automatic = SwitchAgentAccountData::new('gpt-6-luna', 'low', isAutomatic: true);

        $this->dispatch(new SwitchAgentAccountCommand($moved->id, $this->codexAccount('Spare'), $automatic));
        $this->dispatch(new SwitchAgentAccountCommand($picked->id, $this->codexAccount('Work'), self::luna()));
        $this->chosenAccountFor($waiting);

        $this->assertFalse(Agent::query()->findOrFail($moved->id)->is_choice_by_hand);
        $this->assertTrue(Agent::query()->findOrFail($picked->id)->is_choice_by_hand);
        $this->assertTrue(Agent::query()->findOrFail($waiting->id)->is_choice_by_hand);
    }

    public function test_picking_the_choice_it_has_is_kept_as_made_by_hand_and_switches_nothing(): void
    {
        $this->actor();

        $agent = $this->claudeAgent();
        $same = SwitchAgentAccountData::new($agent->model->key(), $agent->effort->key());

        $this->recordEvents();

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $agent->accountId, $same));

        $this->assertTrue(Agent::query()->findOrFail($agent->id)->is_choice_by_hand);
        $this->assertNotRaised(AgentSwitched::class);
    }

    public function test_the_form_of_the_agent_names_the_account(): void
    {
        $this->actor();

        $agent = $this->claudeAgent();
        $accountId = $this->codexAccount('Work');

        $this->from('/agents')->post(ReaderActionAddress::of(SwitchAgentAccountCommand::class, $agent->id), [
            'account' => $accountId,
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ])->assertRedirect('/agents');

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $accountId,
        ]);
    }

    public function test_the_new_driver_gets_the_chat_once_and_the_old_one_only_what_came_after(): void
    {
        Queue::fake();

        $user = $this->actor();
        $agent = $this->claudeAgent();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agent]);

        $message = $inboxes->send($inbox->id, 'Hello.');

        $this->asActor($agent, fn () => $inboxes->read([$inbox->id], [$message->id => $message->version]));
        $this->workInRun($agent, $inbox->id);

        $this->assertStringNotContainsString('Hello.', $this->startOf($agent));

        // A session keeps the second it ended in, and a message its moment within that second.
        $this->travel(1)->minutes();

        $this->recordSession($agent, StreamJsonDriver::class, 'claude-1', None::create());

        $accountId = $this->domain(AgentsApi::class)->findOrFailById($agent->id)->accountId;

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $this->codexAccount('Work'), self::luna()));

        $this->assertStringContainsString('Hello.', $this->startOf($agent));

        $this->travel(1)->minutes();

        $this->asActor($agent, fn () => $inboxes->send($inbox->id, self::COLOUR));
        $this->recordSession($agent, AppServerDriver::class, 'codex-1', None::create());

        $this->assertStringNotContainsString(self::COLOUR, $this->startOf($agent));

        $this->dispatch(
            new SwitchAgentAccountCommand($agent->id, $accountId, SwitchAgentAccountData::new('haiku', 'low')),
        );

        $missed = $this->startOf($agent);

        $this->assertStringContainsString(self::COLOUR, $missed);
        $this->assertStringNotContainsString('Hello.', $missed);
    }

    /**
     * What the agent reads in its overview as its turn starts.
     */
    private function startOf(Actor $actor): string
    {
        $inboxId = $this->domain(InboxesApi::class)->findMessages(
            MessageFilters::all()->forActor($actor)->first(1),
            new MessageHeaders(),
        )
            ->firstOrFail()->inboxId;

        return $this->app->make(TakeoverTextWriter::class)->textFor($actor, $inboxId)->getOrElse('');
    }

    /**
     * @return SwitchAgentAccountData
     */
    private static function luna(): SwitchAgentAccountData
    {
        return SwitchAgentAccountData::new('gpt-6-luna', 'low');
    }

    /**
     * @return AgentResource
     */
    private function claudeAgent(): AgentResource
    {
        return $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );
    }

    /**
     * An agent working in a terminal on the machine's own login.
     */
    private function terminalAgent(): AgentResource
    {
        return $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );
    }
}
