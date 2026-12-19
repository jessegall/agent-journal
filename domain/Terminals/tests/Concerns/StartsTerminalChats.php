<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Commands\StartTerminalSession\StartTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Illuminate\Support\Str;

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
        return $this->startedChatOn(
            new Codex\CodexAccountProvider(),
            Codex\TerminalDriver::class,
            'gpt-6-luna',
            $token,
            $startCode,
        );
    }

    /**
     * The run of a new terminal chat whose agent Grace runs Claude.
     */
    private function startedClaudeChat(): DriverRunResource
    {
        return $this->startedChatOn(
            new Claude\ClaudeAccountProvider(),
            Claude\TerminalDriver::class,
            'haiku',
            'a-terminal-token',
            'a1b2c3',
        );
    }

    /**
     * The run of a new terminal chat whose agent runs the provider's program on its terminal driver.
     *
     * @param  AccountProvider  $provider
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     * @param  string  $token
     * @param  string  $startCode
     * @return DriverRunResource
     */
    private function startedChatOn(
        AccountProvider $provider,
        string $driver,
        string $model,
        string $token,
        string $startCode,
    ): DriverRunResource {
        $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(name: 'Journal', folder: new Some('/projects/journal'));

        $data = TerminalAgentData::from([
            'name' => 'Grace',
            'driver' => $driver,
            'model' => $model,
            'effort' => 'low',
        ]);

        $chat = CreateTerminalChatData::from(['startCode' => $startCode]);
        $tokenHash = DriverRun::hashOf($token);
        $localAccountId = (string) Str::ulid();

        return $this->dispatch(new StartTerminalSessionCommand(
            $project->id,
            $data,
            $tokenHash,
            $provider,
            $localAccountId,
            $chat,
        ));
    }
}
