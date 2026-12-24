<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Codex\TerminalDriver;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\InboxSubject;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\ContinuationProofData;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Exceptions\TerminalChatContinuationRefused;
use Domain\Terminals\Jobs\ResumeSubagents;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReconnectTerminalChatCommand::class)]
final class ReconnectTerminalChatTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string SECRET = 'the-secret-of-the-terminal';

    public function test_an_allowed_terminal_goes_on_with_the_same_agent_on_a_new_run(): void
    {
        $chat = $this->requestedChat();

        $data = AllowTerminalChatContinuationData::new($chat->fresh()->continue_code->get());

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $data));

        $published = AgentPublication::query()->forActors([$chat->agent_actor_id])->firstOrFail()->requested_number;
        $run = $this->dispatch(self::reconnectOf($chat, 1));
        $again = $chat->fresh();
        $publishedAgain = AgentPublication::query()->forActors(
            [$chat->agent_actor_id],
        )->firstOrFail()->requested_number;

        $this->assertSame($published + 1, $publishedAgain, 'The agent gets its instructions as they are now.');

        $this->assertSame($chat->agent_actor_id, $run->actorId);
        $this->assertSame(InboxSubject::of($chat->inbox_id), $run->subject);

        $this->assertDatabaseHas('driver_runs', [
            'id' => $run->id,
            'working_folder' => '/projects/journal',
        ]);

        $this->assertSame($run->id, $again->driver_run_id);
        $this->assertTrue($again->is_connected);
        $this->assertSame(2, $again->version);
    }

    public function test_the_subagents_of_an_agent_whose_terminal_is_back_go_on(): void
    {
        $chat = $this->requestedChat();
        $data = AllowTerminalChatContinuationData::new($chat->fresh()->continue_code->get());

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $data));

        Queue::fake([ResumeSubagents::class]);

        $this->dispatch(self::reconnectOf($chat, 1));

        Queue::assertPushed(
            ResumeSubagents::class,
            static fn (ResumeSubagents $job): bool => $job->parentActorId === $chat->agent_actor_id,
        );
    }

    public function test_a_terminal_the_owner_did_not_allow_is_refused(): void
    {
        $chat = $this->requestedChat();

        $this->expectException(TerminalChatContinuationRefused::class);

        $this->dispatch(self::reconnectOf($chat, 1));
    }

    public function test_a_second_terminal_after_the_first_went_on_is_refused(): void
    {
        $chat = $this->requestedChat();

        $data = AllowTerminalChatContinuationData::new($chat->fresh()->continue_code->get());

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $data));
        $this->dispatch(self::reconnectOf($chat, 1));

        $this->expectException(TerminalChatContinuationRefused::class);

        $this->dispatch(self::reconnectOf($chat, 1, 'a-second-token'));
    }

    /**
     * The chat of a new terminal, closed, with a terminal waiting to go on with it under the secret.
     */
    private function requestedChat(): TerminalChat
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $data = RequestTerminalChatContinuationData::new('ABC123', hash('sha256', self::SECRET), 'laptop');

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $data));

        return $chat->fresh();
    }

    /**
     * The command that goes on with the chat under the secret, with the version the terminal showed and its driver's new
     * token.
     */
    private static function reconnectOf(
        TerminalChat $chat,
        int $version,
        string $token = 'a-new-token',
    ): ReconnectTerminalChatCommand {
        $proof = ContinuationProofData::new(hash('sha256', self::SECRET), $version);

        return new ReconnectTerminalChatCommand(
            $chat->id,
            $chat->project_id,
            DriverRun::hashOf($token),
            TerminalDriver::class,
            $proof,
        );
    }
}
