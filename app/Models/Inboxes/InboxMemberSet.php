<?php

declare(strict_types=1);

namespace App\Models\Inboxes;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\RaisesEvents;
use App\Contracts\Events\EventSource;
use App\Inboxes\Exceptions\InboxAddressTaken;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Records\Values\ReadOrder;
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
final class InboxMemberSet extends JournalModel implements EventSource, ReadableModel
{
    use BoundedReads;
    use Linkable;
    use RaisesEvents;

    public $timestamps = false;

    protected $primaryKey = 'member_key';

    // ----------[ Constructors ]----------

    /**
     * Records the inbox as the address of the member set with this key; a concurrent open that recorded it first makes
     * the whole attempt run again.
     *
     * @throws InboxAddressTaken
     */
    public static function record(string $memberKey, Inbox $inbox): void
    {
        $address = new self();
        $address->member_key = $memberKey;
        $address->inbox_id = $inbox->id;

        if (! $address->insertIfAbsent()) {
            throw InboxAddressTaken::forKey($memberKey);
        }
    }

    // ----------[ Mutations ]----------

    /**
     * Takes away the address the inbox holds, if it holds one; its members and messages stay.
     */
    public static function detach(Inbox $inbox): void
    {
        self::query()->ofInbox($inbox->id)->first()?->deleteAndAssert();
    }

    // ----------[ Queries ]----------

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
