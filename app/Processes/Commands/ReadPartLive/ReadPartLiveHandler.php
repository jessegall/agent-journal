<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadPartLive;

use App\Bus\Contracts\CommandHandler;
use App\Models\Runs\PartRun;
use App\Processes\LiveReader;

final readonly class ReadPartLiveHandler implements CommandHandler
{
    public function __construct(private LiveReader $reader) {}

    public function handle(ReadPartLiveCommand $command): string
    {
        $part = PartRun::query()->whereKey($command->partRunId)->lockForUpdate()->sole();

        return $this->reader->read($part);
    }
}
