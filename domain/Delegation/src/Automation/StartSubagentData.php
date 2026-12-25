<?php

declare(strict_types=1);

namespace Domain\Delegation\Automation;

use App\Engine\Data\JournalDto;
use Domain\Delegation\Data\DispatchAgentData;
use Illuminate\Contracts\Validation\Factory;

/**
 * The parent and the work fixed in a subagent automation.
 */
final class StartSubagentData extends JournalDto
{
    private function __construct(
        public readonly string $parent,
        public readonly string $profile,
        public readonly string $role,
        public readonly string $work,
    ) {}

    /**
     * Validates the choices and attaches errors to their form fields.
     *
     * @param  array<string, string>  $input
     * @param  Factory  $validators
     * @return self
     */
    public static function read(array $input, Factory $validators): self
    {
        $values = ['action' => ['input' => $input]];

        $validators->make($values, [
            'action.input' => ['required', 'array:parent,profile,role,work'],
            'action.input.parent' => ['required', 'ulid'],
            'action.input.profile' => ['required', 'ulid'],
            'action.input.role' => ['required', 'string', 'max:120'],
            'action.input.work' => ['required', 'string', 'max:20000', 'regex:/\S/u'],
        ])->validate();

        return new self($input['parent'], $input['profile'], trim($input['role']), $input['work']);
    }

    /**
     * The same work for the parent with the actor id.
     */
    public function under(string $actorId): self
    {
        return new self($actorId, $this->profile, $this->role, $this->work);
    }

    /**
     * The saved fields with the selected parent and profile identified by id.
     *
     * @return array{parent: string, profile: string, role: string, work: string}
     */
    public function fields(): array
    {
        return [
            'parent' => $this->parent,
            'profile' => $this->profile,
            'role' => $this->role,
            'work' => $this->work,
        ];
    }

    /**
     * The work with the same dispatch key for every attempt of the run.
     */
    public function dispatchData(string $runId): DispatchAgentData
    {
        $key = "automation:{$runId}";

        return DispatchAgentData::new($this->role, $this->work, requestKey: $key);
    }
}
