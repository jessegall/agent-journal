<?php

declare(strict_types=1);

namespace App\Inboxes\Models;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\StoredActor;
use App\Agents\Contracts\EditorBinding;
use App\Agents\Models\Agent;
use App\Assignments\Contracts\Assignee;
use App\Inboxes\Contracts\LabelledInbox;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Events\InboxForwardingStarted;
use App\Inboxes\Events\InboxMessageNumberTaken;
use App\Inboxes\Events\InboxNameBound;
use App\Inboxes\Events\InboxOpened;
use App\Inboxes\Events\InboxRemovalRequested;
use App\Inboxes\Events\InboxRenamed;
use App\Inboxes\Models\Concerns\Api\InboxRelationApi;
use App\Inboxes\Models\Concerns\HoldsMessages;
use App\Inboxes\Policies\InboxPolicy;
use App\Inboxes\Resources\InboxResource;
use App\Mcp\Concerns\Linkable;
use App\Messages\Models\Message;
use App\Messages\Models\Upload;
use App\Models\Support\Accessor;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Concerns\OrdersById;
use App\Support\IdListPage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * @property string $id
 * @property string|null $name
 * @property string $label
 * @property bool $forwards_members
 * @property int $last_message_number
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property bool $is_removing
 * @property-read string $active_member_key
 * @property-read Collection<int, InboxMember> $activeMembers
 * @property-read int|null $active_members_count
 * @property-read Collection<int, Agent> $defaultInboxAgents
 * @property-read int|null $default_inbox_agents_count
 * @property-read Collection<int, User> $defaultInboxUsers
 * @property-read int|null $default_inbox_users_count
 * @property-read Option<EditorBinding> $editor_binding
 * @property-read InboxMemberSet|null $memberSet
 * @property-read Collection<int, InboxMember> $members
 * @property-read int|null $members_count
 * @property-read Collection<int, Message> $messages
 * @property-read int|null $messages_count
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, Upload> $uploads
 * @property-read int|null $uploads_count
 *
 * @mixin \Eloquent
 */
#[Table('inboxes')]
#[UsePolicy(InboxPolicy::class)]
class Inbox extends JournalModel implements Assignee, LabelledInbox, RootModel
{
    use HoldsMessages;
    use InboxRelationApi;
    use Linkable;
    use OrdersById;

    public const string ASSIGNEE_TYPE = 'inbox';

    public const string MAIN = 'main';

    public const string SYSTEM = 'system';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'forwards_members' => 'boolean',
            'is_removing' => 'boolean',
            'last_message_number' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Opens a new inbox with this label and no members; a label only changes what it is shown as.
     */
    public static function create(string $label): self
    {
        $inbox = new self();
        $inbox->label = $label;
        $inbox->saveAndAssert();

        $inbox->raise(new InboxOpened($inbox->id));

        return $inbox;
    }

    // ----------[ Mutations ]----------

    /**
     * Marks this inbox for removal so it no longer opens while its contents are being removed.
     */
    public function beginRemoval(): void
    {
        $this->is_removing = true;
        $this->saveAndAssert();
        $this->raise(new InboxRemovalRequested($this->id));
    }

    /**
     * Deletes this inbox once its removal has emptied it.
     */
    public function remove(): void
    {
        $this->delete();
    }

    /**
     * Binds the operational name to this inbox, so lookups by that name find it whoever its members are.
     */
    public function bindName(string $name): void
    {
        $this->name = $name;
        $this->saveAndAssert();
        $this->raise(new InboxNameBound($this->id, $name));
    }

    /** Changes the displayed label of this inbox. */
    public function rename(string $label): void
    {
        $this->label = $label;
        $this->saveAndAssert();
        $this->raise(new InboxRenamed($this->id));
    }

    /**
     * Makes this inbox forward its messages to its members.
     */
    public function forwardToMembers(): void
    {
        $this->forwards_members = true;
        $this->saveAndAssert();
        $this->raise(new InboxForwardingStarted($this->id));
    }

