<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Requests\Concerns;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Tasks\Data\TaskFiltersData;
use Domain\Tasks\Enums\TaskHolderChoice;
use Domain\Tasks\Enums\TaskStateGroup;
use Illuminate\Validation\Rule;

/**
 * The task list's query: search words, a state, who holds the tasks, the page, and the chosen task's number, read by
 * the list and by a reader that keeps the list beside it.
 *
 * @deprecated
 */
trait ParsesTaskFilters
{
    use ParsesOptionalInput;

    /**
     * @return array<string, list<mixed>>
     */
    protected function filterRules(): array
    {
        return [
            'q' => [
                'nullable',
                'string',
                'max:200',
            ],
            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'state' => [
                'nullable',
                Rule::enum(TaskStateGroup::class),
            ],
            'holder' => [
                'nullable',
                Rule::enum(TaskHolderChoice::class),
            ],
            'task' => [
                'nullable',
                'string',
                'regex:/^[1-9][0-9]{0,18}$/',
            ],
        ];
    }

    /**
     * An empty search arrives as null after Laravel's empty-string conversion; it means no search words.
     */
    public function filters(): TaskFiltersData
    {
        $payloads = array_filter([
            'q' => $this->string('q')->toString(),
            'page' => $this->integer('page', 1),
            'state' => $this->enum('state', TaskStateGroup::class),
            'holder' => $this->enum('holder', TaskHolderChoice::class),
            'task' => $this->optionalString('task'),
        ], fn (mixed $filterValue) => $filterValue !== null);

        return TaskFiltersData::from($payloads);
    }
}
