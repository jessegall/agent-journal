<?php

declare(strict_types=1);

namespace App\Inboxes\Models;

use App\Actors\ActorReference;
use App\Assignments\Contracts\Assignee;
use App\Inboxes\Contracts\LabelledInbox;
use App\Inboxes\Dtos\InboxMembers;
use App\Inboxes\Events\InboxForwardingStarted;
use App\Inboxes\Events\InboxMessageNumberTaken;
use App\Inboxes\Events\InboxNameBound;
use App\Inboxes\Events\InboxOpened;
use App\Inboxes\Resources\InboxResource;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Messages\Exceptions\InboxUnavailable;
use App\Records\Contracts\ReadableModel;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Concerns\OrdersById;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 * @property-read Option<ActorReference> $personal_actor
 * @property-read Collection<int, InboxMember> $members
 * @property-read int|null $members_count
 *
 * @mixin \Eloquent
 */
#[Table('inboxes')]
final class Inbox extends JournalModel implements Assignee, LabelledInbox, ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;

    public const string ASSIGNEE_TYPE = 'inbox';

    public const string MAIN = 'main';

    /**
     * The start of the name that binds an actor's own inbox to that actor.
     */
    private const string PERSONAL_NAME_PREFIX = 'personal:';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'forwards_members' => 'boolean',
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
     * Binds the operational name to this inbox, so lookups by that name find it whoever its members are.
     */
    public function bindName(string $name): void
    {
        $this->name = $name;
        $this->saveAndAssert();
        $this->raise(new InboxNameBound($this->id, $name));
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): InboxResource
    {
        return InboxResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The actor this inbox is the personal inbox of; none for a shared or any other inbox.
     *
     * @return Attribute<Option<ActorReference>, never>
     */
    protected function personalActor(): Attribute
    {
        return Accessor::get(function (): Option {
            /**
             * @var Option<ActorReference> $actor
             */
            $actor = $this->actor();

            return $actor;
        });
    }

    // ----------[ Queries ]----------

    /**
     * The operational name that binds an actor's own inbox to that actor.
     */
    public static function resolvePersonalName(ActorReference $actor): string
    {
        return self::PERSONAL_NAME_PREFIX.$actor->text();
    }

    /**
     * @return Option<self>
     */
    public static function findNamed(string $name): Option
    {
        $inbox = self::query()->withName($name)->first();

        return Option::fromValue($inbox);
    }

    /**
     * The actor's personal inbox, which every admitted actor has.
     *
     * @throws InboxUnavailable
     */
    public static function findPersonalOf(ActorReference $actor): self
    {
        return self::query()->withName(self::resolvePersonalName($actor))->firstOr(
            InboxUnavailable::throwing()->forActor($actor->id),
        );
    }

    /**
     * The inbox the member set's address names; none while no inbox holds it.
     */
    public static function findAddressedTo(InboxMembers $members): self|null
    {
        return self::query()->addressedTo($members)->first();
    }

    /**
     * The oldest inbox whose current members are exactly these, locked for update; none when no inbox has them.
     */
    public static function findOldestLockedWithExactly(InboxMembers $members): self|null
    {
        return self::query()
            ->withExactly($members)
            ->oldestFirst()
            ->lockForUpdate()
            ->first();
    }

    /**
     * The inbox row locked for update until the transaction ends; a missing inbox is refused by its id.
     *
     * @throws InboxUnavailable
     */
    public static function findLockedById(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOr(InboxUnavailable::throwing()->forId($id));
    }

    public function inboxId(): string
    {
        return $this->id;
    }

    public function assigneeIdentity(): AssigneeIdentity
    {
        return new AssigneeIdentity(self::ASSIGNEE_TYPE, $this->id);
    }

    /**
     * @return HasMany<InboxMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(InboxMember::class);
    }

    // ----------[ Scopes ]----------

    /**
     * The inbox the member set's address names.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function addressedTo(Builder $query, InboxMembers $members): void
    {
        $query->whereIn('id', InboxMemberSet::query()->inboxIdOf($members->key()));
    }

    /**
     * The inboxes whose current members are exactly these.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withExactly(Builder $query, InboxMembers $members): void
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
     * The inboxes bound to no operational name: the conversations between their members.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unnamed(Builder $query): void
    {
        $query->whereNull('name');
    }

    /**
     * The inboxes the actor is attached to now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function attachedTo(Builder $query, ActorReference $actor): void
    {
        $query->whereIn('id', InboxMember::query()->active()->ofActor($actor)->inboxIds());
    }

    /**
     * The inbox of that name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withName(Builder $query, string $name): void
    {
        $query->where('name', $name);
    }

    /**
     * @return None|Some<ActorReference>
     */
    private function actor(): None|Some
    {
        if ($this->name === null || ! str_starts_with($this->name, self::PERSONAL_NAME_PREFIX)) {
            return None::create();
        }

        return new Some(ActorReference::fromText(substr($this->name, strlen(self::PERSONAL_NAME_PREFIX))));
    }
}
