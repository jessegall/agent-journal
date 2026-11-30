<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationSecretRefused;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Enums\CandidateStatus;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationCandidate;

/**
 * The grant of an exchange on its way to an account: its cleanup is reserved before the provider is called, the
 * returned grant is sealed before its identity is looked up, and after a crash a complete sealed file is taken up
 * again while a missing one marks the attempt uncertain, never replaying its code.
 */
final readonly class IntegrationCandidates
{
    // A candidate is sealed before it belongs to an account generation; attaching it seals it again under the account's.
    public const int CANDIDATE_GENERATION = 0;

    private const string UNCERTAIN_REASON = 'The connection stopped while the provider answered; remove its'
        .' authorization at the provider and connect again.';

    public function __construct(private IntegrationSecrets $secrets) {}

    /**
     * Reserves the attempt's cleanup and secret reference, before any request reaches the provider.
     */
    public function reserve(ConnectAttempt $attempt, string $approvedDigest): IntegrationCandidate
    {
        return IntegrationCandidate::create($attempt, $approvedDigest);
    }

    /**
     * Seals the returned grant under the reserved reference, then marks the candidate staged.
     */
    public function stage(IntegrationCandidate $candidate, ConnectAttempt $attempt, GrantBundle $grant): void
    {
        $reference = $candidate->reserved_secret_ref;
        $this->secrets->stage($reference, $attempt->application_id, self::CANDIDATE_GENERATION, $grant);
        $candidate->markStaged();
    }

    /**
     * Settles a candidate a crash left reserved: a sealed file that opens whole is staged; without one the provider may
     * still have issued a grant nobody can see, so the attempt ends uncertain and its code is never used again.
     */
    public function recover(IntegrationCandidate $candidate, ConnectAttempt $attempt): void
    {
        if ($candidate->status !== CandidateStatus::Reserved || $attempt->phase !== AttemptPhase::Exchanging) {
            return;
        }

        if ($this->secrets->has($candidate->reserved_secret_ref) && $this->opens($candidate, $attempt)) {
            $candidate->markStaged();

            return;
        }

        $attempt->end(AttemptPhase::Uncertain, self::UNCERTAIN_REASON);
        $candidate->queueCleanup('uncertain issuance');
    }

    private function opens(IntegrationCandidate $candidate, ConnectAttempt $attempt): bool
    {
        try {
            $this->secrets->read($candidate->reserved_secret_ref, $attempt->application_id, self::CANDIDATE_GENERATION);
        } catch (IntegrationSecretRefused) {
            return false;
        }

        return true;
    }
}
