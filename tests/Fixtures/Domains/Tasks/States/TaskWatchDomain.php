<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Tasks\States;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Bus\Contracts\CommandProvider;
use App\Domains\Concerns\HasStates;
use App\Records\Contracts\StateProvider;
use App\Domains\Domain;
use Domain\Tasks\TasksDomain;
use Tests\Fixtures\Domains\Tasks\States\Commands\RecordTaskCancelled\RecordTaskCancelledCommand;
use Tests\Fixtures\Domains\Tasks\States\Commands\RecordTaskFinished\RecordTaskFinishedCommand;
use Tests\Fixtures\Domains\Tasks\States\Policies\TaskWatchPolicy;

final class TaskWatchDomain extends Domain implements CommandProvider, PolicyProvider, StateProvider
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

    public function policies(): array
    {
        return [new PolicyDefinition(TaskWatchPolicy::class, [AccessType::View, AccessType::Create, AccessType::Update, AccessType::Delete])];
    }
}
