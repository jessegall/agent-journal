<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Data;

use App\Deprecated\Access\Dtos\AccessDecision;
use App\Deprecated\Access\Dtos\AccessOperationDeclaration;
use App\Deprecated\Access\Enums\AccessRuleType;
use App\Deprecated\Access\Enums\ResourceType;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Shell\Enums\ShellAccess;
use App\Deprecated\Sessions\Data\ProcessGrant;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Access\Data\HostAccess;
use App\Deprecated\Access\Data\OperationGrant;
use App\Deprecated\Access\Data\ResourceRequest;
use App\Deprecated\Access\Data\AccessPolicy;

/**
 * What one profile may do on the host: root paths and destinations with the accesses each permits, process ceilings,
 * exact host operation grants and explicit denials. A protected path is never granted, and a journal grant never
 * widens any of this.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class AccessPolicy extends Data
{
    /**
     * Files no profile may touch wherever they lie, whatever grants them: the drivers' own sign-ins.
     */
    public const array PROTECTED_PATHS = [
        '.claude/.credentials.json',
        '.codex/auth.json',
    ];

    /**
     * @param  list<HostAccess>  $paths
     * @param  list<HostAccess>  $destinations
     * @param  list<OperationGrant>  $operationGrants
     * @param  list<string>  $denials  host operation and read names refused whatever else grants them
     */
    public function __construct(
        #[DataCollectionOf(HostAccess::class)]
        public readonly array $paths,
        #[DataCollectionOf(HostAccess::class)]
        public readonly array $destinations,
        public readonly ProcessGrant $processes,
        #[DataCollectionOf(OperationGrant::class)]
        public readonly array $operationGrants = [],
        public readonly array $denials = [],
    ) {}

    /**
     * The default file and process access for a profile with no destination grants.
     *
     * @param  list<HostAccess>  $paths
     */
    public static function forPaths(array $paths, ProcessGrant $processes): self
    {
        return self::from(['paths' => $paths, 'destinations' => [], 'processes' => $processes]);
    }

    /**
     * The access of an agent no profile limits: the whole workspace, to read, change, run, test and build in, and every
     * process.
     */
    public static function defaults(): self
    {
        $accesses = [
            ShellAccess::Read,
            ShellAccess::Search,
            ShellAccess::Create,
            ShellAccess::Edit,
            ShellAccess::Delete,
            ShellAccess::Execute,
            ShellAccess::Test,
            ShellAccess::Build,
        ];

        $workspace = HostAccess::root('.', $accesses);

        return self::forPaths([$workspace], ProcessGrant::everything());
    }

    public function allows(AccessOperationDeclaration $operation): bool
    {
        return $this->decide($operation)->isAllowed;
    }

    /**
     * Decides one host operation: an explicit denial, a protected path or an operand that cannot be judged refuses
     * first, an exact grant allows, and otherwise every operand must lie in a scope permitting every access needed.
     */
    public function decide(AccessOperationDeclaration $operation): AccessDecision
    {
        if ($this->deniesOperation($operation)) {
            $agentText = AgentText::of('core.access.policy_denies', ['operation' => $operation->name]);

            return AccessDecision::refused(
                AccessRuleType::ExplicitDenial,
                $agentText,
            );
        }

        if ($this->hasProtectedResource($operation)) {
            $agentText = AgentText::of('core.access.protected_path', ['operation' => $operation->name]);

            return AccessDecision::refused(
                AccessRuleType::ProtectedPath,
                $agentText,
            );
        }

        if ($this->hasIncompleteOperation($operation)) {
            $agentText = AgentText::of('core.access.unclassified', ['operation' => $operation->name]);

            return AccessDecision::refused(
                AccessRuleType::Unclassified,
                $agentText,
            );
        }

        if ($this->hasMatchingGrant($operation)) {
            $agentText = AgentText::of('core.access.granted_by_name', ['operation' => $operation->name]);

            return AccessDecision::allowed(
                AccessRuleType::OperationGrant,
                $agentText,
            );
        }

        return $this->decidedByScope($operation);
    }

    /**
     * Whether a profile under this policy may change workspace files at all.
     */
    public function changesFiles(): bool
    {
        return array_any($this->paths, fn (HostAccess $scope) => $scope->changesFiles());
    }

    /**
     * Whether the other policy grants nothing this one does not: every scope and exact grant held here, every denial
     * kept, and its processes within these. What cannot be proved contained is not.
     */
    public function contains(self $other): bool
    {
        return self::scopesContain($this->paths, $other->paths)
            && self::scopesContain($this->destinations, $other->destinations)
            && $this->holdsEveryOperationGrantOf($other)
            && $this->hasDenialsWithin($other)
            && $this->processes->contains($other->processes);
    }

    /**
     * @return list<HostAccess>
     */
    private function scopesFor(ResourceRequest $resource): array
    {
        if ($resource->type === ResourceType::Destination) {
            return $this->destinations;
        }

        return $this->paths;
    }

    private static function isProtected(ResourceRequest $resource): bool
    {
        if ($resource->type !== ResourceType::Path) {
            return false;
        }

        $path = $resource->normalisedPath();

        return array_any(
            self::PROTECTED_PATHS,
            fn (string $protected) => $path === $protected || str_ends_with($path, '/'.$protected),
        );
    }

    /**
     * @param  list<HostAccess>  $wider
     * @param  list<HostAccess>  $narrower
     */
    private static function scopesContain(array $wider, array $narrower): bool
    {
        return array_all(
            $narrower,
            static fn (HostAccess $scope) => self::isScopeCovered($scope, $wider),
        );
    }

    private function holdsEveryOperationGrantOf(AccessPolicy $other): bool
    {
        return array_all($other->operationGrants, fn (OperationGrant $grant) => in_array(
            $grant,
            $this->operationGrants,
        ));
    }

    private function hasDenialsWithin(AccessPolicy $other): bool
    {
        return array_all($this->denials, fn (string $denial) => in_array($denial, $other->denials, true));
    }

    /**
     * @param  list<HostAccess>  $wider
     */
    private static function isScopeCovered(HostAccess $scope, array $wider): bool
    {
        return array_any($wider, fn (HostAccess $held) => $held->contains($scope));
    }

    private function hasUnknownResource(AccessOperationDeclaration $operation): bool
    {
        return array_any(
            $operation->resources,
            fn (ResourceRequest $resource) => $resource->isUnknown(),
        );
    }

    /**
     * Refuses the operation when a scope it acts in does not permit an access it needs, and allows it otherwise.
     */
    private function decidedByScope(AccessOperationDeclaration $operation): AccessDecision
    {
        foreach ($operation->resources as $resource) {
            $scope = array_find($this->scopesFor($resource), fn (HostAccess $scope) => $scope->covers($resource));

            foreach ($operation->accessTypes as $access) {
                if (! $this->hasPermittingScope($access, $scope)) {
                    $agentText = AgentText::of('core.access.scope_missing', [
                        'operation' => $operation->name,
                        'access' => $access->value,
                        'target' => $resource->target,
                    ]);

                    return AccessDecision::refused(
                        AccessRuleType::NotGranted,
                        $agentText,
                    );
                }
            }
        }

        $agentText = AgentText::of('core.access.granted_where_it_acts', ['operation' => $operation->name]);

        return AccessDecision::allowed(
            AccessRuleType::ScopeGrant,
            $agentText,
        );
    }

    private function deniesOperation(AccessOperationDeclaration $operation): bool
    {
        return in_array($operation->name, $this->denials, true);
    }

    private function hasMatchingGrant(AccessOperationDeclaration $operation): bool
    {
        return array_any($this->operationGrants, fn (OperationGrant $grant) => $grant->covers($operation));
    }

    private function hasPermittingScope(ShellAccess $access, HostAccess|null $scope = null): bool
    {
        return $scope !== null && $scope->permits($access);
    }

    private function hasProtectedResource(AccessOperationDeclaration $operation): bool
    {
        return (bool) (array_any($operation->resources, self::isProtected(...)));
    }

    private function hasIncompleteOperation(AccessOperationDeclaration $operation): bool
    {
        return $operation->accessTypes === [] || $this->hasUnknownResource($operation);
    }
}
