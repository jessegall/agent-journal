<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\Scoped;
use App\Http\Scopes\RouteValue;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Tasks\Http\ActorWithChildrenValue;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Http\Requests\TaskActorRequest;
use Domain\Tasks\Http\Resolvers\ActorPathResolver;
use Domain\Tasks\Models\Task;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tasks one actor has, such as an agent, whose id the route names, with those its child agents hold.
 */
#[TypeScript]
#[Route('/tasks/actors/{actor}', 'tasks.actor')]
#[Scoped(Task::class, 'heldByAnyOf', new ActorWithChildrenValue(new RouteValue('actor')))]
#[PageRequest(TaskActorRequest::class)]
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function shownHolder(): Option
    {
        return new Some(new RouteValue('actor')->in($this->address->request));
    }
}
