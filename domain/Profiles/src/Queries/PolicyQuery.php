<?php

declare(strict_types=1);

namespace Domain\Profiles\Queries;

use App\Access\BuiltInAuthorizationCatalogue;
use App\Access\Contracts\OperationNameCatalogue;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Data\AccessPolicy;
use App\Access\Data\HostAccess;
use App\Access\Data\OperationGrant;
use App\Access\Exceptions\ProfilePolicyRefused;
use App\Agents\Enums\ExecutionModeType;
use App\Bus\Contracts\Command;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Data\ProfileProvenance;
use App\Sessions\Data\ProfileStartPolicy;
use App\Sessions\Data\StopCondition;
use App\Sessions\Data\StopConditionList;
use App\Sessions\Enums\PolicyOriginType;
use App\Sessions\Support\StartProfileKey;
use App\Support\AgentImage;
use App\Support\CommandRegistry;
use Domain\Profiles\Dtos\ProfileDefinition;
use Domain\Profiles\Support\OperationRule;
use Domain\Profiles\Support\PolicyOverride;
use Domain\Profiles\Support\ProfileProposal;
use Domain\Profiles\Support\ProposedProfile;
use Domain\Profiles\Support\RootRule;

/**
 * Resolves one proposed profile into the definition an activation stores: the type's defaults, the project's override,
 * then the profile's own. A list left out inherits, a removal clears an inherited grant, a denial always wins, and the
 * result never passes the type's ceiling or a protected area.
 */
