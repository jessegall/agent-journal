<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Agents\Drivers\Enums\PauseReason;
use App\Bus\ConsoleOwner;
use App\Bus\Contracts\CommandBus;
use App\Exceptions\ConsoleOwnerMissing;
use App\Sessions\Commands\ResumeAgent\ResumeAgentCommand as ReleaseAgentHold;
use Illuminate\Console\Command;

/**
 * The owner releases the interrupt or the call for attention they read on an agent's runtime.
 */
final class ResumeAgentCommand extends Command
{
    protected $signature = 'agents:resume {agent : The agent} {session : Its session} {--hold= : The hold you read, such as interrupted} {--reason= : Why}';

    protected $description = 'Release an interrupt or a call for attention on an agent runtime';

    /**
     * @throws ConsoleOwnerMissing
     */
    public function handle(ConsoleOwner $owner, CommandBus $commands): int
    {
        return $owner->within(function () use ($commands): int {
            $commands->run(new ReleaseAgentHold(
                (string) $this->argument('agent'),
                (string) $this->argument('session'),
                PauseReason::from((string) $this->option('hold')),
                (string) $this->option('reason'),
            ));

            $this->line('Released.');

            return self::SUCCESS;
        });
    }
}
