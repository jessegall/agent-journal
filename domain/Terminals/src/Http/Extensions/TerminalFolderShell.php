<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessStartData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Shell\Contracts\ShellSegmentWriter;
use Domain\Plugins\Contracts\LinkedFolderShell;
use Domain\Plugins\Dto\LinkedFolderCommand;
use Domain\Plugins\PluginsDomain;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Runs a command for a linked folder in a terminal that is connected on its computer.
 */
#[RequiresOptionalDomain(PluginsDomain::class)]
final readonly class TerminalFolderShell implements LinkedFolderShell
{
    public function __construct(private ShellSegmentWriter $segments, private TerminalProcessQueue $processes) {}

    /**
     * {@inheritDoc}
     *
     * One terminal runs it: that of the chat a user started that signed last.
     */
    #[Override]
    public function run(string $projectId, LinkedFolderCommand $command): bool
    {
        $chats = TerminalChat::query()->forProject($projectId)->startedByUsers()->connected()->signedAfter(now());

        foreach ($chats->latest('connected_until')->limit(1)->get() as $chat) {
            $start = TerminalProcessStartData::from([
                'process' => $command->processId,
                'command' => $command->text,
                'key' => $command->key,
            ]);

            $withoutKey = str_replace($command->key, '***', $command->text);

            $this->segments->registerProcess($chat->agent_actor_id, $start->process, $withoutKey, $start->key);
            $this->processes->addStart($chat->agent_actor_id, $start);

            return true;
        }

        return false;
    }
}
