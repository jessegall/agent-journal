<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Models\StorageOperation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Override;

/**
 * Which projects to read.
 *
 * @extends ResourceFilters<Project>
 */
final readonly class ProjectFilters extends ResourceFilters
{
    /**
     * The newest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestNumberFirst());
    }

    /**
     * The project that holds the folder linked with the key; none for a key no folder has.
     */
    public static function holdingFolderOf(string $key): self
    {
        $digest = ProjectLink::digestOf($key);

        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->holdingLinkOfDigest($digest),
        );
    }

    /**
     * The project the checkout belongs to, with that checkout; none for a checkout of no project.
     */
    public static function holdingCheckout(string $checkoutId): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->holdingCheckout($checkoutId),
        );
    }

    /**
     * The project of the checkout an assignment in the inbox started, with that checkout.
     */
    public static function forAssignment(string $inboxId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withAssignment($inboxId));
    }

    /**
     * The project of the ready checkout mounted by a run.
     */
    public static function mountedBy(DriverRunContract $run): self
    {
        return self::all()->whereBounded(self::whereCheckoutOf(?, $run));
    }

    /**
     * Gives each project with the folder it is linked to and the state of its newest copy.
     */
    public function withConnection(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with(Project::CONNECTION));
    }

    /**
     * Gives each project with every link it has to a folder.
     */
    public function withFolderLinks(): self
    {
        return $this->loading(
            static fn (ModelQuery $query): ModelQuery => $query->with(['links', 'joinedProjects.links'])
                ->afterQuery(self::giveJoinedLinks(...)),
        );
    }

    /**
     * Gives the folder of the particular link used by the caller when it belongs to this project.
     */
    public function withConnectionFor(#[\SensitiveParameter] string $key): self
    {
        $digest = ProjectLink::digestOf($key);

        return $this->loading(self::withLinkOf(?, $digest));
    }

    /**
     * Gives each project with the volume that holds its files and whether it can be published.
     */
    public function withRepository(): self
    {
        $relations = ['readySources', 'link', 'folderStorage'];

        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with($relations));
    }

    /**
     * Gives each project with its checkouts that have not ended.
     */
    public function withOpenCheckouts(): self
    {
        return $this->loading(
            static fn (ModelQuery $query): ModelQuery => $query->afterQuery(self::giveOpenCheckouts(...)),
        );
    }

    /**
     * Gives each of the projects its checkouts that have not ended, read in parts as they can be more than one query
     * gives.
     *
     * @param  Collection<int, Project>  $projects
     */
    private static function giveOpenCheckouts(Collection $projects): void
    {
        $projectIds = $projects->map(static fn (Project $project): string => $project->id)->values()->all();
        $checkouts = ProjectCheckout::query()->forProjects($projectIds)->notEnded()->inPartsById();
        $byProject = $checkouts->collect()->groupBy('project_id');

        foreach ($projects as $project) {
            $open = new Collection($byProject->get($project->id));

            $project->setRelation('workingCheckouts', $open);
        }
    }

    /**
     * Gives each project with the tries of its import and the volumes they fill.
     */
    public function withImports(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with([
            'operations' => self::selectFills(...),
            'storages',
        ]));
    }

    /**
     * Gives each project with its transfers among the ids.
     */
    public function withTransfers(string ...$ids): self
    {
        $selected = array_values($ids);

        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with([
            'transfers' => self::selectTransfers(?, $selected),
        ]));
    }

    /**
     * Keeps the selected transfers of the project.
     *
     * @param  HasMany<ProjectTransfer, Project>  $transfers
     * @param  list<string>  $ids
     */
    private static function selectTransfers(HasMany $transfers, array $ids): void
    {
        $transfers->whereKey($ids);
    }

    /**
     * Keeps the tries to fill the project from the source of its import.
     *
     * @param  HasMany<StorageOperation, Project>  $operations
     */
    private static function selectFills(HasMany $operations): void
    {
        $operations->filling();
    }

    /**
     * Narrows the projects to those with a checkout of the run.
     *
     * @param  ModelQuery<Project>  $query
     * @param  DriverRunContract  $run
     * @return ModelQuery<Project>
     */
    private static function whereCheckoutOf(ModelQuery $query, DriverRunContract $run): ModelQuery
    {
        return $query->whereHas('checkouts', self::ofRun(?, $run));
    }

    /**
     * Narrows the checkouts to those of the run.
     *
     * @param  Builder<ProjectCheckout>  $checkouts
     * @param  DriverRunContract  $run
     */
    private static function ofRun(Builder $checkouts, DriverRunContract $run): void
    {
        $checkouts->forRun($run);
    }

    /**
     * Loads the connection of each project and the link with the digest.
     *
     * @param  ModelQuery<Project>  $query
     * @param  string  $digest
     * @return ModelQuery<Project>
     */
    private static function withLinkOf(ModelQuery $query, string $digest): ModelQuery
    {
        return $query->with(Project::CONNECTION)
            ->with(['link' => self::ofDigest(?, $digest)])
            ->afterQuery(self::giveJoinedKeyLink(?, $digest));
    }

    /**
     * Gives each of the projects also the links of the projects that joined it.
     *
     * @param  Collection<int, Project>  $projects
     */
    private static function giveJoinedLinks(Collection $projects): void
    {
        foreach ($projects as $project) {
            $project->setRelation('links', $project->links->concat(self::joinedLinksOf($project)));

            $project->unsetRelation('joinedProjects');
        }
    }

    /**
     * Gives a project that holds the key's link through a project that joined it that link; the joined projects are
     * read only for a project without a link of its own.
     *
     * @param  Collection<int, Project>  $projects
     * @param  string  $digest
     */
    private static function giveJoinedKeyLink(Collection $projects, string $digest): void
    {
        $unlinked = $projects->filter(self::lacksLink(...));

        $unlinked->load(['joinedProjects.links' => self::ofDigest(?, $digest)]);

        foreach ($unlinked as $project) {
            foreach (self::joinedLinksOf($project)->take(1) as $joined) {
                $project->setRelation('link', $joined);
            }

            $project->unsetRelation('joinedProjects');
        }
    }

    /**
     * Whether the project has no link of its own loaded.
     */
    private static function lacksLink(Project $project): bool
    {
        return Option::fromValue($project->link)->isEmpty();
    }

    /**
     * The loaded links of the projects that joined the project.
     *
     * @param  Project  $project
     * @return Collection<int, ProjectLink>
     */
    private static function joinedLinksOf(Project $project): Collection
    {
        $links = $project->joinedProjects->flatMap(static fn (Project $joined): Collection => $joined->links);

        return new Collection($links->all());
    }

    /**
     * Narrows the link to the one of the digest.
     *
     * @param  Relation<ProjectLink, Project, mixed>  $link
     * @param  string  $digest
     */
    private static function ofDigest(Relation $link, string $digest): void
    {
        $link->where('key_digest', $digest);
    }
}
