<?php

declare(strict_types=1);

namespace Domain\Tasks\Automation;

use App\Engine\Data\JournalDto;
use Illuminate\Contracts\Validation\Factory;

/**
 * The four values saved for a task that an automation will create.
 */
final class MakeTaskData extends JournalDto
{
    public function __construct(
        public readonly string $title,
        public readonly string $brief,
        public readonly string $holder,
        public readonly string $project,
    ) {}

    /**
     * The fields of the action, with errors attached to the form's input paths.
     *
     * @param  array<string, string>  $input
     * @param  Factory  $validators
     * @return self
     */
    public static function read(array $input, Factory $validators): self
    {
        $values = ['action' => ['input' => $input]];

        $validators->make($values, [
            'action.input' => ['required', 'array:title,brief,holder,project'],
            'action.input.title' => ['required', 'string', 'max:200'],
            'action.input.brief' => ['nullable', 'string'],
            'action.input.holder' => ['required', 'string', 'max:191'],
            'action.input.project' => ['required', 'string', 'max:191'],
        ])->validate();

        return new self(trim($input['title']), trim($input['brief'] ?? ''), $input['holder'], $input['project']);
    }

    /**
     * The saved values with the holder and project fixed by id.
     *
     * @param  string  $holder
     * @param  string  $project
     * @return array{title: string, brief: string, holder: string, project: string}
     */
    public function withIds(string $holder, string $project): array
    {
        return [
            'title' => $this->title,
            'brief' => $this->brief,
            'holder' => $holder,
            'project' => $project,
        ];
    }
}
