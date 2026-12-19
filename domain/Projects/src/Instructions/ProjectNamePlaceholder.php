<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Options\Option;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * The name of the project the agent works in.
 */
final readonly class ProjectNamePlaceholder implements InstructionPlaceholder
{
    #[Override]
    public function key(): string
    {
        return 'project.name';
    }

    #[Override]
    public function description(): string
    {
        return __('projects.instructions.project_name');
    }

    #[Override]
    public function valueFor(Actor $actor): Option
    {
        $checkout = ProjectCheckout::query()->activeOf($actor->actorId())->option();

        return $checkout->map(static fn (ProjectCheckout $active): string => $active->project->name);
    }
}
