<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Tasks\States;

use App\Deprecated\Bus\Contracts\CommandProvider;
use App\Deprecated\Domains\Concerns\HasStates;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Records\Contracts\StateProvider;
use Domain\Tasks\TasksDomain;
use Tests\Fixtures\Domains\Tasks\States\Commands\RecordTaskCancelled\RecordTaskCancelledCommand;
use Tests\Fixtures\Domains\Tasks\States\Commands\RecordTaskFinished\RecordTaskFinishedCommand;

final class TaskWatchDomain extends Domain implements CommandProvider, StateProvider
{
    use HasStates;

    public function description(): string
    {
        return 'A fixture module listening to exported Tasks events on live frames.';
    }

    public function requires(): array
    {
        return [TasksDomain::class];
    }

    public function states(): array
    {
        return [
            TaskWatchState::class,
            OrdinaryTaskWatchState::class,
        ];
    }

    public function commands(): array
    {
        return [RecordTaskFinishedCommand::class, RecordTaskCancelledCommand::class];
    }
}
