<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Commands\ContinueTerminalChatHeadless\ContinueTerminalChatHeadlessCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RecordStartFailure\RecordStartFailureCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Support\TerminalSecret;
use Domain\Terminals\Support\WantedStarts;
use Domain\Terminals\Tests\Concerns\SignsInOnMachines;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ContinueTerminalChatHeadlessCommand::class)]
final class ContinueTerminalChatHeadlessTest extends EngineTestCase
{
    use SignsInOnMachines;
    use TakesStarts;

    public function test_the_agent_may_start_at_once_and_its_machine_is_told(): void
    {
        [, $chat] = $this->closedChat();

        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));

        $this->assertTrue($chat->fresh()->canStartAgain());
        $this->assertTrue($chat->fresh()->is_start_asked);
        $this->assertTrue($this->app->make(WantedStarts::class)->waitOn(TerminalSecret::digestOf(self::MARK)));
    }

    public function test_the_program_of_its_machine_takes_the_start_and_goes_on_with_the_same_session(): void
    {
        [$key, $chat] = $this->closedChat();
        $sessionRunId = $chat->sessionRunId();

        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));

        $this->withToken($key)
            ->postJson("/terminal/starts/{$chat->id}", $this->takingOf($chat->fresh()), $this->machineHeader())
            ->assertOk()
            ->assertJsonPath('previousRun', strtolower($sessionRunId));

        $started = $chat->fresh();

        $this->assertSame($chat->inbox_id, $started->inbox_id);
        $this->assertSame($chat->agent_actor_id, $started->agent_actor_id);
        $this->assertTrue($started->runs_without_terminal);
        $this->assertFalse($started->is_start_asked);
    }

    public function test_an_earlier_failed_start_is_tried_again(): void
    {
        [$key, $chat] = $this->closedChat();

        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));
        $this->withToken($key)
            ->postJson("/terminal/starts/{$chat->id}", $this->takingOf($chat->fresh()), $this->machineHeader())
            ->assertOk();
        $this->dispatch(new RecordStartFailureCommand($chat->id, 'no'));
        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));

        $this->assertTrue($chat->fresh()->start_failure->isEmpty());
        $this->assertTrue($chat->fresh()->canStartAgain());
    }

    public function test_a_machine_service_of_the_journal_counts_as_the_machine_being_there(): void
    {
        [, $chat] = $this->closedChat(isHere: false);
        $folder = config('journal.updates.folder').'/starts-service';
        $files = new Filesystem();

        $files->ensureDirectoryExists($folder);
        $files->put($folder.'/'.TerminalSecret::digestOf(self::MARK), "\n");

        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));

        $this->assertTrue($chat->fresh()->is_start_asked);
        $files->deleteDirectory($folder);
    }

    public function test_a_known_machine_that_is_not_here_gives_way_to_the_journals_own(): void
    {
        [, $chat] = $this->closedChat(isHere: false);
        $folder = config('journal.updates.folder').'/starts-service';
        $own = TerminalSecret::digestOf('fedcba9876543210fedcba9876543210');
        $files = new Filesystem();

        $files->ensureDirectoryExists($folder);
        $files->put($folder.'/'.$own, "\n");

        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));
        $files->deleteDirectory($folder);

        $this->assertSame($own, $chat->fresh()->machine_mark->get());
    }

    public function test_a_chat_whose_machine_was_never_noted_goes_on_on_the_journals_own(): void
    {
        [$key, $chat] = $this->closedChat(isHere: false, isKnown: false);
        $folder = config('journal.updates.folder').'/starts-service';
        $files = new Filesystem();

        $files->ensureDirectoryExists($folder);
        $files->put($folder.'/'.TerminalSecret::digestOf(self::MARK), "\n");

        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));
        $files->deleteDirectory($folder);

        $this->withToken($key)
            ->postJson("/terminal/starts/{$chat->id}", $this->takingOf($chat->fresh()), $this->machineHeader())
            ->assertOk();

        $this->assertTrue($chat->fresh()->runs_without_terminal);
    }

    public function test_a_chat_whose_machine_was_never_noted_is_refused_without_a_machine_of_the_journal(): void
    {
        [, $chat] = $this->closedChat(isKnown: false);

        $this->expectExceptionMessage(__('terminals.chat_notice.headless_unknown_machine'));

        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));
    }

    #[TestWith(['away', 'headless_machine_offline'])]
    #[TestWith(['signed_out', 'headless_signed_out'])]
    public function test_it_is_refused_with_why_it_cannot_go_on(string $case, string $text): void
    {
        [, $chat] = $this->closedChat(isHere: $case !== 'away');

        if ($case === 'signed_out') {
            $this->moveToSignedOutAccount($chat);
        }

        $this->expectExceptionMessage(__("terminals.chat_notice.{$text}"));

        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));
    }

    public function test_a_chat_whose_terminal_is_open_is_never_started_beside(): void
    {
        [, $chat] = $this->closedChat(isClosed: false);

        $this->expectException(DomainRefusal::class);

        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));
    }

    /**
     * Moves the agent of the chat to an account of the journal whose token is then gone.
     */
    private function moveToSignedOutAccount(TerminalChat $chat): void
    {
        $accountId = $this->claudeAccount('Work');
        $agents = $this->domain(AgentsApi::class);
        $agent = $agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();

        $agents->switchAccount($agent->id, $accountId, $agent->model->key(), $agent->effort->key(), isHandover: true);

        $login = json_encode(['claudeAiOauth' => ['accessToken' => 'no-setup-token']], JSON_THROW_ON_ERROR);

        $this->app->make(LoginFileWriter::class)->write($accountId, new ClaudeAccountProvider(), $login);
    }

    /**
     * The key of a linked folder of the owner, and their chat on the machine of the mark, its terminal closed just now.
     *
     * @return array{string, TerminalChat}
     */
    private function closedChat(bool $isClosed = true, bool $isHere = true, bool $isKnown = true): array
    {
        $key = $this->linkedFolderKey($this->actor(), '/Users/someone/journal');

        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'claude',
            'name' => 'Grace',
            'model' => 'haiku',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf('a-terminal-token'),
            'start' => 'a1b2c3',
        ])->assertOk();

        $chat = TerminalChat::query()->sole();

        if ($isKnown) {
            $this->dispatch(new RecordTerminalMachineCommand($chat->id, TerminalSecret::digestOf(self::MARK)));
        }

        if ($isClosed) {
            $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        }

        if ($isHere) {
            $this->app->make(MachinePresence::class)->note(TerminalSecret::digestOf(self::MARK));
        }

        return [$key, $chat->fresh()];
    }
}
