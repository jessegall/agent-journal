<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\ProjectData;

/**
 * Every project the owner has, read once for the request however many of the Projects page's parts ask for it.
 *
 * @extends Resolver<list<ProjectData>>
 */
final class ListedProjectsResolver extends Resolver
{
    /**
     * @var list<ProjectData>|null
     */
    private array|null $listed = null;

    public function __construct(private readonly ProjectDirectory $directory) {}

    /**
     * @return list<ProjectData>
     */
    public function resolve(): array
    {
        return $this->listed ??= $this->directory->listed();
    }
}
