<?php

declare(strict_types=1);

namespace App\Models\Agents;

use App\Agents\Exceptions\FirstMessageRetryRefused;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\OrdersById;
use App\Events\Agents\FirstMessageRetryTaken;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The first message of a new conversation whose delivery failed, with why: its owner may have it sent again once, to
 * the same conversation, as the same message; no conversation, agent or message is made again.
 *
 * @property string $id
 * @property string $agent_id
 * @property string $inbox_id
 * @property string $body
 * @property string $failure
 * @property CarbonImmutable $failed_at
 * @property CarbonImmutable|null $retried_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class FirstMessageDelivery extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;

    /**
     * The most of a failure's words a delivery keeps.
     */
    public const int FAILURE_MAXIMUM = 500;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'failed_at' => 'immutable_datetime',
            'retried_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the one retry the delivery allows.
     *
     * @throws FirstMessageRetryRefused when it was retried already
     */
    public function takeRetry(): void
    {
        if ($this->retried_at !== null) {
            throw FirstMessageRetryRefused::alreadyRetried($this->agent_id);
        }

        $this->retried_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new FirstMessageRetryTaken($this->agent_id));
    }

    // ----------[ Queries ]----------

    /**
     * Keeps the failed first message of the agent's new conversation; a second failure, of its one retry, keeps the
     * newest reason.
     */
    public static function recordFailure(string $agentId, string $inboxId, string $body, string $failure): self
    {
        $delivery = self::query()->where('agent_id', $agentId)->lockForUpdate()->first() ?? new self();
        $delivery->agent_id = $agentId;
        $delivery->inbox_id = $inboxId;
        $delivery->body = $body;
        $delivery->failure = Str::limit($failure, self::FAILURE_MAXIMUM - 3);
        $delivery->failed_at = CarbonImmutable::now();
        $delivery->saveAndAssert();

        return $delivery;
    }

    /**
     * The failed first message of the agent, locked.
     *
     * @throws FirstMessageRetryRefused when none failed
     */
    public static function findLockedForAgent(string $agentId): self
    {
        return self::query()->where('agent_id', $agentId)->lockForUpdate()->first()
            ?? throw FirstMessageRetryRefused::nothingFailed($agentId);
    }
}
