<?php

declare(strict_types=1);

namespace App\Sessions\Data;

use App\Agents\Enums\ExecutionModeType;
use App\Agents\Enums\ProjectAccess;
use App\Processes\Data\ExecutionBudgets;
use App\Sessions\Exceptions\ExecutionPolicyInvalid;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Where and with what one start runs: host or required container, the verified image a container uses, the workspace
 * it was frozen in, its budgets and the network capabilities it was admitted with. A profile's policy names no
 * workspace: each start's frozen policy carries its agent's. It holds no provider or journal secret.
 */
#[MapName(SnakeCaseMapper::class)]
final class ExecutionPolicy extends Data
{
    /**
     * The folder a session works in when none of its grants holds the project.
     */
    public const string SCRATCH_FOLDER = '/projects/scratch';

    /**
     * A container always names its verified image.
     *
     * @param  list<string>  $networkCapabilities
     * @param  list<FrozenGrant>  $grants
     *
     * @throws ExecutionPolicyInvalid
     */
    public function __construct(
        public readonly ExecutionModeType $mode,
        public readonly string|null $imageReference,
        public readonly ExecutionBudgets $budgets,
        public readonly array $networkCapabilities,
        public readonly bool $isAttachable = false,
        public readonly FrozenWorkspace|null $workspace = null,
        public readonly string|null $workspaceIdentity = null,
        #[DataCollectionOf(FrozenGrant::class)]
        public readonly array $grants = [],
    ) {
        if ($mode === ExecutionModeType::RequiredContainer && $imageReference === null) {
            throw ExecutionPolicyInvalid::imageMissing();
        }
    }

    /**
     * Whether the session runs in a container of its own: where its driver and the lines it runs are.
     */
    public function isOwnContainer(): bool
    {
        return $this->mode === ExecutionModeType::RequiredContainer;
    }

    /**
     * @return Option<FrozenWorkspace>
     */
    public function currentWorkspace(): Option
    {
        if ($this->workspace === null) {
            return None::create();
        }

        return new Some($this->workspace);
    }

    /**
     * The same policy for a start of a driver with or without a screen: a container is attachable only for a driver
     * that runs in a terminal of its own, whatever its profile allows; a driver without one runs a turn at a time.
     */
    public function forDriverScreen(bool $hasScreen): self
    {
        return clone ($this, ['isAttachable' => $this->isAttachable && $hasScreen]);
    }

    /**
     * The same policy frozen in the agent's workspace, as one start runs it.
     */
    public function inWorkspace(FrozenWorkspace|null $workspace, string $identity): self
    {
        return clone ($this, ['workspace' => $workspace, 'workspaceIdentity' => $identity]);
    }

    /**
     * The project folder /workspace points at when the start begins: its current project's, when the start may reach
     * it, and the scratch folder otherwise.
     */
    public function selectedFolder(): string
    {
        return $this->folderOf($this->workspace?->projectId);
    }

    /**
     * The folder a project is mounted at in this start's container: its own when the start may reach it, and the
     * scratch folder for no project or one the start did not mount.
     */
    public function folderOf(string|null $projectId): string
    {
        foreach ($this->grants as $grant) {
            if ($grant->workspace->projectId === $projectId) {
                return $grant->containerFolder();
            }
        }

        return self::SCRATCH_FOLDER;
    }

    /**
     * The access the start froze for the project: its grant's, or read only for a project it holds no grant in.
     */
    public function accessOf(string $projectId): ProjectAccess
    {
        foreach ($this->grants as $grant) {
            if ($grant->workspace->projectId === $projectId) {
                return $grant->access;
            }
        }

        return ProjectAccess::ReadOnly;
    }

    /**
     * The same policy with every project the start may reach.
     *
     * @param  list<FrozenGrant>  $grants
     */
    public function withGrants(array $grants): self
    {
        return clone ($this, ['grants' => $grants]);
    }
}
