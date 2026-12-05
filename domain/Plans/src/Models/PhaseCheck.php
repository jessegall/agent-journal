<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Processes\Dtos\PublishedResult;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Plans\Resources\PhaseCheckResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $phase_id
 * @property string $operation
 * @property string $receipt_id
 * @property string $outcome
 * @property string $actor_type
 * @property string $actor_id
 * @property CarbonImmutable $recorded_at
 *
 * @mixin \Eloquent
 */
final class PhaseCheck extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use InsertsAbsentRecords;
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
     * The phase relies on this receipt's result; recording the same receipt again changes nothing.
     */
    public static function create(Phase $phase, PublishedResult $receipt, ActorReference $recorder): self
    {
        $check = new self();
        $check->setReceipt($phase, $receipt, $recorder);

        $check->insertIfAbsent();

        return self::findOfReceipt($phase, $receipt->receiptId);
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): PhaseCheckResource
    {
        return PhaseCheckResource::from($this);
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

    // ----------[ Queries ]----------

    /**
     * The phase's check recorded from this receipt.
     */
    public static function findOfReceipt(Phase $phase, string $receiptId): self
    {
        return self::query()->ofPhase($phase)->ofReceipt($receiptId)->sole();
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
}
