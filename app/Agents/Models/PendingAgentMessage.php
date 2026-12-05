<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\Events\PendingAgentMessageDelivered;
use App\Agents\Resources\PendingAgentMessageResource;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Concerns\InsertsRecordSets;
use App\Support\Concerns\OrdersByCreation;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $origin_type
 * @property string $origin_id
 * @property list<string> $lines
 * @property bool $requests_attention
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string $receipt_key
 *
 * @mixin \Eloquent
 */
final class PendingAgentMessage extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use InsertsRecordSets;
    use Linkable;
    use OrdersByCreation;

    /**
     * The most deliveries one hook hands over, with all their lines.
     */
    public const int DELIVERY_LIMIT = 50;

    /**
     * How a waiting message's lines are named as context lines with a receipt: this, then the row's id.
     */
    private const string RECEIPT_PREFIX = 'pending-message:';

    /**
     * @return array<string, string>
     *
     * @column lines list<string>
     */
    protected function casts(): array
    {
        return [
            'lines' => 'array',
            'requests_attention' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps a message for the agent for each text, each asking for its attention, in one insert.
     *
     * @param  list<string>  $texts
     * @return list<string> the ids of the rows written
     */
    public static function createMany(ActorReference $agent, AttentionOrigin $origin, array $texts): array
    {
        $messages = [];

        foreach ($texts as $text) {
            $message = new self();
            $message->origin_type = $origin->type;
            $message->origin_id = $origin->id;
            $message->lines = [$text];
            $message->requests_attention = true;
            $message->belongTo($agent);
            $messages[] = $message;
        }

        return self::insertRecords($messages);
    }

    // ----------[ Mutations ]----------

    /**
     * The reply the agent received held every line of the message, so it is no longer waiting.
     */
    public function consume(): void
    {
        $this->deleteAndAssert();
        $this->raise(new PendingAgentMessageDelivered($this->id, $this->actor_id));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): PendingAgentMessageResource
    {
        return PendingAgentMessageResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The receipt key the message's lines carry into a reply.
     *
     * @return Attribute<non-falsy-string, never>
     */
    protected function receiptKey(): Attribute
    {
        return Accessor::get(fn () => self::RECEIPT_PREFIX.$this->id);
    }

    // ----------[ Queries ]----------

    /**
     * The messages waiting for the agent, oldest first and locked, as many as one hook hands over.
     *
     * @return list<self>
     */
    public static function findLockedWaitingFor(ActorReference $agent): array
    {
        $messages = self::query()
            ->ownedBy($agent)
            ->byCreatedAt()
            ->lockForUpdate()
            ->limit(self::DELIVERY_LIMIT)
            ->get();

        return array_values($messages->all());
    }

    /**
     * The waiting message a receipt key names, locked; none for a key of anything else or a message already consumed.
     */
    public static function findLockedOfReceipt(string $receiptKey): self|null
    {
        if (! str_starts_with($receiptKey, self::RECEIPT_PREFIX)) {
            return null;
        }

        $prefixLength = strlen(self::RECEIPT_PREFIX);
        $id = substr($receiptKey, $prefixLength);

        return self::query()->whereKey($id)->lockForUpdate()->first();
    }

    public static function countFor(ActorReference $agent): int
    {
        return self::query()->ownedBy($agent)->count();
    }
}
