<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ToolIndex;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Http\Requests\Concerns\ValidatesProfileSettings;
use Domain\Profiles\Support\ProfileGrantRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * Everything filled in on the page of a new profile.
 */
#[Scoped]
final class NewProfileRequest extends ProfileRequest
{
    use ValidatesProfileSettings;

    /**
     * A new profile needs a name and what its agents run on; the page starts with a value for all but the name.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        $providers = $this->makeApi(AccountProviderRegistry::class);
        $tools = $this->makeApi(ToolIndex::class);
        $grants = $this->makeApi(ProfileGrantRegistry::class);

        return [
            'name' => ['required', 'string', 'max:120'],
            'brief' => ['nullable', 'string'],
            'description' => ['nullable', 'string', 'max:120'],
            'choices' => ['sometimes', 'array'],
            'choices.*.driver' => ['required', 'string', Rule::in($providers->keys())],
            'choices.*.model' => ['required', 'string', 'max:64'],
            'choices.*.effort' => ['required', 'string', 'max:32'],
            'driver' => ['required', 'string', Rule::in($providers->keys())],
            'model' => ['required', 'string', 'max:64'],
            'effort' => ['sometimes', 'required', 'string', 'max:32'],
            ...$this->settingRules($tools, $grants, ProfileAccessData::ofNewProfile()),
        ];
    }

    /**
     * The words of a missing name, the same the page shows before it sends anything.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return ['name.required' => __('profiles.frontend.new_profile.name_needed')];
    }

    /**
     * The new profile the page describes.
     */
    public function profile(): CreateProfileData
    {
        return CreateProfileData::validateAndCreate([
            ...$this->validated(),
            'brief' => $this->string('brief')->toString(),
            'description' => $this->string('description')->toString(),
            'toolkitImageId' => $this->string('toolkitImageId')->toString(),
        ]);
    }
}
