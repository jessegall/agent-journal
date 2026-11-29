<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Enums\CandidateState;
use App\Events\Connections\IntegrationCandidateChanged;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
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
 * @property CandidateState $state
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

    private const int REASON_MAXIMUM = 500;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => CandidateState::class,
            'verified_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Reserves the attempt's candidate once, under a reference the server makes; reserving again answers the same one.
     */
    public static function reserve(ConnectAttempt $attempt, string $approvedDigest): self
    {
        $candidate = new self();
        $candidate->attempt_id = $attempt->id;
        $candidate->reserved_secret_ref = 'grant-'.strtolower((string) Str::ulid());
        $candidate->approved_policy_digest = $approvedDigest;
        $candidate->state = CandidateState::Reserved;
        $candidate->setAttribute($candidate->getKeyName(), $candidate->newUniqueId());
        $candidate->insertIfAbsent();

        return self::query()->where('attempt_id', $attempt->id)->sole();
    }

    // ----------[ Mutations ]----------

    public function markStaged(): void
    {
        $this->moveTo(CandidateState::Staged);
    }

    /**
     * Keeps whose account the staged grant belongs to, as the provider said, for the owner to confirm.
     */
    public function recordIdentity(string $subject, string $tenant, string $label, CarbonImmutable $now): void
    {
        $this->subject_id = $subject;
        $this->tenant_key = $tenant;
        $this->label = $label;
        $this->verified_at = $now;
        $this->saveAndAssert();
        $this->raise(new IntegrationCandidateChanged($this->id, $this->state));
    }

    public function markAttached(): void
    {
        $this->moveTo(CandidateState::Attached);
    }

    /**
     * Hands a grant that never became an account to the cleanup, with why.
     */
    public function queueCleanup(string $reason): void
    {
        $this->reason = Str::limit($reason, self::REASON_MAXIMUM - 3);
        $this->moveTo(CandidateState::Cleanup);
    }

    /**
     * The sealed file of a grant that never became an account is gone.
     */
    public function markRetired(): void
    {
        $this->moveTo(CandidateState::Retired);
    }

    // ----------[ Queries ]----------

    /**
     * The reserved candidates whose exchange outlived its attempt's deadline: a crash cut it off.
     *
     * @return Collection<int, self>
     */
    public static function stranded(CarbonImmutable $now): Collection
    {
        return self::query()
            ->where('state', CandidateState::Reserved->value)
            ->whereIn('attempt_id', fn ($attempts) => $attempts
                ->select('id')
                ->from('integration_attempts')
                ->where('phase', AttemptPhase::Exchanging->value)
                ->where('expires_at', '<=', $now))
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
    public static function cleanupDue(CarbonImmutable $before): Collection
    {
        return self::query()
            ->where('state', CandidateState::Cleanup->value)
            ->where('updated_at', '<=', $before)
            ->limit(25)
            ->get();
    }

    public static function findOfAttempt(string $attemptId): self
    {
        return self::query()->where('attempt_id', $attemptId)->sole();
    }

    // ----------[ Internals ]----------

    private function moveTo(CandidateState $state): void
    {
        $this->state = $state;
        $this->saveAndAssert();
        $this->raise(new IntegrationCandidateChanged($this->id, $state));
    }
}
