<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * What changes of an agent: its name, model, effort and size of context, whether it stays once its work is over, and
 * whether it takes new tasks.
 */
final class UpdateAgentData extends CommandData
{
    /**
     * @param  string|Optional  $name
     * @param  string|Optional  $model
     * @param  string|Optional  $effort
     * @param  int|Optional  $compactWindow  how many tokens its context holds before it is compacted; 0 leaves it to the driver
     * @param  bool|Optional  $isKept  whether a child agent stays with its copy of the project once its work is over
     * @param  bool|Optional  $takesNewTasks  whether the journal hands the agent tasks by itself
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(64)]
        public readonly string|Optional $model = new Optional(),
        #[Max(16)]
        public readonly string|Optional $effort = new Optional(),
        #[Between(0, 1_000_000)]
        public readonly int|Optional $compactWindow = new Optional(),
        public readonly bool|Optional $isKept = new Optional(),
        public readonly bool|Optional $takesNewTasks = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $name = new Optional(),
        string|Optional $model = new Optional(),
        string|Optional $effort = new Optional(),
        int|Optional $compactWindow = new Optional(),
        bool|Optional $isKept = new Optional(),
        bool|Optional $takesNewTasks = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The size at which the context is to be compacted; none when it stays as it is, or is left to the driver.
     *
     * @return Option<int>
     */
    public function chosenCompactWindow(): Option
    {
        if (is_int($this->compactWindow) && $this->compactWindow > 0) {
            return new Some($this->compactWindow);
        }

        return new None();
    }

    /**
     * The name of the model it is to run on; none when that stays as it is.
     *
     * @return Option<string>
     */
    public function chosenModel(): Option
    {
        if (is_string($this->model)) {
            return new Some($this->model);
        }

        return new None();
    }
}
