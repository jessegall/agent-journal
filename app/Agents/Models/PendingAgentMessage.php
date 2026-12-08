<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\Events\PendingAgentMessageDelivered;
use App\Agents\Resources\PendingAgentMessageResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\Concerns\InsertsRecordSets;
use App\Support\Concerns\OrdersByCreation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
 * @property-read non-falsy-string $receipt_key
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
final class PendingAgentMessage extends JournalModel implements RootModel
{
    use BelongsToOneActor;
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
    public const string RECEIPT_PREFIX = 'pending-message:';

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
            $message->requestAttention($agent, $origin, $text);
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

    // ----------[ Getters ]----------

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

    // ----------[ Internals ]----------

    private function requestAttention(ActorReference $agent, AttentionOrigin $origin, string $text): void
    {
        $this->origin_type = $origin->type;
        $this->origin_id = $origin->id;
        $this->lines = [$text];
        $this->requests_attention = true;
        $this->belongTo($agent);
    }

    /**
     * The waiting messages, oldest first, as many as one delivery hands over.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function deliveryBatch(Builder $query): void
    {
        $query->byCreatedAt()->limit(self::DELIVERY_LIMIT);
    }

    // ----------[ Queries ]----------

    /**
     * The id of the message a receipt key names; none for a key of anything else.
     *
     * @return Option<string>
     */
    public static function resolveIdInReceipt(string $receiptKey): Option
    {
        $isMessageReceipt = str_starts_with($receiptKey, self::RECEIPT_PREFIX);

        if (! $isMessageReceipt) {
            return None::create();
        }

        $prefixLength = strlen(self::RECEIPT_PREFIX);

        return new Some(substr($receiptKey, $prefixLength));
    }
}
