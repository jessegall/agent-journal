<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ScheduleAdvisoryCheck;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Generator;

/**
 * Records the scheduled run and puts it in the line once the record is committed.
 */
#[Handles(ScheduleAdvisoryCheckCommand::class)]
final readonly class ScheduleAdvisoryCheckHandler extends CommandHandler
{
    public function __construct(private CheckLine $line) {}

    /**
     * @param  ScheduleAdvisoryCheckCommand  $command
     * @param  Plugin  $plugin
     * @param  Actor  $actor
     * @return Generator<int, CreateJournalProcessCommand|RunPluginCheck, mixed, PluginCheckRun>
     */
    public function handle(ScheduleAdvisoryCheckCommand $command, Plugin $plugin, Actor $actor): Generator
    {
        $run = $plugin->scheduleCheck($command->data, $actor);

        yield $this->line->stepFor($run);

        return $run;
    }
}
