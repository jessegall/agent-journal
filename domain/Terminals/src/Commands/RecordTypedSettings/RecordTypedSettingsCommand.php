<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordTypedSettings;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Records the model and the effort the journal typed in the driver of a terminal; none once the driver runs on them.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RecordTypedSettingsCommand extends TerminalCommand
{
    /**
     * @param  string  $terminalChatId
     * @param  Option<string>  $model
     * @param  Option<string>  $effort
     * @param  Option<int>  $compactWindow
     */
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public Option $model = new None(),
        public Option $effort = new None(),
        public Option $compactWindow = new None(),
    ) {}
}
