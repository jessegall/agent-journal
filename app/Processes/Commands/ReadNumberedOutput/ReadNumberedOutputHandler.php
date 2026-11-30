<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadNumberedOutput;

use App\Api\Processes\OutputTail;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandHandler;
use App\Models\Runs\PartRun;
use App\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Processes\Exceptions\OutputNumberUnknown;
use App\Processes\ProcessOutputAccess;

final readonly class ReadNumberedOutputHandler implements CommandHandler
{
    public function __construct(private ProcessOutputAccess $outputs, private CommandBus $commands) {}

    /**
     * @throws OutputNumberUnknown
     */
    public function handle(ReadNumberedOutputCommand $command): OutputTail
    {
        $run = $this->outputs->runOf($command->number);

        return $this->commands->run(new ReadOutputTailCommand(
            $run->id,
            PartRun::resolveNewestNodeOf($run->id),
            $command->stream,
            $command->lines,
        ));
    }
}
