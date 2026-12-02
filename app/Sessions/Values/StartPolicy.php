<?php

declare(strict_types=1);

namespace App\Sessions\Values;

use App\Agents\Enums\ExecutionModeType;
use App\Values\AccessPolicy;
use App\Values\DelegationPolicy;
use App\Values\ExecutionBudgets;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The policy a start runs under, frozen with the session it starts: what the agent may reach, when it may stop, how
 * it runs, the profile revision and configuration it came from, or none for a main start without a profile, and
 * whether its finished work must be reviewed before anything else may take its actor or checkout.
 */
final readonly class StartPolicy
{
    public function __construct(
        public AccessPolicy $access,
        public StopConditions $stopConditions,
        public ExecutionPolicy $execution,
        public string|null $profileKey,
        public int|null $profileRevision,
        public string|null $configurationDigest,
        public DelegationPolicy|null $delegation = null,
    ) {}

    /**
     * A main agent started without a profile: its own host's rights, no stop conditions, the execution given.
     */
    public static function withoutProfile(ExecutionPolicy $execution): self
    {
        return new self(
            AccessPolicy::forPaths([], ProcessGrants::everything()),
            new StopConditions([]),
            $execution,
            null,
            null,
            null,
            new DelegationPolicy(),
        );
    }

    /**
     * A user's main agent started with an explicit driver and model and no profile: on the protected host, with the
     * default budgets.
     */
    public static function mainOnHost(): self
    {
        return self::mainAt(ExecutionModeType::ProtectedHost, null);
    }

    /**
     * A user's main agent started with an explicit driver and model and no profile in an installation that runs its
     * agents contained: in a container of the agent image, attachable, in the workspace, with the default budgets.
     */
    public static function mainInContainer(string $imageReference): self
    {
        return self::mainAt(ExecutionModeType::RequiredContainer, $imageReference);
    }

    private static function mainAt(ExecutionModeType $mode, string|null $imageReference): self
    {
        return self::withoutProfile(self::executionAt($mode, $imageReference, ExecutionBudgets::defaults()));
    }

    /**
     * Where and with what budgets a start runs, attachable only in a container, with no network capability.
     */
    private static function executionAt(
        ExecutionModeType $mode,
        string|null $imageReference,
        ExecutionBudgets $budgets,
    ): ExecutionPolicy {
        return ExecutionPolicy::from([
            'mode' => $mode,
            'image_reference' => $imageReference,
            'budgets' => $budgets,
            'network_capabilities' => [],
            'is_attachable' => $mode === ExecutionModeType::RequiredContainer,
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
     * The same policy frozen in the agent's workspace, as one start of it runs.
     */
    public function inWorkspace(FrozenWorkspace $workspace): self
    {
        return $this->freezeWorkspace(Some::create($workspace), 0);
    }

    /**
     * @param  Option<FrozenWorkspace>  $workspace
     * @param  list<FrozenGrant>  $grants
     */
    public function freezeWorkspace(Option $workspace, int $projectRevision, array $grants = []): self
    {
        $identity = WorkspaceIdentity::of($workspace, $projectRevision);
        $execution = $this->execution->inWorkspace($workspace->getOrElse(null), $identity)->withGrants($grants);

        return clone ($this, ['execution' => $execution]);
    }

    /**
     * Whether a session under this policy runs in a container of its own.
     */
    public function runsInOwnContainer(): bool
    {
        return $this->execution->isOwnContainer();
    }

    /**
     * The fingerprint of the whole policy, so two starts under the same policy can be told from changed ones; a policy
     * frozen before delegation existed keeps its six-value fingerprint, every newer one adds its delegation.
     */
    public function digest(): string
    {
        $values = [
            $this->access,
            $this->stopConditions,
            $this->execution,
            $this->profileKey,
            $this->profileRevision,
            $this->configurationDigest,
        ];

        return hash('sha256', json_encode(
            $this->delegation === null ? $values : [
                ...$values,
                $this->delegation,
            ],
            JSON_THROW_ON_ERROR,
        ));
    }

    /**
     * What the start may delegate: nothing for a policy frozen before delegation existed.
     */
    public function delegationRights(): DelegationPolicy
    {
        return $this->delegation ?? new DelegationPolicy();
    }
}
