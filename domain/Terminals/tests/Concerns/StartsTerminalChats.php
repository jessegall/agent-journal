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
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\ContinuationProofData;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalSecret;

/**
 * Starts terminal chats the way the journal command on the user's machine does.
 */
trait StartsTerminalChats
{
    /**
     * Closes the terminal of the chat and opens it again, its driver calling with the token.
     */
    private function startTerminalAgain(TerminalChat $chat, string $token): void
    {
        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $issued = RequestTerminalChatContinuationCommand::issue($chat->id, 'laptop');
        $allowed = AllowTerminalChatContinuationData::new($issued->command->data->continueCode);

        $this->dispatch($issued->command);
        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $allowed));

        $secret = TerminalSecret::digestOf($issued->secret->getValue());

        $this->dispatch(new ReconnectTerminalChatCommand(
            $chat->id,
            $chat->project_id,
            DriverRun::hashOf($token),
            ContinuationProofData::new($secret, $chat->fresh()->version),
        ));
    }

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
    private function startedClaudeChat(bool $isInCopy = false, bool $skipsPermissions = false): DriverRunResource
    {
        return $this->startedChatOn(
            new ClaudeAccountProvider(),
            'haiku',
            'a-terminal-token',
            'a1b2c3',
            $isInCopy,
            $skipsPermissions,
        );
    }

    /**
     * The run of a new terminal chat whose agent runs the terminal driver of the provider.
     *
     * @param  AccountProvider  $provider
     * @param  string  $model
     * @param  string  $token
     * @param  string  $startCode
     * @param  bool  $isInCopy
     * @param  bool  $skipsPermissions
     * @return DriverRunResource
     */
    private function startedChatOn(
        AccountProvider $provider,
        string $model,
        string $token,
        string $startCode,
        bool $isInCopy = false,
        bool $skipsPermissions = false,
    ): DriverRunResource {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $data = TerminalAgentData::new('Grace', $model, 'low');

        $chat = CreateTerminalChatData::new($startCode, isInCopy: $isInCopy, skipsPermissions: $skipsPermissions);
        $tokenHash = DriverRun::hashOf($token);

        return $this->dispatch(new RegisterTerminalSessionCommand($project->id, $data, $tokenHash, $provider, $chat));
    }
}
