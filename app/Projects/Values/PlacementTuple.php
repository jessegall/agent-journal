<?php

declare(strict_types=1);

namespace App\Projects\Values;

use App\Models\Agents\Agent;
use App\Models\Projects\ProjectBinding;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Exceptions\BindingRuntimeRefused;

/**
 * Everything a start on a linked folder is placed by, compared whole at claim, preparation, open and renewal: the
 * project, environment and folder, the owning host and Docker daemon, the root's filesystem identity, the binding's
 * authority generation, the approved agent, its access and its runtime generation.
 */
final readonly class PlacementTuple
{
    public function __construct(
        public string $projectId,
        public string $environmentId,
        public ProjectSourceType $sourceType,
        public string $sourceId,
        public string $hostId,
        public string|null $daemonId,
        public string|null $rootIdentity,
        public int $authorityGeneration,
        public string $agentId,
        public string $access,
        public int $runtimeGeneration,
    ) {}

    /**
     * The placement the binding and the agent stand at now.
     *
     * @throws BindingRuntimeRefused when the binding works in no environment yet
     */
    public static function current(ProjectBinding $binding, Agent $agent): self
    {
        $workspace = $binding->workspace($agent->chosenWorkspace()->get()->mode);

        return new self(
            $workspace->projectId,
            $workspace->environmentId,
            $workspace->sourceType,
            $workspace->sourceId,
            $binding->host_id,
            $binding->docker_daemon_id,
            $binding->root_identity,
            $binding->authority_generation,
            $agent->id,
            $agent->profile_key,
            $agent->runtime_generation,
        );
    }

    /**
     * Whether the other placement is this one in every part.
     */
    public function isSameAs(self $other): bool
    {
        return $this == $other;
    }
}
