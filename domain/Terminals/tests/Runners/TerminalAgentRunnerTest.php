<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Runners;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Commands\StartTerminalSession\StartTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\TerminalAgentRunner;

#[Tests(TerminalAgentRunner::class)]
final class TerminalAgentRunnerTest extends EngineTestCase
{
    public function test_a_message_to_a_terminal_agent_starts_no_turn_and_stays_one_waiting_message(): void
    {
        $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ]));

        $data = CreateAgentData::from([
            'name' => 'Grace',
            'driver' => TerminalDriver::class,
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);

        $chatData = CreateTerminalChatData::from(['startCode' => 'a1b2c3']);
        $tokenHash = DriverRun::hashOf('a-terminal-token');
        $localAccountId = '01JAAAAAAAAAAAAAAAAAAAAAAA';
        $command = new StartTerminalSessionCommand($project->id, $data, $tokenHash, new CodexAccountProvider(), $localAccountId, $chatData);

        $run = $this->dispatch($command);
        $chat = TerminalChat::query()->ofAgent($run->actorId)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->createMessage($chat->inbox_id, CreateMessageData::from(['body' => 'Hello']));

        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);
        $this->app->call([new ReplyToMessage($run->actorId, $chat->inbox_id, $message->id), 'handle']);

        $agent = $this->domain(ActorsApi::class)->findOrFail($run->actorId);

        $this->assertSame([$message->id], $inboxes->unreadMessageIdsOf($chat->inbox_id, $agent));
        $this->assertSame(1, DriverRun::query()->count());
    }
}
