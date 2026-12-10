<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Agents\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use App\Agents\Data\TerminalRegistration;
use App\Deprecated\Projects\Models\HostMachineFolder;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A linked folder's launcher registers a terminal chat with the folder's key: the request reaches the registration
 * with the folder it signed in as; a command no terminal driver runs is refused before anything is sent.
 */
#[TestsRoute('POST', 'terminal.sessions')]
final class RegisterTerminalSessionControllerSessionsPostTest extends RouteEntryTestCase
{
    private const string FOLDER_KEY = 'abcdefabcdefabcdefabcdefabcdefabcdefabcdefabcdefabcdefabcdefabcd';

    private const string TOKEN_DIGEST = '1111111111111111111111111111111111111111111111111111111111111111';

    private HostMachineFolder $folder;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $this->folder = $journal->owner()->linkedFolder('/Users/lee/shop', 'lees-mac', self::FOLDER_KEY);

        return RouteCall::as(Caller::Public)
            ->headers(['Authorization' => 'Bearer '.self::FOLDER_KEY])
            ->payload($this->payload('claude'))
            ->reply(RegisterTerminalSessionCommand::class, new TerminalRegistration('session-1', []))
            ->expects(RegisterTerminalSessionCommand::class, [
                'projectId' => $this->folder->project_id,
                'hostCommand' => 'claude',
                'agentName' => 'Shop chat',
                'terminalName' => 'tty-a1b2',
                'tokenDigest' => self::TOKEN_DIGEST,
            ]);
    }

    public function test_a_command_no_terminal_driver_runs_is_refused(): void
    {
        $this->arrange($this->journal);
        $this->journal->recordCommands();
        $call = RouteCall::as(Caller::Public)
            ->headers(['Authorization' => 'Bearer '.self::FOLDER_KEY])
            ->payload($this->payload('gemini'));

        $this->send($call, Caller::Public)->assertJsonValidationErrors('command');

        $this->journal->assertNothingDispatched();
    }

    /**
     * @return array<string, string>
     */
    private function payload(string $command): array
    {
        return [
            'command' => $command,
            'name' => 'Shop chat',
            'terminal' => 'tty-a1b2',
            'token_digest' => self::TOKEN_DIGEST,
            'model' => 'haiku',
            'effort' => 'low',
        ];
    }
}
