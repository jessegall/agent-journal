<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Processes\Dtos\PublishedResult;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Plans\Resources\PhaseVerificationResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $phase_id
 * @property string $operation
 * @property string $receipt_id
 * @property string $outcome
 * @property string $actor_type
 * @property string $actor_id
 * @property CarbonImmutable $recorded_at
 * @property-read Phase $phase
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class PhaseVerification extends JournalModel
{
    use Linkable;

    public const string CREATED_AT = 'recorded_at';

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['recorded_at' => 'datetime'];
    }

    // ----------[ Constructors ]----------

    /**
     * Records the result of a receipt under the phase's lock.
     */
    public static function create(Phase $phase, PublishedResult $receipt, ActorReference $recorder): self
    {
        $verification = new self();
        $verification->setReceipt($phase, $receipt, $recorder);

        $verification->saveAndAssert();

        return $verification;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): PhaseVerificationResource
    {
        return PhaseVerificationResource::from($this);
    }

    // ----------[ Internals ]----------

    private function setReceipt(Phase $phase, PublishedResult $receipt, ActorReference $recorder): void
    {
        $this->phase_id = $phase->id;
        $this->receipt_id = $receipt->receiptId;
        $this->operation = $receipt->operation;
        $this->outcome = $receipt->outcome->value;
        $this->actor_type = $recorder->type;
        $this->actor_id = $recorder->id;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofPhase(Builder $query, Phase $phase): void
    {
        $query->where('phase_id', $phase->id);
    }

    /**
     * The check recorded from the receipt.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofReceipt(Builder $query, string $receiptId): void
    {
        $query->where('receipt_id', $receiptId);
    }

    /**
     * The rows by recorded at descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestRecordedFirst(Builder $query): void
    {
        $query->orderByDesc('recorded_at');
    }

    /**
     * The phase the record belongs to.
     *
     * @return BelongsTo<Phase, $this>
     */
    public function phase(): BelongsTo
    {
        return $this->belongsTo(Phase::class, 'phase_id');
    }
}
