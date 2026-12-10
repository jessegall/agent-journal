<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Dtos;

use App\Deprecated\Access\Data\AccessPolicy;
use App\Agents\Enums\ExecutionModeType;
use App\Deprecated\Processes\Data\ExecutionBudget;
use App\Deprecated\Sessions\Data\ExecutionPolicy;
use App\Deprecated\Sessions\Data\ProcessGrant;
use App\Deprecated\Sessions\Data\StopConditionList;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Dto;

/**
 * The policy a start runs under, frozen with the session it starts: what the agent may reach, when it may stop, how
 * it runs, the profile revision and configuration it came from, or none for a main start without a profile, and
 * whether its finished work must be reviewed before anything else may take its actor or checkout.
 *
 * @deprecated
 */
final class StartPolicy extends Dto
{
    public function __construct(
        public readonly AccessPolicy $access,
        public readonly StopConditionList $stopConditions,
        public readonly ExecutionPolicy $execution,
        public readonly StartProfileKey|null $profileKey = null,
        public readonly int|null $startRevision = null,
        public readonly string|null $configurationDigest = null,
    ) {}

    /**
     * A main agent started without a profile: its own host's rights, no stop conditions, the execution given.
     */
    public static function withoutProfile(ExecutionPolicy $execution): self
    {
        return new self(
            AccessPolicy::forPaths([], ProcessGrant::everything()),
            new StopConditionList([]),
            $execution,
        );
    }

    /**
     * A user's main agent started with an explicit driver and model and no profile: on the protected host, with the
     * default budgets.
     */
    public static function mainOnHost(): self
    {
        return self::mainAt(ExecutionModeType::ProtectedHost);
    }

    /**
     * A user's main agent started with an explicit driver and model and no profile in an installation that runs its
     * agents contained: in a container of the agent image, attachable, in the workspace, with the default budgets.
     */
    public static function mainInContainer(string $imageReference): self
    {
        return self::mainAt(ExecutionModeType::RequiredContainer, $imageReference);
    }

    private static function mainAt(ExecutionModeType $mode, string|null $imageReference = null): self
    {
        return self::withoutProfile(self::executionAt($mode, $imageReference, ExecutionBudget::defaults()));
    }

    /**
     * Where and with what budgets a start runs, attachable only in a container, with no network capability.
     */
    private static function executionAt(
        ExecutionModeType $mode,
        string|null $imageReference,
        ExecutionBudget $budgets,
    ): ExecutionPolicy {
        return ExecutionPolicy::from([
            'mode' => $mode,
            'image_reference' => $imageReference,
            'budgets' => $budgets,
            'network_capabilities' => [],
        ]);
    }

    /**
     * The same policy run on the machine itself rather than in a container: the protected host, with no image, the
     * same budgets and nothing to attach to.
     */
    public function onMachine(): self
    {
        return clone ($this, [
            'execution' => self::executionAt(ExecutionModeType::ProtectedHost, null, $this->execution->budgets),
        ]);
    }

    /**
     * Whether the policy names no start profile revision to freeze, such as a session started without a profile.
     */
    public function hasNoFrozenRevision(): bool
    {
        return $this->profileKey === null || $this->startRevision === null;
    }

    /**
     * Whether a session under this policy runs in a container of its own.
     */
    public function runsInSeparateContainer(): bool
    {
        return $this->execution->isSeparateContainer();
    }

    /**
     * The fingerprint of the whole policy, so two starts under the same policy can be told from changed ones.
     */
    public function digest(): string
    {
        $values = [
            $this->access,
            $this->stopConditions,
            $this->execution,
            $this->profileKey,
            $this->startRevision,
            $this->configurationDigest,
        ];

        $fields = json_encode($values, JSON_THROW_ON_ERROR);

        return hash('sha256', $fields);
    }
}
