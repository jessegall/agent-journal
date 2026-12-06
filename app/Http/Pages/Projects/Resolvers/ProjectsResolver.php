<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Projects\ProjectChoiceReader;
use App\Projects\Data\ProjectData;
use Illuminate\Container\Attributes\Scoped;

/**
 * Every project the owner has, read once for the request however many of the Projects page's parts ask for it.
 *
 * @extends PageDataResolver<list<ProjectData>>
 */
#[Scoped]
final class ProjectsResolver extends PageDataResolver
{
    public function __construct(private readonly ProjectChoiceReader $choices) {}

    /**
     * @return list<ProjectData>
     */
    protected function resolveValue(): array
    {
        return $this->choices->listed();
    }
}
