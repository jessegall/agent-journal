<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Enums\PluginSourceType;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

/**
 * Where the release to review comes from, as the page that adds a plugin sends it.
 */
#[Scoped]
final class StagePluginReleaseRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * The words of a source; its own checks say what of it is wrong.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source' => ['required', Rule::enum(PluginSourceType::class)],
            'location' => ['required', 'string', 'max:380'],
            'revision' => [
                'nullable',
                Rule::requiredIf($this->isGitWithoutCommit(...)),
                'string',
                'max:120',
                'regex:/^[A-Za-z0-9][A-Za-z0-9._\/-]*$/',
            ],
            'commit' => ['nullable', 'string', 'regex:/^[0-9a-f]{40}$/'],
        ];
    }

    /**
     * The words of a field that does not fit, short enough for the line under it.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'location.required' => __('plugins.add.location_needed'),
            'revision.required' => __('plugins.add.revision_needed'),
            'revision.regex' => __('plugins.add.revision_form'),
            'commit.regex' => __('plugins.add.commit_form'),
        ];
    }

    /**
     * The source to stage.
     */
    public function source(): StagePluginReleaseData
    {
        return StagePluginReleaseData::validateAndCreate($this->validated());
    }

    /**
     * Whether a repository is named without an exact commit, so a tag or branch has to say which one.
     */
    private function isGitWithoutCommit(): bool
    {
        return Option::fromValue($this->enum('source', PluginSourceType::class))->isSameAs(new Some(PluginSourceType::Git))
            && $this->optionalString('commit')->isEmpty();
    }
}
