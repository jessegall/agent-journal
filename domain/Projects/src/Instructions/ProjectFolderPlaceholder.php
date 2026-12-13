<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectFolderSource;
use Override;
use PhpOption\Option;

/**
 * The folder the agent finds its project in.
 */
final readonly class ProjectFolderPlaceholder implements InstructionPlaceholder
{
    #[Override]
    public function key(): string
    {
        return 'project.folder';
    }

    #[Override]
    public function description(): string
    {
        return __('projects.instructions.project_folder');
    }

    #[Override]
    public function valueFor(Actor $actor): Option
    {
        $checkout = ProjectCheckout::query()->activeOf($actor->getKey())->option();

        return $checkout->map(static fn (): string => ProjectFolderSource::FOLDER);
    }
}
