<?php

declare(strict_types=1);

namespace App\Models\Agents;

use App\Agents\Enums\SubagentDeliveryStatus;
use App\Agents\Enums\SubagentOriginType;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Events\Agents\SubagentOriginDelivered;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;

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
}
