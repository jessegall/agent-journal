<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\ConfirmIntegration;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\CallbackIngress;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\IntegrationCandidates;
use App\Connections\Integrations\IntegrationSecrets;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Models\Connections\IntegrationCandidate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Attaches the verified grant to the owner's account within five minutes of its verification: the grant family must
 * be the owner's alone, the grant is sealed again under the account's generation, and the attempt completes. A late
 * or foreign grant becomes no account and goes to cleanup, which revokes only that grant.
 */
final readonly class ConfirmIntegrationHandler implements CommandHandler
{
    public const int CONFIRM_MINUTES = 5;

    public function __construct(private IntegrationSecrets $secrets, private CallbackIngress $ingress) {}

    public function handle(ConfirmIntegrationCommand $command): string
    {
        $owner = $command->dispatchedBy();
        $now = CarbonImmutable::now();
        $attempt = ConnectAttempt::findLockedOfOwner($command->attemptId, $owner);

        if ($attempt->phase !== AttemptPhase::AwaitingConfirmation) {
            throw IntegrationAttemptRefused::notIn($attempt->phase, AttemptPhase::AwaitingConfirmation);
        }

        $candidate = IntegrationCandidate::findOfAttempt($attempt->id);

        if ($candidate->verified_at === null) {
            throw IntegrationAttemptRefused::notIn($attempt->phase, AttemptPhase::AwaitingConfirmation);
        }

        if ($candidate->verified_at->addMinutes(self::CONFIRM_MINUTES)->isBefore($now)) {
            $this->abandon($attempt, $candidate, AttemptPhase::Expired, 'The account was not confirmed in time.', $now);

            throw IntegrationAttemptRefused::expired();
        }

        if (! $attempt->accepts((string) $candidate->subject_id)) {
            $refused = IntegrationAttemptRefused::otherSubject();
            $this->abandon($attempt, $candidate, AttemptPhase::Cancelled, $refused->getMessage(), $now);

            throw $refused;
        }

        $application = IntegrationApplication::query()->findOrFail($attempt->application_id);

        try {
            $authorization = ExternalAuthorization::create(
                $owner,
                $application->issuer,
                (string) $application->oauth_client_id,
                (string) $candidate->subject_id,
                (string) $candidate->tenant_key,
            );
        } catch (IntegrationAttemptRefused $refused) {
            $this->abandon($attempt, $candidate, AttemptPhase::Cancelled, $refused->getMessage(), $now);

            throw $refused;
        }

        $generation = IntegrationCandidates::CANDIDATE_GENERATION;
        $grant = $this->secrets->read($candidate->reserved_secret_ref, $application->id, $generation);
        $secretRef = 'grant-'.strtolower((string) Str::ulid());
        $label = (string) $candidate->label;
        $account = IntegrationAccount::create($owner, $application, $authorization, $label, $grant->scopes, $secretRef);
        $this->secrets->stage($secretRef, $application->id, $account->generation, $grant);
        $candidate->markAttached();
        $attempt->complete($account);
        $this->ingress->release($attempt->id, $now);

        return $account->id;
    }

    private function abandon(
        ConnectAttempt $attempt,
        IntegrationCandidate $candidate,
        AttemptPhase $outcome,
        string $reason,
        CarbonImmutable $now,
    ): void {
        $attempt->end($outcome, $reason);
        $candidate->queueCleanup($reason);
        $this->ingress->release($attempt->id, $now);
    }
}