    /**
     * Takes the number of the inbox's next message on this locked row: the first message of an inbox is 1.
     */
    public function takeMessageNumber(): int
    {
        $this->last_message_number++;
        $this->saveAndAssert();
        $this->raise(new InboxMessageNumberTaken($this->id));

        return $this->last_message_number;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the inbox is addressed to exactly these members, read from its loaded member set.
     */
    public function isAddressedTo(InboxMemberGroup $members): bool
    {
        return $this->memberSet?->member_key === $members->key();
    }

    /**
     * Whether the inbox is bound to an operational name, so it may hold work.
     */
    public function isNamed(): bool
    {
        return $this->name !== null;
    }

    public function hasActiveMember(ActorReference $actor): bool
    {
        return $this->activeMemberOf($actor)->isDefined();
    }

    /**
     * Whether any inbox is found by the member set of this key.
     */
    public function isMemberKeyTaken(string $memberKey): bool
    {
        return self::query()->addressedBy($memberKey)->exists();
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): InboxResource
    {
        return InboxResource::from($this);
    }

    public function assigneeIdentity(): AssigneeIdentity
    {
        return new AssigneeIdentity(self::ASSIGNEE_TYPE, $this->id);
    }

    /**
     * The actor's membership that has not ended, none when the actor is no member.
     *
     * @return Option<InboxMember>
     */
    public function activeMemberOf(ActorReference $actor): Option
    {
        $member = $this->activeMembers->first(static fn (InboxMember $member) => $member->actor->isSameAs($actor));

        return Option::fromValue($member);
    }

    /**
     * The members of one type of actor who have not left, in the order they joined.
     *
     * @param  class-string<StoredActor>  $class
     * @return list<ActorReference>
     */
    public function activeActorsOfType(string $class): array
    {
        $type = ActorReference::storedTypeOf($class);
        $members = $this->activeMembers->filter(static fn (InboxMember $member) => $member->actor_type === $type);

        return array_values($members->map(static fn (InboxMember $member) => $member->actor)->all());
    }

    /**
     * @return list<ActorReference>
     */
    public function activeActors(): array
    {
        return array_values($this->activeMembers->map(static fn (InboxMember $member) => $member->actor)->all());
    }

    public function inboxId(): string
    {
        return $this->id;
    }

    // ----------[ Accessors ]----------

    /**
     * The key of the group of actors in the inbox now.
     *
     * @return Attribute<string, never>
     */
    protected function activeMemberKey(): Attribute
    {
        return Accessor::get(function () {
            $actors = $this->activeActors();

            return InboxMemberGroup::of($actors)->key();
        });
    }

    /**
     * The editor binding that edits through this inbox; none for an ordinary inbox, or when no domain gives agents
     * editors.
     *
     * @return Attribute<Option<EditorBinding>, never>
     */
    protected function editorBinding(): Attribute
    {
        return Accessor::get($this->boundEditor(...));
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<InboxMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(InboxMember::class);
    }

    /**
     * The members who have not left, in the order they joined.
     *
     * @return HasMany<InboxMember, $this>
     */
    public function activeMembers(): HasMany
    {
        return $this->members()->active()->inJoinOrder();
    }

    /**
     * The exact set of members this inbox is found by, while it has members.
     *
     * @return HasOne<InboxMemberSet, $this>
     */
    public function memberSet(): HasOne
    {
        return $this->hasOne(InboxMemberSet::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function defaultInboxUsers(): HasMany
    {
        return $this->hasMany(User::class, 'default_inbox_id');
    }

    /**
     * @return HasMany<Agent, $this>
     */
    public function defaultInboxAgents(): HasMany
    {
        return $this->hasMany(Agent::class, 'default_inbox_id');
    }

    // ----------[ Internals ]----------

    /**
     * @return Option<EditorBinding>
     */
    private function boundEditor(): Option
    {
        if ($this->relationResolver(self::class, 'scriptEditor') === null) {
            return None::create();
        }

        $binding = $this->getRelationValue('scriptEditor');
        $isEditorBinding = $binding instanceof EditorBinding;

        if (! $isEditorBinding) {
            return None::create();
        }

        return new Some($binding);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withMemberCount(Builder $query, int $count): void
    {
        $query->whereHas('members', fn (Builder $members) => $members->active(), '=', $count);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function active(Builder $query): void
    {
        $query->where('is_removing', false);
    }

    /**
     * The inbox the member set's address names.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function addressedTo(Builder $query, InboxMemberGroup $members): void
    {
        $query->addressedBy($members->key());
    }

    /**
     * The inboxes addressed to the members when they are given; none when they are not.
     *
     * @param  Builder<self>  $query
     * @param  Option<InboxMemberGroup>  $members
     */
    #[Scope]
    protected function addressedToIfGiven(Builder $query, Option $members): void
    {
        if ($members->isEmpty()) {
            $query->whereKey([]);

            return;
        }

        $query->addressedTo($members->get());
    }

    /**
     * The inbox found by the member set of this key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function addressedBy(Builder $query, string $memberKey): void
    {
        $query->whereHas('memberSet', static fn (Builder $address) => $address->whereKey($memberKey));
    }

    /**
     * The inboxes whose current members are exactly these.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withExactly(Builder $query, InboxMemberGroup $members): void
    {
        $query->whereIn('id', InboxMember::query()->inboxIdsWithExactly($members));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forwarding(Builder $query): void
    {
        $query->where('forwards_members', true);
    }

    /**
     * The named inboxes on one page after its cursor, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function namedOnIdPage(Builder $query, IdListPage $page): void
    {
        $query->named()->oldestFirst()->onIdPage($page);
    }

    /**
     * The inboxes bound to an operational name, such as main, system or an actor's own, which hold work as assignees.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function named(Builder $query): void
    {
        $query->whereNotNull('name');
    }

    /**
     * The named inbox an assignment to this assignee goes to.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function namedFor(Builder $query, AssigneeIdentity $assignee): void
    {
        $query->named()->whereKey($assignee->id);
    }

    /**
     * The inboxes bound to no operational name: direct communication between their members.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unnamed(Builder $query): void
    {
        $query->whereNull('name');
    }

    /**
     * The inboxes whose ids the query of ids does not hold.
     *
     * @param  Builder<self>  $query
     * @param  Builder<covariant Model>  $ids
     */
    #[Scope]
    protected function withoutIds(Builder $query, Builder $ids): void
    {
        $query->whereNotIn('id', $ids);
    }

    /**
     * The inboxes with messages sent in the window, each with only those messages loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withMessagesSentBetween(Builder $query, CarbonImmutable $from, CarbonImmutable $until): void
    {
        $query->whereHas('messages', static fn (Builder $messages) => $messages->sentBetween($from, $until))
            ->with(['messages' => static fn (HasMany $messages) => $messages->sentBetween($from, $until)]);
    }

    /**
     * The forwarding inboxes the actor is attached to now, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function forwardingFor(Builder $query, ActorReference $actor): void
    {
        $query->forwarding()->attachedTo($actor)->oldestFirst();
    }

    /**
     * The inboxes the actor is attached to now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function attachedTo(Builder $query, ActorReference $actor): void
    {
        $query->whereIn('id', InboxMember::query()->active()->ownedBy($actor)->inboxIds());
    }

    /**
     * The inbox of that name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withName(Builder $query, string $name): void
    {
        $query->where('name', $name);
    }

    /**
     * The inboxes whose label holds the words, in any case.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function labelHolding(Builder $query, string $words): void
    {
        $pattern = "%{$words}%";

        $query->whereLike('label', $pattern, caseSensitive: false);
    }

    /**
     * The messages of the record.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'inbox_id');
    }

    /**
     * The files uploaded with the record's messages, whoever uploaded them.
     *
     * @return HasManyThrough<Upload, Message, $this>
     */
    public function uploads(): HasManyThrough
    {
        return $this->hasManyThrough(Upload::class, Message::class, 'inbox_id', 'message_id')->acrossActors();
    }
}
