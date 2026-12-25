<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Support\TaskChoiceReader;

/**
 * Builds the form of a new task, for its pages and for the dialog that opens over any other page.
 */
final readonly class NewTaskForm
{
    public function __construct(private TaskChoiceReader $choices) {}

    /**
     * The form with the holder and the project chosen; without them it is for the viewer and for no project.
     *
     * @param  Option<string>  $holder
     * @param  Option<string>  $project
     * @return CreationFormData
     */
    public function formFor(Option $holder = new None(), Option $project = new None()): CreationFormData
    {
        $priorities = array_map(self::optionOf(...), array_reverse(TaskPriority::cases()));
        $normal = new Some((string) TaskPriority::Normal->value);
        $chosenHolder = $holder->orElse(new Some($this->choices->viewerId()));
        $chosenProject = $project->orElse(new Some(ProjectRecords::NO_PROJECT));

        $fields = [
            CreationFieldData::text(
                'title',
                __('tasks.creation_forms.label.title'),
                __('tasks.creation_forms.placeholder.what_needs_doing'),
            ),
            CreationFieldData::multiline(
                'brief',
                __('tasks.creation_forms.label.brief'),
                __('tasks.creation_forms.placeholder.what_done_looks'),
            ),
            CreationFieldData::choice(
                'priority',
                __('tasks.reader.priority'),
                $priorities,
                $normal,
            ),
            CreationFieldData::choice(
                'holder',
                __('tasks.creation_forms.label.holder'),
                $this->choices->holders(),
                $chosenHolder,
            ),
            CreationFieldData::choice(
                'project',
                __('tasks.creation_forms.label.project'),
                $this->choices->projects(),
                $chosenProject,
            ),
        ];

        $title = __('tasks.creation_forms.title');
        $submit = __('tasks.creation_forms.submit');

        return CreationFormData::forCommand(CreateTaskCommand::class, $title, $fields, $submit);
    }

    /**
     * A named priority as an option of the new task.
     */
    private static function optionOf(TaskPriority $priority): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => (string) $priority->value,
            'label' => $priority->label(),
        ]);
    }
}
