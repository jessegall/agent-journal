<?php

declare(strict_types=1);

namespace App\Inboxes\Models;

use App\Inboxes\Exceptions\InboxAddressTaken;
use App\Inboxes\Resources\InboxMemberSetResource;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Records\Dtos\ReadOrder;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The address of one exact current member set: the inbox those members reach when they open an inbox together.
 *
 * @property string $member_key
 * @property string $inbox_id
 *
 * @mixin \Eloquent
 */
#[Table('inbox_member_sets')]
final class InboxMemberSet extends JournalModel implements ReadableModel
{
    use BoundedReads;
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
     * Takes away the address the inbox holds, if it holds one; its members and messages stay.
     */
    public static function detach(Inbox $inbox): void
    {
        $address = self::findForInbox($inbox->id);

        if ($address !== null) {
            $address->deleteAndAssert();
        }
    }

    // ----------[ Transformers ]----------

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

    // ----------[ Queries ]----------

    /**
     * The address the inbox holds; none when it holds none.
     */
    public static function findForInbox(string $inboxId): self|null
    {
        return self::query()->ofInbox($inboxId)->first();
    }

    /**
     * The address of the member set with this key, locked for update until the transaction ends; none when no inbox
     * holds it.
     */
    public static function findLocked(string $memberKey): self|null
    {
        return self::query()->whereKey($memberKey)->lockForUpdate()->first();
    }

    /**
     * Whether some inbox holds the address of the member set with this key.
     */
    public static function isHeld(string $memberKey): bool
    {
        return self::query()->whereKey($memberKey)->exists();
    }

    public function defaultReadOrder(): ReadOrder
    {
        return ReadOrder::by([], $this->getKeyName());
    }

    // ----------[ Scopes ]----------

    /**
     * The address the inbox holds.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofInbox(Builder $query, string $inboxId): void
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
}
