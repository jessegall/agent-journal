<?php

declare(strict_types=1);

namespace App\Inboxes\Models;

use App\Inboxes\Events\InboxMemberSetDetached;
use App\Inboxes\Exceptions\InboxAddressTaken;
use App\Inboxes\Resources\InboxMemberSetResource;
use App\Mcp\Concerns\Linkable;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The address of one exact current member set: the inbox those members reach when they open an inbox together.
 *
 * @property string $member_key
 * @property string $inbox_id
 *
 * @mixin \Eloquent
 */
#[Table('inbox_member_sets')]
final class InboxMemberSet extends JournalModel implements RootModel
{
    use Linkable;

    public $timestamps = false;

    protected $primaryKey = 'member_key';

    // ----------[ Constructors ]----------

    /**
     * Records the inbox as the address of the member set with this key; a concurrent open that recorded it first makes
     * the whole attempt run again.
     *
     * @throws InboxAddressTaken
     */
    public static function create(string $memberKey, Inbox $inbox): self
    {
        $address = new self();
        $address->member_key = $memberKey;
        $address->inbox_id = $inbox->id;
        $address->assertInserted($address->insertIfAbsent());

        return $address;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the address away from its inbox; the inbox keeps its members and messages.
     */
    public function detach(): void
    {
        $this->deleteAndAssert();
        $this->raise(new InboxMemberSetDetached($this->inbox_id, $this->member_key));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): InboxMemberSetResource
    {
        return InboxMemberSetResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * @throws InboxAddressTaken when another open recorded the address first
     */
    private function assertInserted(bool $isInserted): void
    {
        if (! $isInserted) {
            throw InboxAddressTaken::forKey($this->member_key);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * The address the inbox holds.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Only the inbox of the address with this key, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inboxIdOf(Builder $query, string $memberKey): void
    {
        $query->whereKey($memberKey)->select('inbox_id');
    }

    /**
     * The inbox the record belongs to.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }
}
