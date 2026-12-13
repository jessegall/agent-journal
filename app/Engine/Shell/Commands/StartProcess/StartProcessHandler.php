<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\StartProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessStartOptions;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Illuminate\Support\Str;

#[Handles(StartProcessCommand::class)]
final readonly class StartProcessHandler extends CommandHandler
{
    private const int TOKEN_LENGTH = 64;

    public function __construct(private ShellSegmentCache $segments, private ProcessLauncher $launcher) {}

    /**
     * Keeps the process as a segment of its own, so it is waited for like any command, and starts it with a token only
     * its own reports are accepted with.
     */
    public function handle(StartProcessCommand $command, Process $process): void
    {
        $token = Str::random(self::TOKEN_LENGTH);
        $start = new ProcessStartOptions($command->processId, $process->actor_id, $process->command, $token);

        $this->segments->registerProcess($process->actor_id, $command->processId, $process->command, $token);

        $this->launcher->start($start);
    }
}
