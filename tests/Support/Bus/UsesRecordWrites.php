<?php

declare(strict_types=1);

namespace Tests\Support\Bus;

use App\Bus\CommandCall;
use App\Bus\CommandScope;
use App\Bus\MiddlewareDeclaration;
use App\Projects\Dtos\ProjectOwner;
use Closure;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Tests\Fixtures\Modules\Notes\Middleware\WriteRecords;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\InstallsCommandModules;

trait UsesRecordWrites
{
    use CommitsHookRecords;
    use InstallsCommandModules;

    protected const array TABLES = ['links', 'tasks'];

    protected static function bootedDomains(): array
    {
        return array_values(array_unique([
            ...self::moduleRequirements(),
            ...DomainBoot::withRequirements(TasksDomain::class),
        ]));
    }

    /** @param Closure(CommandCall): void $write */
    protected function writeInsideCommand(Closure $write): void
    {
        $this->app->instance(WriteRecords::class, new WriteRecords($write));
        $this->installCommandModules(MiddlewareDeclaration::inside(WriteRecords::class, CommandScope::all()));
    }

    protected function createTask(string $title, ProjectOwner $owner): Task
    {
        return Task::create($title, '', $this->journal->ownerUser(), $owner);
    }
}
