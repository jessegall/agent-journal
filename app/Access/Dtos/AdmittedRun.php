<?php

declare(strict_types=1);

namespace App\Access\Dtos;

use App\Actors\ActorReference;
use App\Data\Attributes\Rules\ExternalId;
use App\Processes\Data\ExecutionPlan;
use App\Processes\Enums\RunMode;
use Spatie\LaravelData\Dto;

/**
 * A command line admitted to run: its single-use admission id, mode, line, folder and plan, the digests, revisions and
 * bindings it was admitted under, and its actor. Only the named factories make one, and the runner checks it again at
 * start.
 */
final class AdmittedRun extends Dto
{
    /**
     * @param  list<string>  $bindings  the rule, contract and script references the admission relied on
     */
    private function __construct(
        #[ExternalId('the caller')]
        public readonly string $admissionId,
        public readonly RunMode $mode,
        public readonly ExecutionPlan $plan,
        public readonly string $sourceDigest,
        public readonly string $contextDigest,
        public readonly string $registryRevision,
        public readonly string $policyRevision,
        public readonly array $bindings,
        public readonly ActorReference $actor,
        public readonly string $eventKey,
        public readonly string $source,
        public readonly string $workingFolder,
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
            $admissionId,
            RunMode::Normal,
            $plan,
            $sourceDigest,
            $contextDigest,
            $registryRevision,
            $policyRevision,
            $bindings,
            $actor,
            $eventKey,
            $source,
            $workingFolder,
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
            $admissionId,
            RunMode::Evidence,
            $plan,
            $sourceDigest,
            $contextDigest,
            $registryRevision,
            $policyRevision,
            $bindings,
            $actor,
            $eventKey,
            $source,
            $workingFolder,
        );
    }
}
