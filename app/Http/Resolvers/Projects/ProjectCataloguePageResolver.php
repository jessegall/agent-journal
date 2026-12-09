<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Projects;

use App\Projects\Models\Project;
use App\Records\Dtos\Support\IdPageSelection;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\IdListPage;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Database\Eloquent\Collection;

/**
 * The installation owner's projects on one page after a cursor, in id order, with one more to tell whether a page follows.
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

        #[Many, Scoped(ProjectResolver::CATALOGUE_ID_PAGE)]
        private readonly ProjectResolver $projects,

    ) {}

    /**
     * The resolver of the page after the page's cursor.
     */
    public static function of(IdListPage $page): self
    {
        $selection = new IdPageSelection($page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Project>
     */
    protected function resolveValue(): Collection
    {
        return $this->projects->resolve();
    }
}
