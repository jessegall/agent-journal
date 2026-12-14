<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Commands\StartTerminalSession\StartTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Illuminate\Support\Str;
use PhpOption\None;

/**
 * Starts terminal chats the way the journal command on the user's machine does.
 */
trait StartsTerminalChats
{
    /**
     * The run of a new terminal chat of a new owner with the agent Grace in a project, its program calling with the token;
     * another start code starts another chat.
     */
    private function startedChat(string $token = 'a-terminal-token', string $startCode = 'a1b2c3'): DriverRunResource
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

        $chatData = CreateTerminalChatData::from(['startCode' => $startCode]);
        $tokenHash = DriverRun::hashOf($token);
        $localAccountId = (string) Str::ulid();

        return $this->dispatch(new StartTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            new CodexAccountProvider(),
            $localAccountId,
            $chatData,
            None::create(),
        ));
    }
}
