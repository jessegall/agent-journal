<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Jobs\EndLostProgramRun;
use Domain\Terminals\Jobs\EndQuietTerminalRun;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LostPrograms;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Support\TerminalExpiryClock;
use Domain\Terminals\Support\TerminalSecret;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(LostPrograms::class)]
final class LostProgramsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use OffersMachines;
    use StartsTerminalChats;

    private const string MACHINE = '0123456789abcdef0123456789abcdef';

    public function test_a_program_records_its_machine_start_on_a_chat_with_a_known_machine(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MACHINE));
        $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MACHINE, machineStart: new Some('boot-42')));

        $this->assertSame('boot-42', $chat->fresh()->machine_start->get());
    }

    public function test_a_new_machine_start_ends_an_older_run_at_its_first_sign(): void
    {
        $machineMark = TerminalSecret::digestOf(self::MACHINE);
        $oldRun = $this->startedChat('old-terminal-token', 'a1b2c3');
        $old = TerminalChat::query()->forRun($oldRun->id)->sole();

        $this->dispatch(new RecordTerminalMachineCommand($old->id, $machineMark, machineStart: new Some('old-1')));

        $this->travel(2)->seconds();

        $command = new RegisterTerminalSessionCommand(
            $old->project_id,
            TerminalAgentData::new('Grace', 'gpt-6-luna', 'low'),
            DriverRun::hashOf('new-terminal-token'),
            new CodexAccountProvider(),
            CreateTerminalChatData::new('b2b2b2'),
        );

        $newRun = $this->asActor($old->owner_id, fn () => $this->dispatch($command));

        $this->withToken('new-terminal-token')->withHeaders([
            'Journal-Machine-Mark' => self::MACHINE,
            'Journal-Machine-Start' => 'new-2',
        ])->post(route('terminals.processes'))->assertSuccessful();

        $this->assertTrue($this->hasEnded($old));
        $this->assertFalse(DriverRun::query()->findOrFail($newRun->id)->is_ended);

        $this->withToken('old-terminal-token')->post(route('terminals.processes'))->assertUnauthorized();
        $this->assertFalse(DriverRun::query()->findOrFail($newRun->id)->is_ended);

        $queries = $this->queriesOn('terminal_chats', fn () => $this->withToken('new-terminal-token')
            ->post(route('terminals.processes'))->assertSuccessful());

        $restartQueries = array_filter($queries, str_contains(?, 'machine_start'));

        $this->assertCount(0, $restartQueries);

        $this->travel(1)->day();

        $queries = $this->queriesOn('terminal_chats', fn () => $this->withToken('new-terminal-token')
            ->post(route('terminals.processes'))->assertSuccessful());

        $restartQueries = array_filter($queries, str_contains(?, 'machine_start'));

        $this->assertCount(0, $restartQueries);
    }

    public function test_a_machine_start_from_another_owner_keeps_the_old_run(): void
    {
        $machineMark = TerminalSecret::digestOf(self::MACHINE);
        $oldRun = $this->startedChat('old-terminal-token', 'a1b2c3');
        $old = TerminalChat::query()->forRun($oldRun->id)->sole();

        $this->dispatch(new RecordTerminalMachineCommand($old->id, $machineMark, machineStart: new Some('old-1')));
        $this->travel(2)->seconds();
        $this->startedChat('new-terminal-token', 'b2b2b2');

        $this->withToken('new-terminal-token')->withHeaders([
            'Journal-Machine-Mark' => self::MACHINE,
            'Journal-Machine-Start' => 'new-2',
        ])->post(route('terminals.processes'))->assertSuccessful();

        $this->assertFalse($this->hasEnded($old));
    }

    public function test_a_late_first_sign_from_an_old_run_does_not_end_the_new_run(): void
    {
        $machineMark = TerminalSecret::digestOf(self::MACHINE);
        $oldRun = $this->startedChat('old-terminal-token', 'a1b2c3');
        $old = TerminalChat::query()->forRun($oldRun->id)->sole();

        $this->dispatch(new RecordTerminalMachineCommand($old->id, $machineMark));

        $this->travel(2)->seconds();

        $command = new RegisterTerminalSessionCommand(
            $old->project_id,
            TerminalAgentData::new('Grace', 'gpt-6-luna', 'low'),
            DriverRun::hashOf('new-terminal-token'),
            new CodexAccountProvider(),
            CreateTerminalChatData::new('b2b2b2'),
        );

        $newRun = $this->asActor($old->owner_id, fn () => $this->dispatch($command));
        $new = TerminalChat::query()->forRun($newRun->id)->sole();

        $this->dispatch(new RecordTerminalMachineCommand($new->id, $machineMark, machineStart: new Some('new-2')));

        $this->withToken('old-terminal-token')->withHeaders([
            'Journal-Machine-Mark' => self::MACHINE,
            'Journal-Machine-Start' => 'old-1',
        ])->post(route('terminals.processes'))->assertSuccessful();

        $this->assertFalse($this->hasEnded($new));
    }

    public function test_a_round_ends_a_quiet_program_whose_machine_has_another_that_gives_signs(): void
    {
        [$lost, $alive] = $this->twoChatsOnOneMachine();

        $this->passWithSignsOf($alive, minutes: 3);
        $this->round();

        $this->assertTrue($this->hasEnded($lost));
        $this->assertFalse($this->hasEnded($alive));

        // A program that lives after all is told it ended, and starts no second one beside the new start.
        $this->withToken('a-terminal-token')->postJson('/terminal/sessions/sign')->assertUnauthorized();
    }

    public function test_a_message_ends_the_lost_program_at_once_and_wants_a_new_start(): void
    {
        [$lost, $alive] = $this->twoChatsOnOneMachine();

        $this->passWithSignsOf($alive, minutes: 3);
        $this->writeTo($lost);

        $this->assertTrue($this->hasEnded($lost));
        $this->assertTrue($lost->refresh()->start_wanted_since->isDefined());
    }

    public function test_a_machine_that_just_came_back_gives_each_program_time_for_one_sign(): void
    {
        [$lost, $alive] = $this->twoChatsOnOneMachine();

        $this->passWithoutSigns(minutes: 60);

        $this->signAs('b-terminal-token');

        Bus::fake([EndLostProgramRun::class]);

        $this->writeTo($lost);

        $this->assertFalse($this->hasEnded($lost));

        Bus::assertDispatched(
            EndLostProgramRun::class,
            static fn (EndLostProgramRun $job): bool => $job->delay === TerminalChat::SIGN_SECONDS,
        );

        $this->travel(TerminalChat::SIGN_SECONDS)->seconds();

        $this->signAs('b-terminal-token');

        $this->app->call([new EndLostProgramRun($lost->id), 'handle']);

        $this->assertTrue($this->hasEnded($lost));
        $this->assertFalse($this->hasEnded($alive));
    }

    public function test_a_program_in_the_middle_of_its_turn_keeps_its_run_and_the_chat_says_what_it_waits_for(): void
    {
        [$working, $alive] = $this->twoChatsOnOneMachine();

        $this->hook($working, 'UserPromptSubmit');

        $this->passWithSignsOf($alive, minutes: 3);
        $this->round();
        $this->writeTo($working);

        $this->assertFalse($this->hasEnded($working));
        $this->assertSame('running', $this->machineStepOf($working));
    }

    public function test_a_machine_that_is_wholly_quiet_keeps_its_ten_minutes(): void
    {
        [$first, $second] = $this->twoChatsOnOneMachine();

        $this->passWithoutSigns(minutes: TerminalChat::QUIET_MINUTES + 3);
        $this->round();

        $this->assertFalse($this->hasEnded($first));
        $this->assertFalse($this->hasEnded($second));
    }

    public function test_a_run_that_began_no_turn_keeps_its_ten_minutes(): void
    {
        [, $alive] = $this->twoChatsOnOneMachine();
        $preparing = $this->startedChat('c-terminal-token', 'c3c3c3');
        $chat = TerminalChat::query()->forRun($preparing->id)->sole();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MACHINE));

        $this->passWithSignsOf($alive, minutes: 3);
        $this->round();

        $this->assertFalse($this->hasEnded($chat));
    }

    public function test_an_agent_on_a_connected_machine_keeps_its_days(): void
    {
        // The second chat's owner is the one acting, and so the one the machine belongs to.
        [, $alive] = $this->twoChatsOnOneMachine();
        $machine = $this->onlineMachine();
        $start = $this->startOnMachine($machine, $alive->driverRun->asResource());

        $this->asActor($alive->agent_actor_id, fn () => $this->dispatch($start));

        $work = MachineAgent::query()->sole();
        $chat = TerminalChat::query()->forRun($work->run_id)->sole();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MACHINE));

        $this->passWithSignsOf($alive, minutes: 3);
        $this->round();

        $this->assertFalse(DriverRun::query()->findOrFail($work->run_id)->is_ended);
    }

    public function test_an_open_chat_costs_a_message_no_further_query(): void
    {
        [$chat] = $this->twoChatsOnOneMachine();
        $reader = $this->domain(LostPrograms::class);

        $this->assertSame([], $this->queriesOn('terminal_chats', fn () => $reader->isLost($chat->asResource())));
    }

    /**
     * Two chats whose programs run on one machine, each in a turn.
     *
     * @return array{TerminalChat, TerminalChat}
     */
    private function twoChatsOnOneMachine(): array
    {
        $chats = [];

        foreach (['a-terminal-token' => 'a1b2c3', 'b-terminal-token' => 'b2b2b2'] as $token => $startCode) {
            $run = $this->startedChat($token, $startCode);
            $chat = TerminalChat::query()->forRun($run->id)->sole();

            $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MACHINE));

            $this->hook($chat, 'UserPromptSubmit');
            $this->hook($chat, 'Stop');

            $chats[] = $chat->refresh();
        }

        $this->note();

        return $chats;
    }

    private function hook(TerminalChat $chat, string $event): void
    {
        $call = new HookCall($event, [], ToolType::Other);

        $this->dispatch(new ReceiveHookCallCommand($chat->driver_run_id, $call));
    }

    private function machineStepOf(TerminalChat $chat): string
    {
        $start = AgentStart::query()->forActorId($chat->agent_actor_id)->inInbox($chat->inbox_id)->firstOrFail();

        $step = $start->steps->toCollection()
            ->firstOrFail(static fn (StartProgressData $progress): bool => $progress->step->is(StartStep::WaitForMachine));

        return $step->status->value;
    }

    /**
     * Passes the time while the journal watches and only the program of the second chat gives its signs.
     */
    private function passWithSignsOf(TerminalChat $alive, int $minutes): void
    {
        for ($i = 0; $i < $minutes * 2; $i++) {
            $this->travel(TerminalChat::SIGN_SECONDS)->seconds();
            $this->domain(TerminalExpiryClock::class)->tick();
            $this->signAs('b-terminal-token');
        }
    }

    /**
     * Passes the time while the journal watches and no program of the machine asks.
     */
    private function passWithoutSigns(int $minutes): void
    {
        for ($i = 0; $i < $minutes; $i++) {
            $this->travel(1)->minute();

            $this->domain(TerminalExpiryClock::class)->tick();
        }
    }

    private function signAs(string $token): void
    {
        $this->withToken($token)->postJson('/terminal/sessions/sign')->assertNoContent();

        $this->note();
    }

    private function note(): void
    {
        $this->domain(MachinePresence::class)->note(
            TerminalChat::query()->whereNotNull('machine_mark')->firstOrFail()->machine_mark->get(),
        );
    }

    private function writeTo(TerminalChat $chat): void
    {
        $message = new CreateMessageCommand($chat->inbox_id, CreateMessageData::new('Go on'));

        // Only somebody who may start the agent has it started by a message.
        $this->asActor($chat->owner_id, fn () => $this->dispatch($message));
    }

    private function round(): void
    {
        $this->app->call([new EndQuietTerminalRun(), 'handle']);
    }

    private function hasEnded(TerminalChat $chat): bool
    {
        return DriverRun::query()->findOrFail($chat->driver_run_id)->is_ended;
    }
}
