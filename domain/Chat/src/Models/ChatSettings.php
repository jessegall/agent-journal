<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Engine\Domains\RootModel;
use Domain\Chat\Events\ChatSettingsUpdated;
use Domain\Chat\Models\Concerns\Api\ChatSettingsRelationApi;
use Domain\Chat\Resources\ChatSettingsResource;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * What a user set for one chat. A chat nobody changed has none, and every setting as it is by default.
 *
 * @property string $id
 * @property string $inbox_id
 * @property bool $lets_subagents_read_outside
 * @property bool $notifies_when_behind
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> inChats(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> lettingSubagentsReadOutside()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> silentWhenBehind()
 *
 * @mixin \Eloquent
 */
#[Table('chat_settings')]
final class ChatSettings extends RootModel
{
    use ChatSettingsRelationApi;

    /**
     * Whether changes to this row need timestamps.
     */
    public $timestamps = false;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'lets_subagents_read_outside' => false,
        'notifies_when_behind' => true,
    ];

    /**
     * Whether a chat that is behind gives a notice is internal to the chat.
     *
     * @var list<string>
     */
    protected $hidden = ['notifies_when_behind'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'lets_subagents_read_outside' => 'boolean',
            'notifies_when_behind' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The settings of the chat, unsaved while nobody changed one.
     */
    public static function ofChat(string $inboxId): self
    {
        foreach (self::query()->inChats([$inboxId])->option() as $settings) {
            return $settings;
        }

        $settings = new self();
        $settings->inbox_id = $inboxId;

        return $settings;
    }

    // ----------[ Mutations ]----------

    /**
     * Lets the subagents of the chat read outside their folder, or keeps them in it.
     */
    public function letSubagentsReadOutside(bool $isAllowed): void
    {
        $this->lets_subagents_read_outside = $isAllowed;
        $this->saveChange();
    }

    /**
     * Turns the notices that the copy of the chat's agent is behind on or off.
     */
    public function notifyWhenBehind(bool $isNotified): void
    {
        $this->notifies_when_behind = $isNotified;
        $this->saveChange();
    }

    // ----------[ Relations ]----------

    /**
     * The chat the settings are of.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ChatSettingsResource
    {
        return ChatSettingsResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Saves the settings and announces that they changed.
     */
    private function saveChange(): void
    {
        $this->save();

        $this->raise(new ChatSettingsUpdated($this->inbox_id));
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the settings of the chats.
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
     * Keeps those that let subagents read outside their folder.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lettingSubagentsReadOutside(Builder $query): void
    {
        $query->where('lets_subagents_read_outside', true);
    }

    /**
     * Keeps those whose agent gets no notice that its copy of the project is behind.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function silentWhenBehind(Builder $query): void
    {
        $query->where('notifies_when_behind', false);
    }
}
