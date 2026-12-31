<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Commands\ContinueTerminalChatHeadless\ContinueTerminalChatHeadlessCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Support\TerminalSecret;

/**
 * A chat whose terminal was closed and whose agent a program of its machine took up without one.
 */
trait GoesOnWithoutTerminals
{
    use LinksFolders;

    private const string HEADLESS_MARK = 'fedcba9876543210fedcba9876543210';

    /**
     * The chat of the owner, its agent at work without a terminal.
     */
    private function chatGoneOnWithoutTerminal(): TerminalChat
    {
        $key = $this->linkedFolderKey($this->actor(), '/Users/someone/journal');
        $mark = TerminalSecret::digestOf(self::HEADLESS_MARK);

        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'claude',
            'name' => 'Grace',
            'model' => 'haiku',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf('a-terminal-token'),
            'start' => 'a1b2c3',
        ])->assertOk();

        $chat = TerminalChat::query()->sole();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, $mark));
        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->app->make(MachinePresence::class)->note($mark);
        $this->dispatch(new ContinueTerminalChatHeadlessCommand($chat->id));

        $seen = $chat->fresh();

        $this->withToken($key)->postJson("/terminal/starts/{$chat->id}", [
            'previousRun' => strtolower($seen->driver_run_id),
            'version' => $seen->version,
            'token_digest' => DriverRun::hashOf('the-takers-own-token'),
        ], ['Journal-Machine-Mark' => self::HEADLESS_MARK])->assertOk();

        return $chat->fresh();
    }
}
