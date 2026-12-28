<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\HasNextStep;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The repository the setup confirms, with the branch and commit its preview showed.
 */
#[Scoped]
final class ConfirmRepositoryRequest extends SetupRepositoryRequest
{
    use HasNextStep;

    /**
     * The repository is owner/name; the branch is a name; the commit is a full Git commit, or empty for a
     * repository without one.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...$this->repositoryAndNextRules(),
            'branch' => ['required', 'string', 'max:255'],
            'commit' => ['present', 'nullable', 'string', 'regex:/^([0-9a-f]{40}|[0-9a-f]{64})$/'],
        ];
    }

    /**
     * The branch chosen in the preview.
     */
    public function branch(): string
    {
        return (string) $this->validated('branch');
    }

    /**
     * The commit the preview showed; none for an empty repository.
     *
     * @return Option<string>
     */
    public function commit(): Option
    {
        return Option::fromValue($this->validated('commit'));
    }

    /**
     * The rules of the repository and of the address the form goes on to.
     *
     * @return array<string, mixed>
     */
    private function repositoryAndNextRules(): array
    {
        return [...parent::rules(), ...self::nextStepRules()];
    }
}
