<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Dto\ModelAssignment;
use Domain\Tasks\Enums\TaskComplexity;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Asks about tasks that go to a model above them: one question for all, the reason in each task's log, and a line about
 * the tasks without a complexity.
 */
final readonly class ModelQuestions
{
    /**
     * The most cheaper models a question names.
     */
    private const int NAMED_LIMIT = 3;

    /**
     * The most characters of an agent's name in a question.
     */
    private const int NAME_LIMIT = 30;

    public function __construct(
        private Settings $settings,
        private AccountsApi $accounts,
        private CurrentActor $current,
        private CommandBus $commands,
    ) {}

    /**
     * The assignments whose task is simpler than the level of the model that gets it.
     *
     * @param  list<ModelAssignment>  $assignments
     * @return list<ModelAssignment>
     */
    public function aboveAmong(array $assignments): array
    {
        return array_values(array_filter($assignments, $this->isAbove(...)));
    }

    /**
     * The question about the assignments whose model is above their task; none when there is none, or no model that fits.
     *
     * @param  list<ModelAssignment>  $assignments
     * @return Option<string>
     */
    public function questionFor(array $assignments): Option
    {
        $above = $this->aboveAmong($assignments);

        if ($above === []) {
            return new None();
        }

        $lowest = min(array_map(static fn (ModelAssignment $one): int => $one->task->complexity->get(), $above));
        $others = $this->namesUpTo($lowest);

        if ($others === []) {
            return new None();
        }

        return new Some($this->promptOf($above, Arr::join($others, ', ', ' or ')));
    }

    /**
     * A line about the tasks that have no complexity; none when each has one.
     *
     * @param  list<ModelAssignment>  $assignments
     * @return Option<string>
     */
    public function remarkFor(array $assignments): Option
    {
        $numbers = [];

        foreach ($assignments as $assignment) {
            if ($assignment->task->complexity->isEmpty()) {
                $numbers[] = $assignment->task->number;
            }
        }

        if ($numbers === []) {
            return new None();
        }

        return new Some(trans_choice('tasks.prompts.no_complexity', count($numbers), [
            'numbers' => implode(', ', $numbers),
        ]));
    }

    /**
     * Writes the agent's answer in the log of each task it was asked about.
     *
     * @param  list<ModelAssignment>  $assignments
     * @param  string  $answer
     */
    public function keepAnswer(array $assignments, string $answer): void
    {
        foreach ($this->aboveAmong($assignments) as $assignment) {
            $text = __('tasks.model_log.line', [
                'model' => $assignment->model->label(),
                'reason' => $answer,
            ]);

            $this->commands->dispatch(new CreateTaskLogCommand($assignment->task->id, new CreateTaskLogData($text)));
        }
    }

    /**
     * Whether the task has a complexity below the level of the model.
     */
    private function isAbove(ModelAssignment $assignment): bool
    {
        $level = $assignment->model->level($this->settings);

        return $assignment->task->complexity
            ->filter(static fn (int $complexity): bool => $complexity < $level)
            ->isDefined();
    }

    /**
     * The models of the signed-in drivers that are for work this simple, the cheaper ones first.
     *
     * @param  int  $complexity
     * @return list<string>
     */
    private function namesUpTo(int $complexity): array
    {
        $accounts = $this->accounts->findMany(AccountFilters::readyFor($this->current->actor()->actorId()));
        $ranked = [];

        foreach ($accounts as $account) {
            $models = $account->provider->models();

            foreach ($models->leveled() as $model) {
                $level = $model->level($this->settings);

                if ($level <= $complexity) {
                    $ranked[$model->label()] = [$level, self::rankOf($models, $model)];
                }
            }
        }

        asort($ranked);

        return array_slice(array_keys($ranked), 0, self::NAMED_LIMIT);
    }

    /**
     * Where the model stands from the cheapest to the strongest of its provider.
     */
    private static function rankOf(ProviderModels $models, DriverModel $model): int
    {
        return match ($model->key()) {
            $models->cheapest()->key() => 0,
            $models->everyday()->key() => 1,
            $models->strong()->key() => 3,
            default => 2,
        };
    }

    /**
     * The question about one task, or about all of them.
     *
     * @param  non-empty-list<ModelAssignment>  $above
     * @param  string  $others
     * @return string
     */
    private function promptOf(array $above, string $others): string
    {
        $first = $above[0];
        $labels = array_map(static fn (ModelAssignment $one): string => $one->model->label(), $above);
        $numbers = array_map(static fn (ModelAssignment $one): int => $one->task->number, $above);

        if (count($above) > 1) {
            return __('tasks.prompts.model_question_many', [
                'numbers' => implode(', ', $numbers),
                'models' => implode(', ', array_unique($labels)),
                'others' => $others,
            ]);
        }

        $complexity = $first->task->complexity->get();

        $values = [
            'word' => Str::lower(TaskComplexity::from($complexity)->label()),
            'complexity' => $complexity,
            'model' => $first->model->label(),
            'others' => $others,
        ];

        foreach ($first->holder as $holder) {
            $name = Str::limit($holder, self::NAME_LIMIT);

            return __('tasks.prompts.model_question', [
                ...$values,
                'holder' => $name,
            ]);
        }

        return __('tasks.prompts.model_question_new', $values);
    }
}
