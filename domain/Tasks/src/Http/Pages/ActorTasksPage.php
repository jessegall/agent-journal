<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Http\Attributes\Scoped;
use App\Http\Scopes\RouteValue;
use App\Http\Screens\Attributes\Route;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Http\Resolvers\ActorPathResolver;
use Domain\Tasks\Models\Task;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tasks of one actor, such as an agent, whose id the route names.
 */
#[TypeScript]
#[Route('/tasks/actors/{actor}', 'tasks.actor')]
#[Scoped(Task::class, 'ownedBy', new RouteValue('actor'))]
final class ActorTasksPage extends TasksPageLayout
{
    #[Hidden, FromContainer(ActorPathResolver::class)]
    public ActorPathResolver $path;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return $this->path->resolve();
    }
}
