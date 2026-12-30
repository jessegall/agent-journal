<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Options\Option;
use App\Http\Requests\OptionalInput;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Http\Requests\Concerns\ValidatesProfileSettings;
use Domain\Profiles\Support\ProfileGrantRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * One change made in place on a profile's page: its name, its brief, what it runs on, what it may use or its checks.
 * A new driver without a model brings that driver's first model and its usual effort.
 */
#[Scoped]
final class ProfileChangeRequest extends ProfileRequest
{
    use ValidatesProfileSettings;

    /**
     * Only what is sent is checked; what is sent must be filled.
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
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'brief' => ['sometimes', 'required', 'string'],
            'description' => ['sometimes', 'nullable', 'string', 'max:120'],
            'choices' => ['sometimes', 'array'],
            'choices.*.driver' => ['required', 'string', Rule::in($providers->keys())],
            'choices.*.model' => ['required', 'string', 'max:64'],
            'choices.*.effort' => ['required', 'string', 'max:32'],
            'skillIds' => ['sometimes', 'array'],
            'skillIds.*' => ['string', 'max:26'],
            'addSkill' => ['sometimes', 'required', 'string', 'max:26'],
            'removeSkill' => ['sometimes', 'required', 'string', 'max:26'],
            'driver' => ['sometimes', 'required', 'string', Rule::in($providers->keys())],
            'model' => ['sometimes', 'required', 'string', 'max:64'],
            'effort' => ['sometimes', 'required', 'string', 'max:32'],
            ...$this->settingRules($tools, $grants, $this->record()->access),
        ];
    }

    /**
     * The skill the change adds; none for a change that adds none.
     *
     * @return Option<string>
     */
    public function addedSkill(): Option
    {
        return OptionalInput::stringOf($this, 'addSkill');
    }

    /**
     * The skill the change takes away; none for a change that takes none.
     *
     * @return Option<string>
     */
    public function removedSkill(): Option
    {
        return OptionalInput::stringOf($this, 'removeSkill');
    }

    /**
     * The change to the profile.
     */
    public function changes(): UpdateProfileData
    {
        return UpdateProfileData::validateAndCreate([...$this->validated(), ...$this->imagePick(), ...$this->lists()]);
    }

    /**
     * A description and a list of skills that were emptied, which arrive as nothing.
     *
     * @return array<string, mixed>
     */
    private function lists(): array
    {
        $given = [];

        if ($this->has('description')) {
            $given['description'] = $this->string('description')->toString();
        }

        if ($this->has('skillIds')) {
            $given['skillIds'] = array_values($this->array('skillIds'));
        }

        return $given;
    }

    /**
     * The image picked, blank for the bare agent image; nothing when no image was picked.
     *
     * @return array<string, string>
     */
    private function imagePick(): array
    {
        if (! $this->has('toolkitImageId')) {
            return [];
        }

        return ['toolkitImageId' => $this->string('toolkitImageId')->toString()];
    }
}
