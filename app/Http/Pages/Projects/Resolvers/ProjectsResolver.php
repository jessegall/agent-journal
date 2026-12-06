<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Projects\ProjectChoices;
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
    /**
     * @var list<ProjectData>|null
     */
    private array|null $listed = null;

    public function __construct(private readonly ProjectChoices $choices) {}

    /**
     * @return list<ProjectData>
     */
    protected function resolveValue(): array
    {
        return $this->listed ??= $this->choices->listed();
    }
}
