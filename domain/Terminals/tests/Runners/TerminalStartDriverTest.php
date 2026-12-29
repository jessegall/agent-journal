<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Runners;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\ContinuationProofData;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Dto\AtApprovedTerminal;
use Domain\Terminals\Dto\InTerminal;
use Domain\Terminals\Dto\TerminalRegistration;
use Domain\Terminals\Exceptions\TerminalChatContinuationRefused;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\TerminalStartDriver;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalStartDriver::class)]
final class TerminalStartDriverTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string SECRET = 'the-secret-of-the-terminal';

    public function test_a_new_agent_gets_one_run_on_the_program_of_a_terminal(): void
    {
        $first = $this->chatOf($this->startedChat()->id);
        $place = $this->newTerminal($first);
        $accountId = $this->agents()->findFirst(AgentFilters::forActors($first->agent_actor_id))->get()->accountId;

        $started = $this->asActor($first->owner_id, fn (): StartedAgent => $this->startAt($place, $accountId));

        $run = DriverRun::query()->findOrFail($started->runId->get());
        $chat = $this->chatOf($run->id);

        $this->assertSame(TerminalDriver::class, $started->agent->driver);
        $this->assertSame([$started->agent->actorId, $first->owner_id], [$chat->agent_actor_id, $chat->owner_id]);
        $this->assertTrue($started->conversation()->runId->isSameAs($started->runId));
        $this->assertFalse($started->mayRunTurn);
        $this->assertDatabaseCount('driver_runs', 2);
    }

    public function test_a_new_agent_without_an_account_is_refused(): void
    {
        $first = $this->chatOf($this->startedChat()->id);
        $choice = new AgentChoice(new CodexAccountProvider(), 'gpt-6-luna', 'low');

        $this->assertThrows(
            fn () => $this->agents()->start($this->newTerminal($first), $choice, 'Talk'),
            ValidationException::class,
        );

        $this->assertDatabaseCount('agents', 1);
    }

    public function test_the_place_of_one_chat_starts_no_agent_of_another(): void
    {
        $allowed = $this->allowedChat();
        $other = $this->startedChat('another-token', 'd4e5f6');
        $agent = $this->agents()->findFirst(AgentFilters::forActors($other->actorId))->get();
        $place = $this->allowedTerminal($allowed);

        $this->assertThrows(
            fn () => $this->agents()->resume($place, $agent->id, $allowed->inbox_id),
            static fn (TerminalChatRefused $refused): bool => $refused->refusal === 'terminal_chat.changed',
        );

        $this->assertDatabaseCount('driver_runs', 2);
    }

    public function test_a_proof_nobody_allowed_leaves_no_run(): void
    {
        $chat = $this->allowedChat();
        $agent = $this->agents()->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $place = $this->allowedTerminal($chat, 'a-guess');

        $this->assertThrows(
            fn () => $this->agents()->resume($place, $agent->id, $chat->inbox_id),
            TerminalChatContinuationRefused::class,
        );

        $this->assertSame($chat->driver_run_id, $chat->fresh()->driver_run_id);
        $this->assertDatabaseCount('driver_runs', 1);
    }

    /**
     * A new Codex agent at the place, on the account.
     */
    private function startAt(AgentPlace $place, string $accountId): StartedAgent
    {
        return $this->agents()->start(
            $place,
            new AgentChoice(new CodexAccountProvider(), 'gpt-6-luna', 'low'),
            'Talk',
            new Some($accountId),
        );
    }

    /**
     * Another terminal in the project of the chat.
     */
    private function newTerminal(TerminalChat $chat): InTerminal
    {
        return new InTerminal(
            $chat->project->asResource(),
            CreateTerminalChatData::new('d4e5f6'),
            DriverRun::hashOf('another-token'),
            new TerminalRegistration('a-digest'),
        );
    }

    /**
     * The terminal that shows the secret for the chat.
     */
    private function allowedTerminal(TerminalChat $chat, string $secret = self::SECRET): AtApprovedTerminal
    {
        return new AtApprovedTerminal(
            $chat->id,
            $chat->project->asResource(),
            DriverRun::hashOf('a-new-token'),
            ContinuationProofData::new(hash('sha256', $secret), $chat->version),
            new TerminalRegistration('a-digest'),
        );
    }

    /**
     * The chat of a closed terminal, whose owner allowed the one with the secret to go on with it.
     */
    private function allowedChat(): TerminalChat
    {
        $chat = $this->chatOf($this->startedChat()->id);

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $request = RequestTerminalChatContinuationData::new('ABC123', hash('sha256', self::SECRET), 'laptop');

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $request));

        $allowed = AllowTerminalChatContinuationData::new($chat->fresh()->continue_code->get());

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $allowed));

        return $chat->fresh();
    }

    /**
     * The chat of the run.
     */
    private function chatOf(string $runId): TerminalChat
    {
        return TerminalChat::query()->forRun($runId)->firstOrFail();
    }

    private function agents(): AgentsApi
    {
        return $this->domain(AgentsApi::class);
    }
}
