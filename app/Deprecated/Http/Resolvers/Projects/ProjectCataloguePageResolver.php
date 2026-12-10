<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Projects;

use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\Dtos\Support\IdPageSelection;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The installation owner's projects on one page after a cursor, in id order, with one more to show whether a page follows.
 *
 * @extends AbstractResolver<Collection<int, Project>>
 */
final class ProjectCataloguePageResolver extends AbstractResolver
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ProjectResolver $projects,

        // ----------[ Dependencies ]----------

        private readonly IdPageSelection $page,

    ) {}

    /**
     * The resolver of the page after the page's cursor.
     */
    public static function of(IdListPage $page): self
    {
        $selection = new IdPageSelection($page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Project>
     */
    protected function resolveValue(): Collection
    {
        return $this->projects->catalogueIdPage($this->page->page)->resolve();
    }
}
