<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Enums\SubagentDeliveryStatus;
use App\Agents\Enums\SubagentOriginType;
use App\Agents\Events\SubagentOriginDelivered;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * One message to send an agent about a delegated job, a brief, a clarification, an outcome or a wait's release, kept
 * under its work key with its own prompt until an accepted turn delivered it.
 *
 * @property string $id
 * @property string $job_id
 * @property string $work_key
 * @property SubagentOriginType $origin_type
 * @property string $prompt
 * @property string $issuing_session_id
 * @property SubagentDeliveryStatus $delivery_state
 * @property int $retry_count
 *
 * @mixin \Eloquent
 */
final class SubagentOrigin extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origin_type' => SubagentOriginType::class,
            'delivery_state' => SubagentDeliveryStatus::class,
            'retry_count' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the message to send about the job under its work key, waiting to be delivered.
     */
    public static function create(
        SubagentJob $job,
        string $workKey,
        SubagentOriginType $type,
        string $prompt,
        string $issuingSessionId,
    ): self {
        $origin = new self();
        $origin->job_id = $job->id;
        $origin->work_key = $workKey;
        $origin->origin_type = $type;
        $origin->prompt = $prompt;
        $origin->issuing_session_id = $issuingSessionId;
        $origin->delivery_state = SubagentDeliveryStatus::Pending;
        $origin->retry_count = 0;
        $origin->saveAndAssert();

        return $origin;
    }

    // ----------[ Mutations ]----------

    /**
     * An accepted turn delivered it; delivering it again changes nothing.
     */
    public function markDelivered(): void
    {
        if ($this->delivery_state === SubagentDeliveryStatus::Delivered) {
            return;
        }

        $this->delivery_state = SubagentDeliveryStatus::Delivered;
        $this->saveAndAssert();
        $this->raise(new SubagentOriginDelivered($this->id, $this->job_id));
    }

    // ----------[ Predicates ]----------

    public function isDelivered(): bool
    {
        return $this->delivery_state === SubagentDeliveryStatus::Delivered;
    }

    // ----------[ Queries ]----------

    /**
     * The origin kept under this work key, or null when none is.
     */
    public static function findWithKey(string $workKey): self|null
    {
        return self::query()->withKey($workKey)->first();
    }

    /**
     * The origins kept under these work keys, each locked until the change in hand commits; keys of other work find
     * nothing.
     *
     * @param  list<string>  $workKeys
     * @return list<self>
     */
    public static function findLockedWithKeys(array $workKeys): array
    {
        return array_values(self::query()->withKeys($workKeys)->inIdOrder()->lockForUpdate()->get()->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withKey(Builder $query, string $workKey): void
    {
        $query->where('work_key', $workKey);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $workKeys
     */
    #[Scope]
    protected function withKeys(Builder $query, array $workKeys): void
    {
        $query->whereIn('work_key', $workKeys);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inIdOrder(Builder $query): void
    {
        $query->orderBy('id');
    }
}
