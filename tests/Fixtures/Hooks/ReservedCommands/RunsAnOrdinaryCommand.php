<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\ReservedCommands;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\Deprecated\Records\Dtos\RecordPair;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A handler that runs an ordinary command, which the reserved commands check allows.
 */
final readonly class RunsAnOrdinaryCommand
{
    public function __construct(private CommandBus $commands) {}

    public function handle(RecordIdentity $source, RecordIdentity $target): void
    {
        $this->commands->run(new UnlinkRecordsCommand(new RecordPair($source, $target)));
    }
}
