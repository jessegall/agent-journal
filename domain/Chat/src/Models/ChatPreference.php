<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Chat\Events\ChatPinned;
use Domain\Chat\Events\ChatPreferenceUpdated;
use Domain\Chat\Events\ChatTabMoved;
use Domain\Chat\Events\ChatUnpinned;
use Domain\Chat\Events\FavoriteChatAdded;
use Domain\Chat\Events\FavoriteChatRemoved;
use Domain\Chat\Models\Concerns\Api\ChatPreferenceRelationApi;
use Domain\Chat\Resources\ChatPreferenceResource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * The actor's favorite and custom tab positions for one chat.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property bool $is_favorite
 * @property ClearableOption<float> $pinned_position
 * @property ClearableOption<float> $tab_position
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> favorites()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> inChat(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> inChats(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('chat_preferences')]
final class ChatPreference extends RootModel
{
    use BelongsToOneActor;
    use ChatPreferenceRelationApi;

    /**
     * Whether changes to this row need timestamps.
     */
    public $timestamps = false;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_favorite' => false];

    /**
     * {@inheritDoc}
     *
     * @column pinned_position ClearableOption<float>
     * @column tab_position ClearableOption<float>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'pinned_position' => ClearableOption::class,
            'tab_position' => ClearableOption::class,
            'is_favorite' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Gives an unsaved preference for a member who has no custom settings.
     */
    public static function forMember(InboxContract $chat, Actor $actor): self
    {
        $preferences = self::query()->forActor($actor)->inChat($chat->id);

        foreach ($preferences->option() as $preference) {
            return $preference;
        }

        $preference = new self();

        $preference->setInbox($chat);
        $preference->setActor($actor);

        return $preference;
    }

    // ----------[ Mutations ]----------

    /**
     * Puts the tab among the pinned tabs while keeping its position.
     */
    public function pin(float $defaultPosition): void
    {
        if ($this->isPinned()) {
            return;
        }

        $this->pinned_position = $this->position($defaultPosition);

        $this->saveChange(new ChatPinned($this->inbox_id, $this->actor_id));
    }

    /**
     * Returns the tab to the unpinned group.
     */
    public function unpin(): void
    {
        if (! $this->isPinned()) {
            return;
        }

        $this->pinned_position->clear();

        $this->saveChange(new ChatUnpinned($this->inbox_id, $this->actor_id));
    }

    /**
     * Places the tab between its neighbors or at either end.
     *
     * @param  float  $defaultPosition
     * @param  Option<float>  $after
     * @param  Option<float>  $before
     */
    public function moveBetween(float $defaultPosition, Option $after, Option $before): void
    {
        $position = match (true) {
            $after->isDefined() && $before->isDefined() => ($after->get() + $before->get()) / 2,
            $after->isDefined() => $after->get() + 1,
            $before->isDefined() => $before->get() - 1,
            default => $this->position($defaultPosition),
        };

        if ($position === $this->position($defaultPosition)) {
            return;
        }

        if ($this->isPinned()) {
            $this->pinned_position = $position;
        }

        if ($position === $defaultPosition) {
            $this->tab_position->clear();
        } else {
            $this->tab_position = $position;
        }

        $this->saveChange(new ChatTabMoved($this->inbox_id, $this->actor_id));
    }

    /**
     * Includes the chat in the actor's favorites.
     */
    public function addFavorite(): void
    {
        if ($this->is_favorite) {
            return;
        }

        $this->is_favorite = true;

        $this->saveChange(new FavoriteChatAdded($this->inbox_id, $this->actor_id));
    }

    /**
     * Removes the chat from the actor's favorites.
     */
    public function removeFavorite(): void
    {
        if (! $this->is_favorite) {
            return;
        }

        $this->is_favorite = false;

        $this->saveChange(new FavoriteChatRemoved($this->inbox_id, $this->actor_id));
    }

    // ----------[ Relations ]----------

    /**
     * The inbox shown as the chat.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the tab has a place among the pinned tabs.
     */
    public function isPinned(): bool
    {
        return $this->pinned_position->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The tab's position within its group.
     */
    public function position(float $defaultPosition): float
    {
        return $this->pinned_position->orElse($this->tab_position)->getOrElse($defaultPosition);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ChatPreferenceResource
    {
        return ChatPreferenceResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Whether the chat has a favorite or a custom position to keep.
     */
    private function hasPreferences(): bool
    {
        return $this->is_favorite || $this->isPinned() || $this->tab_position->isDefined();
    }

    /**
     * Records the new preference or drops the row when all preferences are back at their defaults.
     */
    private function saveChange(ChatPreferenceUpdated $event): void
    {
        if ($this->hasPreferences()) {
            $this->save();
        } else {
            $this->delete();
        }

        $this->raise($event);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the preferences for one chat.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function inChat(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Keeps the preferences for the supplied set of chats.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $inboxIds
     */
    #[Scope]
    protected function inChats(Builder $query, array $inboxIds): void
    {
        $query->whereIn('inbox_id', $inboxIds);
    }

    /**
     * Keeps chats marked as favorites.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function favorites(Builder $query): void
    {
        $query->where('is_favorite', true);
    }
}
