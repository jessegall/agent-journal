<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\HasNextStep;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The name of a new project whose files the journal keeps, the remote and branch it is cloned from when given, and
 * where to go once it is created.
 */
#[Scoped]
final class CreateNewProjectRequest extends ProjectRequest
{
    use HasNextStep;

    /**
     * The name is required; a branch only with a remote.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...self::nextStepRules(),
            'name' => ['required', 'string', 'max:120'],
            'remote' => ['nullable', 'string', 'max:1000'],
            'branch' => ['nullable', 'string', 'max:250', 'required_with:remote'],
        ];
    }

    /**
     * Whether the answer leads to a new chat about the project in place of the next step.
     */
    public function opensChat(): bool
    {
        return $this->boolean('opensChat');
    }

    /**
     * The project to create: the name given, no folder, and its own Git repository, a clone of the remote on the branch
     * when one is given.
     */
    public function projectData(): CreateProjectData
    {
        $name = (string) $this->validated('name');
        $branch = Option::fromValue($this->validated('branch'));

        return CreateProjectData::new($name, true, $this->remote(), branch: $branch);
    }

    /**
     * The remote given; left out for an empty repository.
     */
    private function remote(): string|Optional
    {
        $remote = $this->validated('remote');

        if (is_string($remote)) {
            return $remote;
        }

        return Optional::create();
    }
}
