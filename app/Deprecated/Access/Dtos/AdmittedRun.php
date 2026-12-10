<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Processes\Concerns\IncludesAdmittedRunPlan;
use App\Deprecated\Processes\Data\ExecutionPlan;
use App\Deprecated\Processes\Dtos\Support\AdmittedRunPlan;
use App\Deprecated\Processes\Enums\RunMode;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Dto;

/**
 * A command line admitted to run: its single-use admission id, mode, line, folder and plan, the digests, revisions and
 * bindings it was admitted under, and its actor. Only the named factories make one, and the runner checks it again at
 * start.
 *
 * @deprecated
 */
final class AdmittedRun extends Dto
{
    use IncludesAdmittedRunPlan;

    /**
     * @param  list<string>  $bindings  the rule, contract and script references the admission relied on
     */
    private function __construct(
        #[Hidden]
        public readonly AdmittedRunPlan $admission,
        public readonly string $contextDigest,
        public readonly array $bindings,
        public readonly ActorReference $actor,
        public readonly string $eventKey,
        public readonly string $source,
    ) {}

    /**
     * A run the admission service let through after its checks; its result may answer the agent.
     *
     * @param  list<string>  $bindings
     */
    public static function admitted(
        string $admissionId,
        ExecutionPlan $plan,
        string $sourceDigest,
        string $contextDigest,
        string $registryRevision,
        string $policyRevision,
        array $bindings,
        ActorReference $actor,
        string $eventKey,
        string $source,
        string $workingFolder,
    ): self {
        return new self(
            new AdmittedRunPlan(
                $admissionId,
                RunMode::Normal,
                $plan,
                $sourceDigest,
                $registryRevision,
                $policyRevision,
                $workingFolder,
            ),
            $contextDigest,
            $bindings,
            $actor,
            $eventKey,
            $source,
        );
    }

    /**
     * A run an evidence permit allows, to prove a reader or contract; it never answers the agent.
     *
     * @param  list<string>  $bindings
     */
    public static function forEvidence(
        string $admissionId,
        ExecutionPlan $plan,
        string $sourceDigest,
        string $contextDigest,
        string $registryRevision,
        string $policyRevision,
        array $bindings,
        ActorReference $actor,
        string $eventKey,
        string $source,
        string $workingFolder,
    ): self {
        return new self(
            new AdmittedRunPlan(
                $admissionId,
                RunMode::Evidence,
                $plan,
                $sourceDigest,
                $registryRevision,
                $policyRevision,
                $workingFolder,
            ),
            $contextDigest,
            $bindings,
            $actor,
            $eventKey,
            $source,
        );
    }
}