final readonly class PolicyQuery
{
    public function __construct(
        private OperationNameCatalogue $operations,
        private PolicyCatalogue $policies,
        private CommandRegistry $commands,
        private AgentImage $image,
    ) {}

    /**
     * @throws ProfilePolicyRefused
     */
    public function resolve(
        ProfileProposal $proposal,
        ProposedProfile $profile,
        string $configurationDigest,
    ): ProfileDefinition {
        $project = $proposal->overrideFor($profile->base);
        $this->assertKnownOperations($profile, $project);

        $start = $this->startPolicy($profile, $project, $configurationDigest);

        $authorization = BuiltInAuthorizationCatalogue::for($profile->base, $this->policies->grantable())
            ->without($profile->refusedGrants)
            ->denying($this->applicationCommands($profile->key, $profile->refusedCommands))
            ->withDispatch($profile->key, $profile->canDispatchSubagents, $profile->canDispatchNativeSubagents);

        return ProfileDefinition::from([
            'key' => $profile->key,
            'label' => $profile->label,
            'content' => [
                'base' => $profile->base,
                'instructions' => $profile->instructions,
                'preferredTier' => $profile->tier,
                'start' => $start,
                'authorization' => $authorization,
            ],
            'description' => $profile->description,
        ]);
    }

    /**
     * @throws ProfilePolicyRefused
     */
    private function access(ProposedProfile $profile, PolicyOverride $project): AccessPolicy
    {
        $defaults = $profile->base->defaultAccess();
        $rules = [];

        foreach ($defaults->paths as $scope) {
            foreach ($scope->accesses as $access) {
                $rules[] = new RootRule($access, $scope->scope);
            }
        }

        $grants = [];
        $denials = [];

        foreach ([
            $project,
            $profile->override,
        ] as $override) {
            $rules = $override->appliedTo($rules);

            $grants = [
                ...collect($grants)->reject(fn (OperationGrant $grant) => in_array(
                    $grant->operation,
                    $override->removeOperations,
                    true,
                ))->all(),
                ...array_map(fn (OperationRule $rule) => $rule->grant(), $override->allowOperations),
            ];

            $denials = [
                ...$denials,
                ...$override->denyOperations,
            ];
        }

        $this->assertWithinCeiling($profile, $rules);

        $paths = self::roots($rules);

        $uniqueDenials = array_values(array_unique($denials));
        $grantList = array_values($grants);

        return new AccessPolicy(
            $paths,
            $defaults->destinations,
            $defaults->processes,
            $grantList,
            $uniqueDenials,
        );
    }

    /**
     * The type's conditions, then the profile's; a condition the profile repeats by key is kept once when it is the
     * same, and refused when it differs.
     *
     * @throws ProfilePolicyRefused
     */
    private function stopConditions(ProposedProfile $profile): StopConditionList
    {
        $conditions = $profile->base->defaultStopConditions();

        foreach ($profile->stopConditions as $condition) {
            $same = array_filter($conditions, fn (StopCondition $kept) => $kept->key === $condition->key);

            if ($this->hasNoMatchingCondition($same)) {
                $conditions[] = $condition;

                continue;
            }

            if ($this->hasChangedCondition($same, $condition)) {
                throw ProfilePolicyRefused::conflictingCondition($profile->key, $condition->key);
            }
        }

        return StopConditionList::of($conditions);
    }

    /**
     * Every agent runs in its own container on the agent image.
     */
    private function execution(ProposedProfile $profile): ExecutionPolicy
    {
        $type = $profile->base;

        return new ExecutionPolicy(
            ExecutionModeType::RequiredContainer,
            $this->image->reference,
            $type->containedBudgets,
            [],
            $type->isAttachable(),
        );
    }

    /**
     * @throws ProfilePolicyRefused
     */
    private function assertKnownOperations(ProposedProfile $profile, PolicyOverride $project): void
    {
        foreach ([
            ...$project->operationNames(),
            ...$profile->override->operationNames(),
        ] as $operation) {
            if (! $this->operations->has($operation)) {
                throw ProfilePolicyRefused::unknownOperation($profile->key, $operation);
            }
        }
    }

    /**
     * @param  list<RootRule>  $rules
     *
     * @throws ProfilePolicyRefused
     */
    private function assertWithinCeiling(ProposedProfile $profile, array $rules): void
    {
        foreach ($rules as $rule) {
            if ($rule->isProtected()) {
                throw ProfilePolicyRefused::protectedArea($profile->key);
            }

            if ($this->hasUnsupportedFileAccess($rule, $profile)) {
                throw ProfilePolicyRefused::readOnlyCeiling($profile->key);
            }
        }
    }

    /**
     * @param  list<RootRule>  $rules
     * @return list<HostAccess>
     */
    private static function roots(array $rules): array
    {
        $accesses = [];

        foreach ($rules as $rule) {
            $accesses[$rule->root][] = $rule->access;
        }

        $roots = array_keys($accesses);

        return array_map(fn (string $root) => HostAccess::root($root, $accesses[$root]), $roots);
    }

    private static function originOf(PolicyOverride $project, PolicyOverride $profile): PolicyOriginType
    {
        return match (true) {
            $profile->changesAccess() => PolicyOriginType::Profile,
            $project->changesAccess() => PolicyOriginType::ProjectType,
            default => PolicyOriginType::GlobalDefault,
        };
    }

    /**
     * The refused commands, each a registered application command; an unknown or trusted one is refused.
     *
     * @param  list<string>  $commands
     * @return list<class-string<Command<mixed>>>
     *
     * @throws ProfilePolicyRefused
     */
    private function applicationCommands(StartProfileKey $key, array $commands): array
    {
        foreach ($commands as $command) {
            if ($this->commands->applicationAuthorizeOf($command)->isEmpty()) {
                throw ProfilePolicyRefused::unknownCommand($key, $command);
            }
        }

        /**
         * @var list<class-string<Command<mixed>>> $commands
         */
        return $commands;
    }

    private function startPolicy(
        ProposedProfile $profile,
        PolicyOverride $project,
        string $configurationDigest,
    ): ProfileStartPolicy {
        $access = $this->access($profile, $project);
        $stopConditions = $this->stopConditions($profile);
        $execution = $this->execution($profile);

        $provenance = ProfileProvenance::from([
            'configuration_digest' => $configurationDigest,
            'origins' => [
                ['field' => 'preferredDriver', 'origin' => PolicyOriginType::Profile],
                ['field' => 'access', 'origin' => self::originOf($project, $profile->override)],
                [
                    'field' => 'stopConditions',
                    'origin' => $profile->stopConditions === []
                    ? PolicyOriginType::GlobalDefault
                    : PolicyOriginType::Profile,
                ],
                [
                    'field' => 'execution',
                    'origin' => $profile->container === null
                    ? PolicyOriginType::GlobalDefault
                    : PolicyOriginType::Profile,
                ],
            ],
        ]);

        return new ProfileStartPolicy(
            $profile->preferredDriver,
            $access,
            $stopConditions,
            $execution,
            $provenance,
        );
    }

    /**
     * @param  array<array-key, mixed>  $same
     * @phpstan-assert-if-true array{} $same
     */
    private function hasNoMatchingCondition(array $same): bool
    {
        return $same === [];
    }

    /** @param  array<array-key, mixed>  $same */
    private function hasChangedCondition(array $same, \App\Sessions\Data\StopCondition $condition): bool
    {
        return $same[array_key_first($same)] != $condition;
    }

    private function hasUnsupportedFileAccess(
        \Domain\Profiles\Support\RootRule $rule,
        \Domain\Profiles\Support\ProposedProfile $profile,
    ): bool
    {
        return $rule->access->changesFiles() && ! $profile->base->canChangeWorkspaceFiles();
    }
}
