<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;

/**
 * Which projects to read.
 *
 * @extends ResourceFilters<Project>
 */
final readonly class ProjectFilters extends ResourceFilters
{
    /**
     * Every project, the newest first.
     */
    public static function all(): self
    {
        return new self()->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestNumberFirst());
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
     * The project the checkout belongs to; none for a checkout of no project.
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
}
