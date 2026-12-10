<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Bus;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\CommandScope;
use App\Deprecated\Bus\MiddlewareDeclaration;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\Shell\Models\ShellCommandClassification;
use Closure;
use Tests\Fixtures\Modules\Notes\Middleware\WriteRecord;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\InstallsCommandModules;

trait UsesRecordWrites
{
    use CommitsHookRecords;
    use InstallsCommandModules;

    protected const array TABLES = ['links', 'shell_command_classifications'];

    protected static function bootedDomains(): array
    {
        return self::moduleRequirements();
    }

    /** @param Closure(CommandCall): void $write */
    protected function writeInsideCommand(Closure $write): void
    {
        $this->app->bind(WriteRecord::class, fn () => new WriteRecord($write));
        $this->installCommandModules(MiddlewareDeclaration::inside(WriteRecord::class, CommandScope::all()));
        $this->mock(RecordRegistry::class)
            ->shouldReceive('types')
            ->andReturn([ShellCommandClassification::linkType()]);
    }

    protected function classify(string $program, Project $project): ShellCommandClassification
    {
        $actor = ActorReference::of($this->journal->ownerUser());

        return $project->createShellCommandClassification($program, ShellCommandGroup::Tool, $actor);
    }
}
