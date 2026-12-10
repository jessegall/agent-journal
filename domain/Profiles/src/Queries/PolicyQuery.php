<?php

declare(strict_types=1);

namespace Domain\Profiles\Queries;

use App\Deprecated\Processes\Data\ExecutionBudget;
use App\Deprecated\Access\Data\SessionAuthorization;
use App\Deprecated\Access\Contracts\OperationNameCatalogue;
use App\Deprecated\Access\Data\AccessPolicy;
use App\Deprecated\Access\Data\HostAccess;
use App\Deprecated\Access\Data\OperationGrant;
use App\Agents\Enums\ExecutionModeType;
use App\Deprecated\Sessions\Data\ExecutionPolicy;
use App\Deprecated\Sessions\Data\ProfileOrigin;
use App\Deprecated\Sessions\Data\ProfileStartPolicy;
use App\Deprecated\Sessions\Data\StopCondition;
use App\Deprecated\Sessions\Data\StopConditionList;
use App\Deprecated\Sessions\Enums\PolicyOriginType;
use App\Deprecated\Support\AgentImage;
use Domain\Profiles\Dtos\ProfileDefinition;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Support\OperationRule;
use Domain\Profiles\Support\PolicyOverride;
use Domain\Profiles\Support\ProfileProposal;
use Domain\Profiles\Support\ProposedProfile;
use Domain\Profiles\Support\RootRule;

/**
 * Resolves one proposed profile into the definition an activation stores: the journal's defaults, the project's override,
 * then the profile's own. A list left out inherits, a removal clears an inherited grant, a denial always wins, and the
 * result never reaches a protected area.
 *
 * @deprecated
 */
final readonly class PolicyQuery
{
    public function __construct(
        private OperationNameCatalogue $operations,
        private AgentImage $image,
    ) {}

    /**
     * @throws ProfileDraftRefused
     */
    public function resolve(
        ProfileProposal $proposal,
        ProposedProfile $profile,
        string $configurationDigest,
    ): ProfileDefinition {
        $project = $proposal->projectOverride;
        $this->assertKnownOperations($profile, $project);

        $start = $this->startPolicy($profile, $project, $configurationDigest);

        $authorization = new SessionAuthorization()
            ->withDispatch($profile->key, $profile->canDispatchSubagents, $profile->canDispatchNativeSubagents);

        return ProfileDefinition::from([
            'key' => $profile->key,
            'label' => $profile->label,
            'content' => [
                'instructions' => $profile->instructions,
                'preferredTier' => $profile->tier,
                'start' => $start,
                'authorization' => $authorization,
            ],
            'description' => $profile->description,
        ]);
    }

    /**
     * @throws ProfileDraftRefused
     */
    private function access(ProposedProfile $profile, PolicyOverride $project): AccessPolicy
    {
        $defaults = AccessPolicy::defaults();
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
     * The profile's conditions; a condition it repeats by key is kept once when it is the same, and refused when it
     * differs.
     *
     * @throws ProfileDraftRefused
     */
    private function stopConditions(ProposedProfile $profile): StopConditionList
    {
        $conditions = [];

        foreach ($profile->stopConditions as $condition) {
            $same = array_filter($conditions, fn (StopCondition $kept) => $kept->key === $condition->key);

            if ($this->hasNoMatchingCondition($same)) {
                $conditions[] = $condition;

                continue;
            }

            if ($this->hasChangedCondition($same, $condition)) {
                throw ProfileDraftRefused::conflictingCondition($profile->key, $condition->key);
            }
        }

        return StopConditionList::of($conditions);
    }

    /**
     * Every agent runs in its own container on the agent image.
     */
    private function execution(): ExecutionPolicy
    {
        $budgets = ExecutionBudget::agent();

        return new ExecutionPolicy(ExecutionModeType::RequiredContainer, $this->image->reference, $budgets, []);
    }

    /**
     * @throws ProfileDraftRefused
     */
    private function assertKnownOperations(ProposedProfile $profile, PolicyOverride $project): void
    {
        foreach ([
            ...$project->operationNames(),
            ...$profile->override->operationNames(),
        ] as $operation) {
            if (! $this->operations->has($operation)) {
                throw ProfileDraftRefused::unknownOperation($profile->key, $operation);
            }
        }
    }

    /**
     * @param  list<RootRule>  $rules
     *
     * @throws ProfileDraftRefused
     */
    private function assertWithinCeiling(ProposedProfile $profile, array $rules): void
    {
        foreach ($rules as $rule) {
            if ($rule->isProtected()) {
                throw ProfileDraftRefused::protectedArea($profile->key);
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

    private function startPolicy(
        ProposedProfile $profile,
        PolicyOverride $project,
        string $configurationDigest,
    ): ProfileStartPolicy {
        $access = $this->access($profile, $project);
        $stopConditions = $this->stopConditions($profile);
        $execution = $this->execution();

        $origin = ProfileOrigin::from([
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
            $origin,
        );
    }

    /**
     * @param  array<array-key, mixed>  $same
     *
     * @phpstan-assert-if-true array{} $same
     */
    private function hasNoMatchingCondition(array $same): bool
    {
        return $same === [];
    }

    /** @param  array<array-key, mixed>  $same */
    private function hasChangedCondition(array $same, StopCondition $condition): bool
    {
        return $same[array_key_first($same)] != $condition;
    }
}
