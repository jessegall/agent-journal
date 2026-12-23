<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Commands\AskAboutProcess\AskAboutProcessCommand;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;

/**
 * Asks each agent, again and again after some minutes, to check on the commands it has running in the background.
 */
final readonly class ProcessAsker
{
    /**
     * The setting for the minutes a command runs between two questions about it.
     */
    public const string ASK_EVERY_MINUTES = 'engine.background_command_ask_minutes';

    /**
     * The default of that setting.
     */
    public const int ASK_EVERY_MINUTES_DEFAULT = 5;

    /**
     * How many commands one round looks at, the oldest first.
     */
    private const int ROUND_LIMIT = 200;

    public function __construct(private CommandBus $commands, private Settings $settings) {}

    /**
     * Asks about every running command that is due; never about a server, which is meant to stay on.
     */
    public function __invoke(): void
    {
        $minutes = max(1, $this->settings->numberOf(self::ASK_EVERY_MINUTES));
        $running = Process::query()->endingByItself()->oldest('id')->limit(self::ROUND_LIMIT)->get();

        foreach ($running as $process) {
            if (! $process->isDueForQuestion($minutes)) {
                continue;
            }

            try {
                $this->commands->dispatch(new AskAboutProcessCommand($process->id));
            } catch (ProcessRefused) {
                // It ended in the meantime, so there is nothing to ask.
                continue;
            }
        }
    }
}
