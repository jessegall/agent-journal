<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Models\Support\JournalBuilder;
use App\Projects\Contracts\CurrentProject;
use App\Projects\Enums\ProjectSelectionType;
use App\Projects\Exceptions\ProjectNotSelected;
use App\Projects\Models\Project;
use App\Support\Resolver\Contracts\ClassScope;
use App\Support\Resolver\ResolverContext;
use Illuminate\Container\Container;

/**
 * Keeps the project the request works in: the one selected, or the local project when every project is selected.
 */
final readonly class SelectedProjectScope implements ClassScope
{
    public function predicate(): string
    {
        return 'withKey';
    }

    /**
     * @throws ProjectNotSelected when the selection is none
     */
    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $selection = Container::getInstance()->make(CurrentProject::class)->selection();

        if ($selection->type === ProjectSelectionType::All) {
            $query->{$this->predicate()}(Project::localKey());

            return;
        }

        $query->whereKey($selection->projectId());
    }
}
