<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Enums\CandidateStatus;
use App\Events\Connections\IntegrationCandidateChanged;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The grant one exchange may return, reserved with its secret reference and its approved recipients before the
 * provider is called: if the attempt never completes, the cleanup finds it and revokes it at those recipients.
 *
 * @property string $id
 * @property string $attempt_id
 * @property string $reserved_secret_ref
 * @property string $approved_policy_digest
 * @property CandidateStatus $status
 * @property string|null $reason
 * @property string|null $subject_id
 * @property string|null $tenant_key
 * @property string|null $label
 * @property CarbonImmutable|null $verified_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_candidates')]
final class IntegrationCandidate extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    private const int REASON_MAXIMUM = 500;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CandidateStatus::class,
            'verified_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Reserves the attempt's candidate once, under a reference the server makes; reserving again answers the same one.
     */
    public static function create(ConnectAttempt $attempt, string $approvedDigest): self
    {
        $candidate = new self();
        $candidate->attempt_id = $attempt->id;
        $candidate->reserved_secret_ref = 'grant-'.strtolower((string) Str::ulid());
        $candidate->approved_policy_digest = $approvedDigest;
        $candidate->status = CandidateStatus::Reserved;
        $candidate->setAttribute($candidate->getKeyName(), $candidate->newUniqueId());
        $candidate->insertIfAbsent();

        return self::findOfAttempt($attempt->id);
    }

    // ----------[ Mutations ]----------

    /**
     * The candidate's grant is sealed and staged, ready for its identity read.
     */
    public function markStaged(): void
    {
        $this->moveTo(CandidateStatus::Staged);
    }

    /**
     * Keeps whose account the staged grant belongs to, as the provider answered, for the owner to confirm.
     */
    public function recordIdentity(string $subject, string $tenant, string $label, CarbonImmutable $now): void
    {
        $this->subject_id = $subject;
        $this->tenant_key = $tenant;
        $this->label = $label;
        $this->verified_at = $now;
        $this->saveAndAssert();
        $this->raise(new IntegrationCandidateChanged($this->id, $this->status));
    }

    /**
     * The grant became an account: the candidate is done.
     */
    public function markAttached(): void
    {
        $this->moveTo(CandidateStatus::Attached);
    }

    /**
     * Hands a grant that never became an account to the cleanup, with why.
     */
    public function queueCleanup(string $reason): void
    {
        $this->reason = Str::limit($reason, self::REASON_MAXIMUM - 3);
        $this->moveTo(CandidateStatus::Cleanup);
    }

    /**
     * The sealed file of a grant that never became an account is gone.
     */
    public function markRetired(): void
    {
        $this->moveTo(CandidateStatus::Retired);
    }

    // ----------[ Internals ]----------

    private function moveTo(CandidateStatus $status): void
    {
        $this->status = $status;
        $this->saveAndAssert();
        $this->raise(new IntegrationCandidateChanged($this->id, $status));
    }

    // ----------[ Queries ]----------

    /**
     * The reserved candidates whose exchange outlived its attempt's deadline: a crash cut it off.
     *
     * @return Collection<int, self>
     */
    public static function findStranded(CarbonImmutable $now): Collection
    {
        return self::query()
            ->inStatus(CandidateStatus::Reserved)
            ->whoseExchangeOutlived($now)
            ->with('attempt')
            ->limit(25)
            ->get();
    }

    /**
     * @return BelongsTo<ConnectAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ConnectAttempt::class, 'attempt_id');
    }

    /**
     * The candidates handed to cleanup before the given time, a bounded batch at a time.
     *
     * @return Collection<int, self>
     */
    public static function findCleanupDue(CarbonImmutable $before): Collection
    {
        return self::query()->inStatus(CandidateStatus::Cleanup)->unchangedSince($before)->limit(25)->get();
    }

    public static function findOfAttempt(string $attemptId): self
    {
        return self::query()->ofAttempt($attemptId)->firstOrFail();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inStatus(Builder $query, CandidateStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * The candidates whose attempt is still exchanging past its deadline.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function whoseExchangeOutlived(Builder $query, CarbonImmutable $now): void
    {
        $query->whereHas(
            'attempt',
            fn (Builder $attempts) => $attempts->inPhase(AttemptPhase::Exchanging)->dueBy($now),
        );
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unchangedSince(Builder $query, CarbonImmutable $before): void
    {
        $query->where('updated_at', '<=', $before);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAttempt(Builder $query, string $attemptId): void
    {
        $query->where('attempt_id', $attemptId);
    }
}
