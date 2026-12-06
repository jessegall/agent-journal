<?php

declare(strict_types=1);

namespace App\Records\Models;

use App\Mcp\Concerns\Linkable;
use App\Records\Data\DeliveredFields;
use App\Records\Enums\FactDeliveryStatus;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\HasUlidKey;
use App\Support\Eloquent\JournalBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/**
 * A recorded change a durable listener still has to take: written in the change's own transaction, handed over after
 * the commit, put back with a growing wait when it fails, and erased once taken. The journal writes it outside any
 * event unit, so it raises no events.
 *
 * @property string $id
 * @property string $subscriber
 * @property string $fact_type
 * @property int $fact_version
 * @property string $occurrence_id
 * @property DeliveredFields|null $fields
 * @property FactDeliveryStatus $status
 * @property int $attempts
 * @property CarbonImmutable $due_at
 * @property CarbonImmutable|null $claimed_until
 * @property string|null $last_failure
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 *
 * @method static JournalBuilder<self> query()
 */
final class PendingFactDelivery extends Model implements Identifiable, LockingModel
{
    use BuildsJournalQueries;
    use HasUlidKey;
    use InsertsAbsentRecords;
    use Linkable;
    use MassPrunable;

    private const int MOST_ATTEMPTS = 10;

    private const int CLAIM_SECONDS = 120;

    private const int LONGEST_WAIT_SECONDS = 3600;

    private const int FAILURE_TEXT_LIMIT = 1000;

    private const int TAKEN_KEPT_DAYS = 7;

    private const int FAILED_KEPT_DAYS = 30;

    protected $table = 'pending_fact_deliveries';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fields' => DeliveredFields::class,
            'status' => FactDeliveryStatus::class,
            'fact_version' => 'integer',
            'attempts' => 'integer',
            'due_at' => 'immutable_datetime',
            'claimed_until' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Writes the change for the subscriber, due at once; a change already written for it is left as it is, and the
     * delivery answered was then not created.
     *
     * @param  array<string, mixed>  $fields
     */
    public static function create(
        string $subscriber,
        string $factType,
        int $version,
        string $occurrenceId,
        array $fields,
    ): self {
        $delivery = new self();
        $delivery->prepare($subscriber, $factType, $version, $occurrenceId, $fields);

        $delivery->insertIfAbsent();

        return $delivery;
    }

    // ----------[ Mutations ]----------

    /**
     * Holds the delivery for a short while, so no other worker takes it; a claim that runs out makes it due again.
     */
    public function claim(): void
    {
        $until = CarbonImmutable::now()->addSeconds(self::CLAIM_SECONDS);
        $this->status = FactDeliveryStatus::Claimed;
        $this->due_at = $until;
        $this->claimed_until = $until;
        $this->save();
    }

    /**
     * Ends the delivery as taken or cancelled and erases the fields it held.
     */
    public function close(FactDeliveryStatus $status): void
    {
        $this->status = $status;
        $this->fields = null;
        $this->claimed_until = null;
        $this->save();
    }

    /**
     * Puts the delivery back to be tried after a wait that doubles with each attempt, or fails it for good.
     */
    public function retryAfter(Throwable $failure): void
    {
        $this->attempts++;
        $waitSeconds = min(2 ** $this->attempts, self::LONGEST_WAIT_SECONDS);
        $hasFailedForGood = $this->attempts >= self::MOST_ATTEMPTS;
        $this->status = $hasFailedForGood ? FactDeliveryStatus::Failed : FactDeliveryStatus::Pending;
        $this->due_at = CarbonImmutable::now()->addSeconds($waitSeconds);
        $this->claimed_until = null;
        $this->last_failure = Str::limit($failure::class.': '.$failure->getMessage(), self::FAILURE_TEXT_LIMIT);
        $this->save();
    }

    // ----------[ Transformers ]----------

    /**
     * Deliveries no longer needed, for the daily prune: taken and cancelled after a week, failed after a month.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->finishedBefore(CarbonImmutable::now());
    }

    // ----------[ Internals ]----------

    /**
     * @param  array<string, mixed>  $fields
     */
    private function prepare(
        string $subscriber,
        string $factType,
        int $version,
        string $occurrenceId,
        array $fields,
    ): void {
        $this->subscriber = $subscriber;
        $this->fact_type = $factType;
        $this->fact_version = $version;
        $this->occurrence_id = $occurrenceId;
        $this->fields = new DeliveredFields($fields);
        $this->status = FactDeliveryStatus::Pending;
        $this->attempts = 0;
        $this->due_at = CarbonImmutable::now();
    }

    // ----------[ Queries ]----------

    /**
     * The due deliveries, of these ids when given, oldest due first and locked, skipping those another worker holds.
     *
     * @param  list<string>|null  $ids
     * @return list<self>
     */
    public static function findLockedDue(array|null $ids, int $limit): array
    {
        $query = self::query()->due(CarbonImmutable::now())->oldestDueFirst()->limit($limit)->lock('for update skip locked');

        if ($ids !== null) {
            $query->whereKey($ids);
        }

        return array_values($query->get()->all());
    }

    // ----------[ Scopes ]----------

    /**
     * Deliveries waiting or held past their claim, due by the moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function due(Builder $query, CarbonImmutable $moment): void
    {
        $waiting = [
            FactDeliveryStatus::Pending,
            FactDeliveryStatus::Claimed,
        ];

        $query->whereIn('status', $waiting)->where('due_at', '<=', $moment);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestDueFirst(Builder $query): void
    {
        $query->orderBy('due_at')->orderBy('id');
    }

    /**
     * Deliveries finished long enough before the moment to forget.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function finishedBefore(Builder $query, CarbonImmutable $moment): void
    {
        $taken = [
            FactDeliveryStatus::Delivered,
            FactDeliveryStatus::Cancelled,
        ];

        $takenBefore = $moment->subDays(self::TAKEN_KEPT_DAYS);
        $failedBefore = $moment->subDays(self::FAILED_KEPT_DAYS);

        $query->where(fn (Builder $finished) => $finished->whereIn('status', $taken)->where('updated_at', '<', $takenBefore))
            ->orWhere(fn (Builder $failed) => $failed->where('status', FactDeliveryStatus::Failed)->where('updated_at', '<', $failedBefore));
    }
}
