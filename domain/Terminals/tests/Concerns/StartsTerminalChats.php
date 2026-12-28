<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;

/**
 * Starts terminal chats the way the journal command on the user's machine does.
 */
trait StartsTerminalChats
{
    /**
     * The run of a new terminal chat of a new owner with the agent Grace in a project, its driver calling with the token;
     * another start code starts another chat.
     */
    private function startedChat(string $token = 'a-terminal-token', string $startCode = 'a1b2c3'): DriverRunResource
    {
        return $this->startedChatOn(new CodexAccountProvider(), 'gpt-6-luna', $token, $startCode);
    }

    /**
     * The run of a new terminal chat whose agent Grace runs Claude.
     */
    private function startedClaudeChat(): DriverRunResource
    {
        return $this->startedChatOn(new ClaudeAccountProvider(), 'haiku', 'a-terminal-token', 'a1b2c3');
    }

    /**
     * The run of a new terminal chat whose agent runs the terminal driver of the provider.
     *
     * @param  AccountProvider  $provider
     * @param  string  $model
     * @param  string  $token
     * @param  string  $startCode
     * @return DriverRunResource
     */
    private function startedChatOn(
        AccountProvider $provider,
        string $model,
        string $token,
        string $startCode,
    ): DriverRunResource {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $data = TerminalAgentData::new('Grace', $model, 'low');

        $chat = CreateTerminalChatData::new($startCode);
        $tokenHash = DriverRun::hashOf($token);

        return $this->dispatch(new RegisterTerminalSessionCommand($project->id, $data, $tokenHash, $provider, $chat));
    }
}
