<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectOrGlobalMembership;
use Carbon\CarbonImmutable;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Events\DockChanged;
use Domain\Chat\Resources\DockEntryResource;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @property string $id
 * @property string|null $project_id
 * @property string $inbox_id
 * @property string $dockable_type
 * @property string $dockable_id
 * @property string $presentation
 * @property string $assigned_by_type
 * @property string $assigned_by_id
 * @property CarbonImmutable $assigned_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read mixed $source
 *
 * @mixin \Eloquent
 */
final class DockEntry extends JournalModel implements ProjectOwned, ReadableModel
{
    use BoundedReads;
    use Linkable;
    use ProjectOrGlobalMembership;

    public const int DEFAULT_LIMIT = 50;

    public const int LARGEST_LIMIT = 100;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['assigned_at' => 'immutable_datetime'];
    }

    // ----------[ Constructors ]----------

    /**
     * Docks the source in the locked chat, of the source's project or Global; its caller has found no entry of
     * it there.
     */
    public static function create(
        Inbox $inbox,
        DockIdentity $source,
        ProjectOwner $sourceOwner,
        string $presentation,
        ActorReference $assignedBy,
    ): self {
        $entry = new self();
        $entry->setDock($inbox, $source, $sourceOwner, $presentation, $assignedBy);

        $entry->saveAndAssert();
        $entry->raise(new DockChanged($inbox->id));

        return $entry;
    }

    // ----------[ Mutations ]----------

    /**
     * The entry is removed from its chat's dock.
     */
    public function remove(): void
    {
        $this->deleteAndAssert();
        $this->raise(new DockChanged($this->inbox_id));
    }

    /**
     * The presentation to show: the one chosen when the owner still offers it, else the owner's default.
     */
    public function presentationIn(DockDefinition $definition): string
    {
        if (in_array($this->presentation, $definition->presentations, true)) {
            return $this->presentation;
        }

        return DockDefinition::DEFAULT_PRESENTATION;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): DockEntryResource
    {
        return DockEntryResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<DockIdentity, never>
     */
    protected function source(): Attribute
    {
        return Accessor::get(fn () => new DockIdentity($this->dockable_type, $this->dockable_id));
    }

    // ----------[ Internals ]----------

    private function setDock(
        Inbox $inbox,
        DockIdentity $source,
        ProjectOwner $sourceOwner,
        string $presentation,
        ActorReference $assignedBy,
    ): void {
        $this->assignOwner($sourceOwner);
        $this->inbox_id = $inbox->id;
        $this->dockable_type = $source->type;
        $this->dockable_id = $source->id;
        $this->presentation = $presentation;
        $this->assigned_by_type = $assignedBy->type;
        $this->assigned_by_id = $assignedBy->id;
        $this->assigned_at = CarbonImmutable::now();
    }

    // ----------[ Queries ]----------

    /**
     * The entry of the source in the chat, when it is docked there.
     */
    public static function findDocked(Inbox $inbox, DockIdentity $source): self|null
    {
        return self::query()->inInbox($inbox)->ofSource($source)->lockForUpdate()->first();
    }

    /**
     * The entry of this id in the chat, when it still docks this source there.
     */
    public static function findMatching(Inbox $inbox, string $entryId, DockIdentity $source): self|null
    {
        return self::query()
            ->inInbox($inbox)
            ->ofSource($source)
            ->whereKey($entryId)
            ->lockForUpdate()
            ->first();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inInbox(Builder $query, Inbox $inbox): void
    {
        $query->where('inbox_id', $inbox->id);
    }

    /**
     * Entries after the given one in newest-first order; all of them when none is given.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function olderThan(Builder $query, string|null $assignedAt, string|null $entryId): void
    {
        if ($assignedAt === null || $entryId === null) {
            return;
        }

        $query->where(fn (Builder $older) => $older->assignedBefore($assignedAt, $entryId));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSource(Builder $query, DockIdentity $source): void
    {
        $query->where('dockable_type', $source->type)->where('dockable_id', $source->id);
    }

    /**
     * The rows by assigned at, then id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byAssignedAt(Builder $query): void
    {
        $query->orderBy('assigned_at');
        $query->orderBy('id');
    }

    /**
     * The rows by assigned at descending, then id descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestAssignedFirst(Builder $query): void
    {
        $query->orderByDesc('assigned_at');
        $query->orderByDesc('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function assignedBefore(Builder $query, string $assignedAt, string $entryId): void
    {
        $query
            ->where('assigned_at', '<', $assignedAt)
            ->orWhere(fn (Builder $same) => $same->where('assigned_at', $assignedAt)->where('id', '<', $entryId));
    }
}
