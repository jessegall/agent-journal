<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Profiles\Models\ScriptEditorBinding;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Concerns\IsReadOnly;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * An inbox seen as a chat: the same row, with the records a chat has of its own, such as the marks shown in it.
 *
 * @property-read Collection<int, ActivityMark> $marks
 * @property-read Collection<int, DockEntry> $dockEntries
 * @property-read ScriptEditorBinding|null $scriptEditor
 */
final class Chat extends Inbox
{
    use IsReadOnly;

    protected $table = 'inboxes';

    // ----------[ Getters ]----------

    /**
     * A chat is linked and named as the inbox it is.
     */
    public function getMorphClass(): string
    {
        return Inbox::linkType();
    }

    /**
     * The entry that docks the source in this chat, none when it is not docked here.
     *
     * @return Option<DockEntry>
     */
    public function dockEntryOf(DockIdentity $source): Option
    {
        return Option::fromValue($this->dockEntries()->ofSource($source)->first());
    }

    /**
     * The first entries of the chat's dock in the order they were docked.
     *
     * @return Collection<int, DockEntry>
     */
    public function dockEntriesByAssignedAt(int $limit): Collection
    {
        return $this->dockEntries()->byAssignedAt()->limit($limit)->get();
    }

    /**
     * The entries docked before the given one, newest first; the newest of all when none is given.
     *
     * @return Collection<int, DockEntry>
     */
    public function dockEntriesOlderThan(string|null $assignedAt, string|null $entryId, int $limit): Collection
    {
        return $this->dockEntries()->olderThan($assignedAt, $entryId)->newestAssignedFirst()->limit($limit)->get();
    }

    /**
     * The mark that stands for the source in this chat, none when the source was never shown here.
     *
     * @return Option<ActivityMark>
     */
    public function markOf(RecordIdentity $source): Option
    {
        return Option::fromValue($this->marks()->forSource($source)->first());
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<DockEntry, $this>
     */
    public function dockEntries(): HasMany
    {
        return $this->hasMany(DockEntry::class, 'inbox_id');
    }

    /**
     * The script editor this inbox belongs to, when it is one's inbox.
     *
     * @return HasOne<ScriptEditorBinding, $this>
     */
    public function scriptEditor(): HasOne
    {
        return $this->hasOne(ScriptEditorBinding::class, 'inbox_id');
    }

    /**
     * @return HasMany<ActivityMark, $this>
     */
    public function marks(): HasMany
    {
        return $this->hasMany(ActivityMark::class, 'chat_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an actor who is no member of the chat, and a script editor's inbox, which is no chat to dock in.
     *
     * @throws ChatUnavailable
     */
    public function assertAttached(ActorReference $actor): void
    {
        if ($this->scriptEditor !== null || ! $this->hasActiveMember($actor)) {
            throw ChatUnavailable::notAttached($this->id);
        }
    }

    // ----------[ Queries ]----------

    /**
     * The inbox seen as a chat: the same record, read from what the inbox already holds, with no query.
     */
    public static function of(Inbox $inbox): self
    {
        return new self()->newFromBuilder($inbox->getRawOriginal());
    }

    // ----------[ Scopes ]----------

    /**
     * The chats that dock the source.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function docking(Builder $query, DockIdentity $source): void
    {
        $query->whereHas('dockEntries', static fn (Builder $entries) => $entries->ofSource($source));
    }

    /**
     * The chat of the inbox: an inbox has one chat, and it is that inbox's own row.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofInbox(Builder $query, string $inboxId): void
    {
        $query->whereKey($inboxId);
    }
}
