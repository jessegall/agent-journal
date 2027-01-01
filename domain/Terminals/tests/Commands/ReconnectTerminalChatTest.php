<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\InboxSubject;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\ContinuationProofData;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Exceptions\TerminalChatContinuationRefused;
use Domain\Terminals\Jobs\ResumeAgents;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReconnectTerminalChatCommand::class)]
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

    public function test_the_children_of_an_agent_whose_terminal_is_back_go_on(): void
    {
        $chat = $this->requestedChat();
        $data = AllowTerminalChatContinuationData::new($chat->fresh()->continue_code->get());

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $data));

        Queue::fake([ResumeAgents::class]);

        $this->dispatch(self::reconnectOf($chat, 1));

        Queue::assertPushed(
            ResumeAgents::class,
            static fn (ResumeAgents $job): bool => $job->parentActorId === $chat->agent_actor_id,
        );
    }

    public function test_a_terminal_that_names_its_machine_goes_on_and_the_chat_keeps_the_mark(): void
    {
        $chat = $this->requestedChat();
        $data = AllowTerminalChatContinuationData::new($chat->fresh()->continue_code->get());

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $data));

        $mark = str_repeat('b', 32);

        $this->dispatch(new ReconnectTerminalChatCommand(
            $chat->id,
            $chat->project_id,
            DriverRun::hashOf('a-new-token'),
            ContinuationProofData::new(hash('sha256', self::SECRET), 1),
            machineMark: new Some($mark),
        ));

        $this->assertSame($mark, $chat->fresh()->machine_mark->get());
    }

    public function test_going_on_from_the_linked_folder_gives_its_link_the_machine(): void
    {
        $chat = $this->requestedChat();
        $data = AllowTerminalChatContinuationData::new($chat->fresh()->continue_code->get());

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $data));
        $this->dispatch(new CreateProjectLinkCommand($chat->project_id));

        $link = Project::query()->findOrFail($chat->project_id)->findLink()->get();
        $report = LinkProjectFolderData::new($link->oneTimeCode()->get(), 'laptop-1', '/Users/someone/journal');

        $this->dispatch(new LinkProjectFolderCommand($chat->project_id, $report));

        $mark = str_repeat('b', 32);

        $this->dispatch(new ReconnectTerminalChatCommand(
            $chat->id,
            $chat->project_id,
            DriverRun::hashOf('a-new-token'),
            ContinuationProofData::new(hash('sha256', self::SECRET), 1),
            machineMark: new Some($mark),
            linkedFolder: new Some('/Users/someone/journal'),
        ));

        $linked = Project::query()->findOrFail($chat->project_id)->findLink()->get();

        $this->assertSame([$mark, 'laptop'], [$linked->machine_mark->get(), $linked->machine->get()]);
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
        $run = $this->dispatch(self::reconnectOf($chat, 1));

        $this->assertThrows(
            fn () => $this->dispatch(self::reconnectOf($chat, 1, 'a-second-token')),
            TerminalChatContinuationRefused::class,
        );

        $kept = $chat->fresh();

        $this->assertSame([$run->id, 2], [$kept->driver_run_id, $kept->version]);
        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);
        $this->assertDatabaseCount('driver_runs', 2);
    }

    public function test_the_terminal_that_went_on_gets_the_same_run_when_the_answer_got_lost(): void
    {
        $chat = $this->requestedChat();
        $data = AllowTerminalChatContinuationData::new($chat->fresh()->continue_code->get());

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $data));

        $first = $this->dispatch(self::reconnectOf($chat, 1));
        $again = $this->dispatch(self::reconnectOf($chat, 1));

        $this->assertSame($first->id, $again->id);
        $this->assertSame(2, $chat->fresh()->version);
        $this->assertDatabaseCount('driver_runs', 2);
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

        return new ReconnectTerminalChatCommand($chat->id, $chat->project_id, DriverRun::hashOf($token), $proof);
    }
}
