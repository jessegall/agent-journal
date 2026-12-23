<?php

declare(strict_types=1);

namespace Domain\Delegation\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Projects\Enums\DispatchMode;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Optional;

/**
 * What a parent gives agents_dispatch: the subagent's role, its work, the provider, model and effort it runs on, where it works,
 * a key that finds the same dispatch again, the task it is for and the image it starts on.
 */
final class DispatchAgentData extends CommandData
{
    /**
     * The arguments the tool takes; any other is refused, so a caller never names a parent, project or folder.
     */
    private const array ARGUMENTS = [
        'profile',
        'role',
        'work',
        'provider',
        'model',
        'effort',
        'image',
        'workspaceMode',
        'requestKey',
        'task',
    ];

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
        public readonly DispatchMode|Optional $workspaceMode = new Optional(),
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
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $role,
        string $work,
        string|Optional $model = new Optional(),
        string|Optional $effort = new Optional(),
        DispatchMode|Optional $workspaceMode = new Optional(),
        string|Optional $requestKey = new Optional(),
        string|Optional $task = new Optional(),
        string|Optional $image = new Optional(),
        string|Optional $provider = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value built from the tool's arguments; refused when they hold an argument the tool does not take.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        $values = $request->all();
        $unknown = array_diff(array_keys($values), self::ARGUMENTS);

        if ($unknown !== []) {
            throw DelegationRefused::unknownArguments();
        }

        return self::validateAndCreate($values);
    }

    /**
     * Where the subagent works: the mode the parent chose, or its parent's checkout for one that only reads and a
     * worktree for one that changes files; a writer in its parent's checkout is refused.
     */
    public function modeFor(bool $writes): DispatchMode
    {
        if ($this->workspaceMode instanceof DispatchMode) {
            self::assertModeFits($this->workspaceMode, $writes);

            return $this->workspaceMode;
        }

        if ($writes) {
            return DispatchMode::Worktree;
        }

        return DispatchMode::Direct;
    }

    /**
     * The mode as the request's digest holds it.
     */
    public function modeKey(): string
    {
        if ($this->workspaceMode instanceof DispatchMode) {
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
        if (is_string($this->requestKey)) {
            return Some::create($this->requestKey);
        }

        return None::create();
    }

    /**
     * The key of the provider the parent chose; none to follow the model it chose, or the profile.
     *
     * @return Option<string>
     */
    public function providerChoice(): Option
    {
        if (is_string($this->provider)) {
            return Some::create($this->provider);
        }

        return None::create();
    }

    /**
     * The model the parent chose; none to run the profile's.
     *
     * @return Option<string>
     */
    public function modelChoice(): Option
    {
        if (is_string($this->model)) {
            return Some::create($this->model);
        }

        return None::create();
    }

    /**
     * The effort the parent chose; none to run the profile's, or the default of the chosen model's driver.
     *
     * @return Option<string>
     */
    public function effortChoice(): Option
    {
        if (is_string($this->effort)) {
            return Some::create($this->effort);
        }

        return None::create();
    }

    /**
     * The image the parent chose, by its id; none for the profile's.
     *
     * @return Option<string>
     */
    public function imageChoice(): Option
    {
        if (is_string($this->image)) {
            return Some::create($this->image);
        }

        return None::create();
    }

    /**
     * The task the subagent is started for, as the parent named it; none for work that is no task.
     *
     * @return Option<string>
     */
    public function taskName(): Option
    {
        if (is_string($this->task)) {
            return Some::create($this->task);
        }

        return None::create();
    }

    /**
     * Refuses a writer in its parent's own checkout.
     */
    private static function assertModeFits(DispatchMode $mode, bool $writes): void
    {
        if ($writes && $mode->is(DispatchMode::Direct)) {
            throw DelegationRefused::writerNeedsTree();
        }
    }
}
