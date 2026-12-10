<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Events\DockChanged;
use Domain\Chat\Models\Concerns\BelongsToChat;
use Domain\Chat\Resources\DockEntryResource;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $chat_id
 * @property string $dockable_type
 * @property string $dockable_id
 * @property string $presentation
 * @property string $assigned_by_type
 * @property string $assigned_by_id
 * @property CarbonImmutable $assigned_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Chat $chat
 * @property-read RecordMetadata $record_metadata
 * @property-read DockIdentity $source
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class DockEntry extends JournalModel
{
    use BelongsToChat;
    use Linkable;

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
     * Docks the source in the locked chat, its caller has found no entry of
     * it there.
     */
    public static function create(
        Inbox $inbox,
        DockIdentity $source,
        ActorReference $assignedBy,
        string $presentation = DockDefinition::DEFAULT_PRESENTATION,
    ): self {
        $entry = new self();
        $entry->setDock($inbox, $source, $presentation, $assignedBy);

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
        $this->raise(new DockChanged($this->chat_id));
    }

    /**
     * The presentation to show: the one chosen when the owner still offers it, else the owner's default.
     */
    public function presentationIn(DockDefinition $definition): string
    {
        if ($this->offersPresentation($definition)) {
            return $this->presentation;
        }

        return DockDefinition::DEFAULT_PRESENTATION;
    }

    // ----------[ Getters ]----------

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

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Chat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class, 'chat_id');
    }

    // ----------[ Internals ]----------

    private function setDock(
        Inbox $inbox,
        DockIdentity $source,
        string $presentation,
        ActorReference $assignedBy,
    ): void {
        $this->assignToChat($inbox->id);
        $this->dockable_type = $source->type;
        $this->dockable_id = $source->id;
        $this->presentation = $presentation;
        $this->assigned_by_type = $assignedBy->type;
        $this->assigned_by_id = $assignedBy->id;
        $this->assigned_at = CarbonImmutable::now();
    }

    // ----------[ Scopes ]----------

    /**
     * Entries after the given one in newest-first order; all of them when none is given.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function olderThan(Builder $query, string|null $assignedAt = null, string|null $entryId = null): void
    {
        if ($this->hasIncompleteDockPosition($assignedAt, $entryId)) {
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

    private function offersPresentation(DockDefinition $definition): bool
    {
        return in_array($this->presentation, $definition->presentations, true);
    }

    /**
     * @phpstan-assert-if-false !=null $assignedAt
     * @phpstan-assert-if-false !=null $entryId
     */
    private function hasIncompleteDockPosition(string|null $assignedAt = null, string|null $entryId = null): bool
    {
        return $assignedAt === null || $entryId === null;
    }
}
