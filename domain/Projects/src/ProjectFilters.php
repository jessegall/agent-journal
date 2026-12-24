<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Models\StorageOperation;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
     * Gives each project with the folder it is linked to and the state of its newest copy.
     */
    public function withConnection(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with(Project::CONNECTION));
    }

    /**
     * Gives each project with the volume that holds its files and whether it can be published.
     */
    public function withRepository(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with(['readySources', 'link']));
    }

    /**
     * Gives each project with its checkouts that have not ended.
     */
    public function withOpenCheckouts(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with('workingCheckouts'));
    }

    /**
     * Gives each project with one try of its import: the work of filling and the volumes it may fill.
     */
    public function withImport(string $fillId): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with([
            'operations' => self::selectOperation(?, $fillId),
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
     * Keeps the one piece of work of the project.
     *
     * @param  HasMany<StorageOperation, Project>  $operations
     * @param  string  $operationId
     */
    private static function selectOperation(HasMany $operations, string $operationId): void
    {
        $operations->whereKey($operationId);
    }
}
