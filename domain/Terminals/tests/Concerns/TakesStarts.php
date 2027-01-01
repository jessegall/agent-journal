<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Commands\WantTerminalStart\WantTerminalStartCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalSecret;

/**
 * A chat of a closed terminal on a known machine that waits for a start, and the key its owner's folder calls with.
 */
trait TakesStarts
{
    use LinksFolders;

    private const string MARK = '0123456789abcdef0123456789abcdef';

    /**
     * The key of a linked folder of the owner, and their chat that waits on the machine of the mark for a minute.
     *
     * @return array{string, TerminalChat}
     */
    private function waitingChat(): array
    {
        $owner = $this->actor();
        $key = $this->linkedFolderKey($owner, '/Users/someone/journal');
        $token = 'a-terminal-token';

        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'codex',
            'name' => 'Grace',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf($token),
            'start' => 'a1b2c3',
        ])->assertOk();

        $chat = TerminalChat::query()->sole();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, TerminalSecret::digestOf(self::MARK)));
        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new WantTerminalStartCommand($chat->id));

        $this->travel(TerminalChat::REOPEN_SECONDS + 1)->seconds();

        return [$key, $chat->fresh()];
    }

    /**
     * The body that takes the start of the chat as it was seen.
     *
     * @param  TerminalChat  $chat
     * @return array<string, mixed>
     */
    private function takingOf(TerminalChat $chat): array
    {
        return [
            'previousRun' => strtolower($chat->driver_run_id),
            'version' => $chat->version,
            'token_digest' => DriverRun::hashOf('the-takers-own-token'),
        ];
    }

    /**
     * The headers of a program of the machine with the current Journal CLI.
     *
     * @param  string  $mark
     * @return array<string, string>
     */
    private function machineHeader(string $mark = self::MARK): array
    {
        return ['Journal-Machine-Mark' => $mark, 'Journal-Start-Level' => '2'];
    }
}
