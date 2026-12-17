<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\ExecDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Exceptions\DriverSettingRefused;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;

#[CommandTest(SwitchAgentAccountCommand::class)]
final class SwitchAgentAccountTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The colour.
     */
    private const string COLOUR = 'The door is green.';

    public function test_the_agent_stays_the_same_on_another_program(): void
    {
        $this->actor();

        $agent = $this->claudeAgent();
        $accountId = $this->codexAccount('Work');

        $this->recordEvents();

        $switched = $this->dispatch(new SwitchAgentAccountCommand($agent->id, $accountId, self::luna()));

        $this->assertSame([
            $agent->actorId,
            $agent->name,
            $agent->number,
        ], [
            $switched->actorId,
            $switched->name,
            $switched->number,
        ]);

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $accountId,
            'driver' => ExecDriver::key(),
            'model' => 'gpt-6-luna',
        ]);

        $this->assertRaised(AgentUpdated::class);
    }

    public function test_a_model_the_new_program_does_not_have_is_refused(): void
    {
        $this->actor();

        $agent = $this->claudeAgent();
        $data = SwitchAgentAccountData::from(['model' => 'haiku', 'effort' => 'low']);
        $command = new SwitchAgentAccountCommand($agent->id, $this->codexAccount('Work'), $data);

        $this->assertThrows(fn () => $this->dispatch($command), DriverSettingRefused::class);
        $this->assertDatabaseHas('agents', ['id' => $agent->id, 'driver' => StreamJsonDriver::key()]);
    }

    public function test_an_agent_in_a_terminal_is_refused_an_account_it_cannot_work_on_there(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();
        $command = new SwitchAgentAccountCommand($agent->id, $this->codexAccount('Work'), self::luna());

        $this->assertThrows(fn () => $this->dispatch($command), AgentRefused::class);
        $this->assertDatabaseHas('agents', ['id' => $agent->id, 'driver' => TerminalDriver::key()]);
    }

    public function test_a_handover_moves_an_agent_in_a_terminal_to_the_journals_own_driver(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();
        $accountId = $this->codexAccount('Work');
        $data = SwitchAgentAccountData::from(['model' => 'gpt-6-luna', 'effort' => 'low', 'isHandover' => true]);

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $accountId, $data));

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $accountId,
            'driver' => ExecDriver::key(),
        ]);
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

        $this->assertDatabaseHas('agents', ['id' => $agent->id, 'account_id' => $accountId]);
    }

    public function test_the_new_program_gets_the_chat_once_and_the_old_one_only_what_came_after(): void
    {
        Queue::fake();

        $user = $this->actor();
        $agent = $this->claudeAgent();
        $actor = $this->domain(ActorsApi::class)->findOrFail($agent->actorId);
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $actor]);

        $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Hello.']));

        $this->asActor($actor, fn () => $inboxes->read($inbox->id, $inboxes->unreadMessageIdsOf($inbox->id, $actor)));
        $this->workInRun($actor, InboxSubject::of($inbox->id));

        $this->assertStringNotContainsString('Hello.', $this->startOf($actor));

        $this->recordSession($actor, StreamJsonDriver::class, 'claude-1', None::create());

        $accountId = $this->domain(AgentsApi::class)->findOrFail($agent->id)->account_id;

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $this->codexAccount('Work'), self::luna()));

        $this->assertStringContainsString('Hello.', $this->startOf($actor));

        $this->travel(1)->minutes();

        $this->asActor($actor, fn () => $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => self::COLOUR])));
        $this->recordSession($actor, ExecDriver::class, 'codex-1', None::create());

        $this->assertStringNotContainsString(self::COLOUR, $this->startOf($actor));

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $accountId, SwitchAgentAccountData::from([
            'model' => 'haiku',
            'effort' => 'low',
        ])));

        $missed = $this->startOf($actor);

        $this->assertStringContainsString(self::COLOUR, $missed);
        $this->assertStringNotContainsString('Hello.', $missed);
    }

    /**
     * What the agent is told as its turn starts.
     */
    private function startOf(Actor $actor): string
    {
        $call = new HookCall('SessionStart', '', None::create(), [], ToolType::Other, None::create());

        return $this->asActor($actor, fn (): string => $this->dispatch(new ListenHookCommand($actor->getKey(), $call))->context);
    }

    /**
     * @return SwitchAgentAccountData
     */
    private static function luna(): SwitchAgentAccountData
    {
        return SwitchAgentAccountData::from(['model' => 'gpt-6-luna', 'effort' => 'low']);
    }

    /**
     * @return AgentResource
     */
    private function claudeAgent(): AgentResource
    {
        $actors = $this->domain(ActorsApi::class);
        $actor = $actors->findOrFail($actors->create()->id);

        return $this->domain(AgentsApi::class)->create($actor, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));
    }

    /**
     * An agent working in a terminal on the machine's own login.
     */
    private function terminalAgent(): AgentResource
    {
        $actors = $this->domain(ActorsApi::class);
        $actor = $actors->findOrFail($actors->create()->id);

        return $this->domain(AgentsApi::class)->create($actor, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => TerminalDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));
    }
}
