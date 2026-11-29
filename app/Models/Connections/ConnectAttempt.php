<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Events\Connections\IntegrationAttemptChanged;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * One owner's Connect of a provider account under a request id: reserved before any tunnel or provider is touched,
 * moved only from the phase each step expects, and claimed for its code exchange once, so a replayed return never
 * exchanges twice. It keeps digests and a secret reference, never a state, cookie, verifier or provider answer.
 *
 * @property string $id
 * @property string $owner_type
 * @property string $owner_id
 * @property string $request_id
 * @property string $request_fingerprint
 * @property string $application_id
 * @property string $provider
 * @property AttemptPhase $phase
 * @property string|null $state_digest
 * @property string|null $browser_digest
 * @property string|null $verifier_ref
 * @property string $redirect_uri
 * @property CarbonImmutable $expires_at
 * @property string|null $claim_id
 * @property string|null $result_account_id
 * @property string|null $reconnect_account_id
 * @property string|null $reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_attempts')]
final class ConnectAttempt extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const int MINUTES = 10;

    private const int REASON_MAXIMUM = 500;

    private const int OVERDUE_BATCH = 25;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phase' => AttemptPhase::class,
            'expires_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Reserves the owner's attempt under the request id; the same request with the same fingerprint answers the attempt
     * it made first, and with another fingerprint it is refused.
     */
    public static function create(
        ActorReference $owner,
        string $requestId,
        string $fingerprint,
        IntegrationApplication $application,
        string $redirectUri,
        CarbonImmutable $now,
    ): self {
        $existing = self::findOfRequest($owner, $requestId);

        if ($existing !== null) {
            $existing->assertSameRequest($fingerprint);

            return $existing;
        }

        $attempt = new self();
        $attempt->id = strtolower((string) Str::ulid());
        $attempt->owner_type = $owner->type;
        $attempt->owner_id = $owner->id;
        $attempt->request_id = $requestId;
        $attempt->request_fingerprint = $fingerprint;
        $attempt->application_id = $application->id;
        $attempt->provider = $application->provider;
        $attempt->redirect_uri = $redirectUri;
        $attempt->expires_at = $now->addMinutes(self::MINUTES);
        $attempt->moveTo($application->isRegistered() ? AttemptPhase::Reserved : AttemptPhase::AwaitingRegistration);

        return $attempt;
    }

    // ----------[ Mutations ]----------

    /**
     * Binds the attempt to the browser the handoff gave its cookie, once; another browser can never go on with it.
     */
    public function bindBrowser(string $digest): void
    {
        $this->assertIn(AttemptPhase::Reserved, AttemptPhase::AwaitingRegistration);

        $this->assertNoBrowser();

        $this->browser_digest = $digest;
        $this->saveAndAssert();
        $this->raise(new IntegrationAttemptChanged($this->id, $this->owner_id, $this->phase));
    }

    /**
     * Sends the bound browser to the provider's consent, bound by the digest of its state.
     */
    public function awaitConsent(string $stateDigest, string $browserDigest, string $verifierRef): void
    {
        $this->assertIn(AttemptPhase::Reserved, AttemptPhase::AwaitingRegistration);
        $this->assertBrowser($browserDigest);
        $this->state_digest = $stateDigest;
        $this->verifier_ref = $verifierRef;
        $this->moveTo(AttemptPhase::AwaitingConsent);
    }

    /**
     * Claims the attempt's one code exchange after a valid return; the caller holds the row locked, so the phase,
     * state, browser and deadline checked here hold for this save, and a replayed or late return claims nothing.
     */
    public function startExchanging(
        string $stateDigest,
        string $browserDigest,
        string $claimId,
        CarbonImmutable $now,
    ): void {
        $this->assertIn(AttemptPhase::AwaitingConsent);
        $this->assertLive($now);
        $this->assertState($stateDigest);
        $this->assertBrowser($browserDigest);
        $this->claim_id = $claimId;
        $this->moveTo(AttemptPhase::Exchanging);
    }

    /**
     * The exchange and identity read succeeded: the owner confirms the account next.
     */
    public function awaitConfirmation(): void
    {
        $this->assertIn(AttemptPhase::Exchanging);
        $this->moveTo(AttemptPhase::AwaitingConfirmation);
    }

    /**
     * Names the account this attempt renews, once, before the browser goes to the provider.
     */
    public function renew(IntegrationAccount $account): void
    {
        if ($this->reconnect_account_id === $account->id) {
            return;
        }

        $this->assertIn(AttemptPhase::Reserved, AttemptPhase::AwaitingRegistration);
        $this->reconnect_account_id = $account->id;
        $this->saveAndAssert();
        $this->raise(new IntegrationAttemptChanged($this->id, $this->owner_id, $this->phase));
    }

    /**
     * Whether the subject the provider named may complete this attempt: any, unless it renews an account.
     */
    public function accepts(string $subjectId): bool
    {
        if ($this->reconnect_account_id === null) {
            return true;
        }

        return IntegrationAccount::query()->findOrFail($this->reconnect_account_id)->subject_id === $subjectId;
    }

    /**
     * The owner confirmed: the attempt ends completed with the account it made.
     */
    public function complete(IntegrationAccount $account): void
    {
        $this->assertIn(AttemptPhase::AwaitingConfirmation);
        $this->result_account_id = $account->id;
        $this->moveTo(AttemptPhase::Completed);
    }

    /**
     * Ends an attempt the owner cancelled, the provider refused or its deadline passed; an ended one stays as it is.
     */
    public function end(AttemptPhase $outcome, string $reason): void
    {
        if ($this->phase->hasEnded()) {
            return;
        }

        $printable = trim((string) preg_replace('/[^\P{C}\n]+/u', '', $reason));
        $this->reason = Str::limit($printable, self::REASON_MAXIMUM - 3);
        $this->moveTo($outcome);
    }

    // ----------[ Asserts ]----------

    /**
     * @throws IntegrationAttemptRefused when the same request id was sent with another fingerprint
     */
    private function assertSameRequest(string $fingerprint): void
    {
        if ($this->request_fingerprint !== $fingerprint) {
            throw IntegrationAttemptRefused::requestReused($this->request_id);
        }
    }

    /**
     * @throws IntegrationAttemptRefused when another browser is already bound
     */
    private function assertNoBrowser(): void
    {
        if ($this->browser_digest !== null) {
            throw IntegrationAttemptRefused::browserMismatch();
        }
    }

    private function assertIn(AttemptPhase ...$expected): void
    {
        if (! in_array($this->phase, $expected, true)) {
            throw IntegrationAttemptRefused::notIn($this->phase, ...$expected);
        }
    }

    /**
     * @throws IntegrationAttemptRefused when the return names another state
     */
    private function assertState(string $digest): void
    {
        if (! hash_equals((string) $this->state_digest, $digest)) {
            throw IntegrationAttemptRefused::stateMismatch();
        }
    }

    private function assertBrowser(string $digest): void
    {
        if ($this->browser_digest === null || ! hash_equals($this->browser_digest, $digest)) {
            throw IntegrationAttemptRefused::browserMismatch();
        }
    }

    private function assertLive(CarbonImmutable $now): void
    {
        if (! $this->expires_at->isAfter($now)) {
            throw IntegrationAttemptRefused::expired();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Saves the move and says so once the save commits.
     */
    private function moveTo(AttemptPhase $phase): void
    {
        $this->phase = $phase;
        $this->saveAndAssert();
        $this->raise(new IntegrationAttemptChanged($this->id, $this->owner_id, $phase));
    }

    // ----------[ Queries ]----------

    /**
     * The owner's attempt reserved under the request id, if there is one.
     */
    public static function findOfRequest(ActorReference $owner, string $requestId): self|null
    {
        return self::query()->ofOwner($owner)->ofRequest($requestId)->first();
    }

    /**
     * The attempts past their deadline that never ended, a bounded batch at a time; an exchange cut off by a crash
     * is left to its candidate's recovery.
     *
     * @return Collection<int, self>
     */
    public static function findOverdue(CarbonImmutable $now): Collection
    {
        return self::query()->unfinished()->dueBy($now)->oldestDeadlineFirst()->limit(self::OVERDUE_BATCH)->get();
    }

    /**
     * The owner's Connects still under way, newest first, a few at most.
     *
     * @return list<self>
     */
    public static function findOpenOf(ActorReference $owner, CarbonImmutable $now): array
    {
        return array_values(self::query()
            ->ofOwner($owner)
            ->openAt($now)
            ->newestFirst()
            ->limit(self::OVERDUE_BATCH)
            ->get()
            ->all());
    }

    public static function countIn(AttemptPhase $phase): int
    {
        return self::query()->inPhase($phase)->count();
    }

    public static function findLockedById(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /**
     * The owner's own attempt, locked; another owner's attempt is not found.
     */
    public static function findLockedOfOwner(string $id, ActorReference $owner): self
    {
        return self::query()->whereKey($id)->ofOwner($owner)->lockForUpdate()->firstOrFail();
    }

    /**
     * The attempt a provider's return names by its state, if there is one.
     */
    public static function findByState(string $state): self|null
    {
        return self::query()->ofState($state)->first();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofApplication(Builder $query, string $applicationId): void
    {
        $query->where('application_id', $applicationId);
    }

    /**
     * The attempts that never ended and hold no exchange a crash may have cut off.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unfinished(Builder $query): void
    {
        $ended = array_map(fn (AttemptPhase $phase) => $phase->value, AttemptPhase::ended());
        $query->whereNotIn('phase', [...$ended, AttemptPhase::Exchanging->value]);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dueBy(Builder $query, CarbonImmutable $now): void
    {
        $query->where('expires_at', '<=', $now);
    }

    /**
     * The attempts that have neither ended nor passed their deadline.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function openAt(Builder $query, CarbonImmutable $now): void
    {
        $ended = array_map(fn (AttemptPhase $phase) => $phase->value, AttemptPhase::ended());
        $query->whereNotIn('phase', $ended)->where('expires_at', '>', $now);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestDeadlineFirst(Builder $query): void
    {
        $query->orderBy('expires_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inPhase(Builder $query, AttemptPhase $phase): void
    {
        $query->where('phase', $phase->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofState(Builder $query, string $state): void
    {
        $query->where('state_digest', hash('sha256', $state));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRequest(Builder $query, string $requestId): void
    {
        $query->where('request_id', $requestId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofOwner(Builder $query, ActorReference $owner): void
    {
        $query->where('owner_type', $owner->type)->where('owner_id', $owner->id);
    }
}
