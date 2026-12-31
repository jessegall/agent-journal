<?php

declare(strict_types=1);

namespace Domain\Delegation\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Delegation\Enums\DispatchPlace;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Optional;

/**
 * What a parent gives agents_dispatch: the child agent's role, its work, the provider, model and effort it runs on,
 * where it works, a key that finds the same dispatch again, the task it is for and the image it starts on.
 */
final class DispatchAgentData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $role,
        #[Filled, Max(20000), Regex('/\S/u')]
        public readonly string $work,
        #[Trimmed]
        #[Filled, Max(64)]
        public readonly string|Optional $model = new Optional(),
        #[Trimmed]
        #[Filled, Max(32)]
        public readonly string|Optional $effort = new Optional(),
        public readonly WorkspaceMode|Optional $workspaceMode = new Optional(),
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $requestKey = new Optional(),
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $task = new Optional(),
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $image = new Optional(),
        #[Trimmed]
        #[Filled, Max(32)]
        public readonly string|Optional $provider = new Optional(),
        #[Trimmed]
        #[Filled, Max(60)]
        public readonly string|Optional $machine = new Optional(),
        #[Trimmed]
        #[Regex('/\A[a-f0-9]{7,64}\z/i')]
        public readonly string|Optional $commit = new Optional(),
        #[Trimmed]
        #[Filled, Max(26)]
        public readonly string|Optional $project = new Optional(),
        public readonly DispatchPlace $startsIn = DispatchPlace::WhereParentWorks,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $role,
        string $work,
        string|Optional $model = new Optional(),
        string|Optional $effort = new Optional(),
        WorkspaceMode|Optional $workspaceMode = new Optional(),
        string|Optional $requestKey = new Optional(),
        string|Optional $task = new Optional(),
        string|Optional $image = new Optional(),
        string|Optional $provider = new Optional(),
        string|Optional $machine = new Optional(),
        string|Optional $commit = new Optional(),
        string|Optional $project = new Optional(),
        DispatchPlace $startsIn = DispatchPlace::WhereParentWorks,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Where the child agent works: the mode the parent chose, or its parent's checkout for one that only reads and a
     * worktree for one that changes files; a writer in its parent's checkout is refused.
     */
    public function modeFor(bool $writes): WorkspaceMode
    {
        if ($this->workspaceMode instanceof WorkspaceMode) {
            self::assertModeFits($this->workspaceMode, $writes);

            return $this->workspaceMode;
        }

        if ($writes) {
            return WorkspaceMode::Worktree;
        }

        return WorkspaceMode::Direct;
    }

    /**
     * The mode of a child agent that starts on a named commit, which only a copy of its own stands on; refused in its
     * parent's checkout.
     */
    public function modeForCommit(): WorkspaceMode
    {
        if ($this->workspaceMode === WorkspaceMode::Direct) {
            throw DelegationRefused::commitNeedsCopy();
        }

        return WorkspaceMode::Worktree;
    }

    /**
     * The mode as the request's digest holds it.
     */
    public function modeKey(): string
    {
        if ($this->workspaceMode instanceof WorkspaceMode) {
            return $this->workspaceMode->value;
        }

        return 'auto';
    }

    /**
     * The key the parent gave, so a retry finds its first receipt; none when it gave none.
     *
     * @return Option<string>
     */
    public function key(): Option
    {
        return Option::given($this->requestKey);
    }

    /**
     * The key of the provider the parent chose; none to follow the model it chose, or the profile.
     *
     * @return Option<string>
     */
    public function providerChoice(): Option
    {
        return Option::given($this->provider);
    }

    /**
     * The model the parent chose; none to run the profile's.
     *
     * @return Option<string>
     */
    public function modelChoice(): Option
    {
        return Option::given($this->model);
    }

    /**
     * The effort the parent chose; none to run the profile's, or the default of the chosen model's driver.
     *
     * @return Option<string>
     */
    public function effortChoice(): Option
    {
        return Option::given($this->effort);
    }

    /**
     * The image the parent chose, by its id; none for the profile's.
     *
     * @return Option<string>
     */
    public function imageChoice(): Option
    {
        return Option::given($this->image);
    }

    /**
     * The task the child agent is started for, as the parent named it; none for work that is no task.
     *
     * @return Option<string>
     */
    public function taskName(): Option
    {
        return Option::given($this->task);
    }

    /**
     * The machine explicitly named by the caller, when it chose one.
     *
     * @return Option<string>
     */
    public function machineChoice(): Option
    {
        if (is_string($this->machine)) {
            if ($this->imageChoice()->isDefined()) {
                throw DelegationRefused::machineHasNoImages();
            }

            if ($this->workspaceMode === WorkspaceMode::Direct) {
                throw DelegationRefused::machineNeedsCopy();
            }
        }

        return Option::given($this->machine);
    }

    /**
     * The Git commit explicitly requested for the copy.
     *
     * @return Option<string>
     */
    public function commitChoice(): Option
    {
        return Option::given($this->commit);
    }

    /**
     * The project explicitly selected for the copy, when one was given.
     *
     * @return Option<string>
     */
    public function projectChoice(): Option
    {
        return Option::given($this->project);
    }

    /**
     * Refuses a writer in its parent's own checkout.
     */
    private static function assertModeFits(WorkspaceMode $mode, bool $writes): void
    {
        if ($writes && $mode->is(WorkspaceMode::Direct)) {
            throw DelegationRefused::writerNeedsTree();
        }
    }
}
